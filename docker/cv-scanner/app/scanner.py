"""Read a PDF CV into page images and text blocks.

Text comes from the PDF's own text layer (pdfplumber). A page with under 50
characters, or with mostly unreadable symbols (fonts without a Unicode map),
is read with OCR instead: rendered at 300 dpi and run through Tesseract with
English and German.

Nothing is written to disk: the PDF stays in memory for the one request.
"""

from __future__ import annotations

import base64
import io
import os
import re
import threading
import time

import pdfplumber
import pypdfium2 as pdfium
import pytesseract

from .detect import detect
from .layout import PageLayout, Word, analyse, is_bold, median

MIN_CHARS = 50            # fewer readable characters than this: use OCR
MIN_READABLE = 0.6        # share of readable characters below this: use OCR
OCR_DPI = 300
OCR_LANGUAGES = "eng+deu"
OCR_MIN_CONFIDENCE = 30
PREVIEW_SCALE = 1.5
MAX_PAGES = int(os.environ.get("CV_SCANNER_MAX_PAGES", "10"))

CID = re.compile(r"\(cid:\d+\)")
READABLE_PUNCTUATION = set(".,;:!?'\"()[]{}<>/\\|@#&%+-–—_=*•·€$£§°’‘“”„«»…")

# PDFium is not thread-safe, so one scan runs at a time.
_lock = threading.Lock()


class ScanError(Exception):
    def __init__(self, code: str, message: str):
        super().__init__(message)
        self.code = code
        self.message = message


# --------------------------------------------------------------------------
# Text layer
# --------------------------------------------------------------------------

# Split words at gaps wider than 0.15 x the font size. Design tools such as
# Canva draw every word on its own, without a space character, so the gap
# between two words can be smaller than pdfplumber's fixed 3-point default.
WORD_OPTIONS = {"x_tolerance": 3, "x_tolerance_ratio": 0.15, "y_tolerance": 3}


def text_words(page, scale_x: float, scale_y: float) -> list[Word]:
    raw = page.extract_words(extra_attrs=["fontname", "size"], **WORD_OPTIONS)
    left, top = page.bbox[0], page.bbox[1]
    words = []
    for w in raw:
        text = w["text"].strip()
        if not text:
            continue
        words.append(Word(
            text=text,
            x0=(w["x0"] - left) * scale_x,
            x1=(w["x1"] - left) * scale_x,
            top=(w["top"] - top) * scale_y,
            bottom=(w["bottom"] - top) * scale_y,
            size=float(w["size"]) * scale_y,
            bold=is_bold(w.get("fontname")),
        ))
    return words


def needs_ocr(words: list[Word]) -> bool:
    """Under 50 characters, or mostly symbols that do not map to letters."""
    text = "".join(w.text for w in words)
    cids = len(CID.findall(text))
    chars = [c for c in CID.sub("", text) if not c.isspace()]
    total = len(chars) + cids
    good = sum(1 for c in chars if c.isalnum() or c in READABLE_PUNCTUATION)
    if good < MIN_CHARS:
        return True
    return good / total < MIN_READABLE


# --------------------------------------------------------------------------
# OCR
# --------------------------------------------------------------------------

ASCENDERS = set("bdfhiklt'\"ÄÖÜäöüßÉÈéèáàíìóòúùñ/()[]{}|!?%&#@$€£")
DESCENDERS = set("gjpqyQ,;()[]{}|@/")


def _em(text: str, height: float) -> float:
    """Estimate the font size from the height of an OCR word box.

    A box only reaches as high and low as the letters in the word: "mean" is
    about half an em tall, "Hoping" almost a full em.
    """
    tall = any(c.isupper() or c.isdigit() or c in ASCENDERS for c in text)
    low = any(c in DESCENDERS for c in text)
    factor = (0.72 if tall else 0.5) + (0.22 if low else 0.0)
    return height / factor * 0.93   # 0.93: the text layer's size is the glyph box


def ocr_words(pdf_page) -> list[Word]:
    image = pdf_page.render(scale=OCR_DPI / 72).to_pil().convert("L")
    data = pytesseract.image_to_data(
        image, lang=OCR_LANGUAGES, output_type=pytesseract.Output.DICT
    )
    k = 72 / OCR_DPI
    lines: dict[tuple, list[int]] = {}
    for i, text in enumerate(data["text"]):
        try:
            confidence = float(data["conf"][i])
        except (TypeError, ValueError):
            confidence = -1
        if not str(text).strip() or confidence < OCR_MIN_CONFIDENCE:
            continue
        key = (data["block_num"][i], data["par_num"][i], data["line_num"][i])
        lines.setdefault(key, []).append(i)

    words: list[Word] = []
    for indexes in lines.values():
        top = min(data["top"][i] for i in indexes) * k
        bottom = max(data["top"][i] + data["height"][i] for i in indexes) * k
        size = median([_em(str(data["text"][i]), data["height"][i] * k) for i in indexes], 10.0)
        for i in indexes:
            words.append(Word(
                text=str(data["text"][i]).strip(),
                x0=data["left"][i] * k,
                x1=(data["left"][i] + data["width"][i]) * k,
                top=top,
                bottom=bottom,
                size=size,
                row_key=bottom,
            ))
    return words


# --------------------------------------------------------------------------
# Page images
# --------------------------------------------------------------------------

def page_png(pdf_page) -> str:
    image = pdf_page.render(scale=PREVIEW_SCALE).to_pil()
    buffer = io.BytesIO()
    image.save(buffer, "PNG")
    return base64.b64encode(buffer.getvalue()).decode("ascii")


# --------------------------------------------------------------------------
# Scan
# --------------------------------------------------------------------------

def _open(data: bytes):
    try:
        return pdfium.PdfDocument(data)
    except pdfium.PdfiumError as error:
        if "password" in str(error).lower():
            raise ScanError("password_protected", "The PDF is protected with a password.")
        raise ScanError("unreadable", "The PDF could not be opened.")


def _bbox(block, width: float, height: float) -> list[float]:
    def fraction(value: float, total: float) -> float:
        return round(min(max(value / total, 0.0), 1.0), 4)

    return [
        fraction(block.x0, width),
        fraction(block.top, height),
        fraction(block.x1, width),
        fraction(block.bottom, height),
    ]


def scan_pdf(data: bytes) -> dict:
    with _lock:
        return _scan(data)


def _scan(data: bytes) -> dict:
    started = time.perf_counter()
    document = _open(data)
    try:
        count = len(document)
        if count == 0:
            raise ScanError("unreadable", "The PDF has no pages.")

        try:
            plumber = pdfplumber.open(io.BytesIO(data))
        except Exception as error:  # pdfminer cannot read it: OCR every page
            if "password" in repr(error).lower():
                raise ScanError("password_protected", "The PDF is protected with a password.")
            plumber = None

        try:
            pages: list[PageLayout] = []
            words_by_page: list[list[Word]] = []
            images: list[str] = []
            links: list[str] = []
            used_ocr = False

            for index in range(min(count, MAX_PAGES)):
                pdf_page = document[index]
                width, height = pdf_page.get_size()
                words: list[Word] = []
                if plumber is not None:
                    try:
                        page = plumber.pages[index]
                        words = text_words(page, width / page.width, height / page.height)
                        links += [h.get("uri") for h in page.hyperlinks if h.get("uri")]
                    except Exception:
                        words = []
                if needs_ocr(words):
                    ocr = ocr_words(pdf_page)
                    if ocr or not words:
                        words = ocr
                        used_ocr = True
                pages.append(PageLayout(width=width, height=height))
                words_by_page.append(words)
                images.append(page_png(pdf_page))
        finally:
            if plumber is not None:
                plumber.close()

        analyse(pages, words_by_page)

        result_pages = []
        texts = []
        for number, (page, image) in enumerate(zip(pages, images), start=1):
            blocks = []
            for block in page.blocks:
                texts.append(block.text)
                blocks.append({
                    "id": block.id,
                    "text": block.text,
                    "bbox": _bbox(block, page.width, page.height),
                    "kind": block.kind,
                    "section": block.section,
                })
            # The image goes last so the start of a response is readable
            result_pages.append({
                "number": number,
                "width": round(page.width, 2),
                "height": round(page.height, 2),
                "blocks": blocks,
                "image_png_base64": image,
            })

        return {
            "method": "ocr" if used_ocr else "text",
            "took_ms": int((time.perf_counter() - started) * 1000),
            "page_count": count,
            "detected": detect("\n".join(texts), links),
            "pages": result_pages,
        }
    finally:
        document.close()
