"""Turn positioned words into lines, blocks, columns and sections.

Coordinates are PDF points with the origin at the top left of the page, the
same for words read from the text layer (pdfplumber) and from OCR.

    words  ->  lines (one baseline, split at wide gaps)
           ->  blocks (lines close together with overlapping x ranges)
    headings: font size >= 1.15 x the body size, a bold font, a short
              ALL-CAPS line, or a known CV section name (EN/DE)
    columns:  found from empty vertical strips (gutters) with headings on
              both sides, so two-column CVs keep their columns apart
    sections: each block gets the nearest section heading above it in its
              own column
"""

from __future__ import annotations

import re
import statistics
from dataclasses import dataclass, field

HEADING_RATIO = 1.15

BOLD_FONT = re.compile(
    r"(bold|black|heavy|semibold|demibold|extrabold|ultrabold|,b\b|-b$|\bbd\b)", re.I
)

BULLET_CHARS = set("•●○◦▪▫■□►▸▶➢➤➔→✓✔❖◆◇♦*·‣⁃")
NUMBERED = re.compile(r"^(\d{1,2}|[a-z])[.)]\s+\S")

SECTION_NAMES = {
    # English
    "profile", "personal profile", "professional profile", "about me", "summary",
    "professional summary", "career summary", "objective", "career objective",
    "experience", "work experience", "professional experience", "relevant experience",
    "employment", "employment history", "work history", "career", "career history",
    "education", "academic background", "qualifications", "skills", "key skills",
    "technical skills", "core skills", "soft skills", "it skills", "competencies",
    "core competencies", "expertise", "languages", "language skills", "certifications",
    "certificates", "licenses", "licences", "courses", "training", "projects",
    "publications", "awards", "achievements", "honours", "honors", "volunteering",
    "volunteer experience", "interests", "hobbies", "references", "contact",
    "contact details", "contact information", "personal details", "personal information",
    "personal data", "tools", "software", "strengths",
    # German
    "profil", "über mich", "kurzprofil", "persönliches profil", "zusammenfassung",
    "berufserfahrung", "berufliche erfahrung", "berufliche laufbahn",
    "beruflicher werdegang", "werdegang", "praxiserfahrung", "praktika", "ausbildung",
    "schulbildung", "schulische ausbildung", "studium", "bildung", "bildungsweg",
    "akademischer werdegang", "kenntnisse", "fähigkeiten", "fachkenntnisse",
    "edv-kenntnisse", "it-kenntnisse", "kompetenzen", "sprachen", "sprachkenntnisse",
    "zertifikate", "zertifizierungen", "weiterbildung", "weiterbildungen",
    "fortbildungen", "kurse", "projekte", "auszeichnungen", "ehrenamt",
    "ehrenamtliches engagement", "interessen", "hobbys", "referenzen", "kontakt",
    "kontaktdaten", "persönliche daten", "persönliche angaben", "stärken", "sonstiges",
}


@dataclass
class Word:
    text: str
    x0: float
    x1: float
    top: float
    bottom: float
    size: float
    bold: bool = False
    # Line key for grouping: the bottom of the word unless OCR gave its line.
    row_key: float | None = None

    @property
    def baseline(self) -> float:
        return self.bottom if self.row_key is None else self.row_key


@dataclass
class Line:
    words: list[Word]
    text: str
    x0: float
    x1: float
    top: float
    bottom: float
    size: float
    bold: bool
    caps: bool
    bullet: bool = False       # starts with a bullet glyph (removed from text)
    numbered: bool = False     # starts with "1." or "a)" (kept in text)
    heading: bool = False
    section_heading: bool = False
    col: int | None = 0        # None: crosses a column gutter


@dataclass
class Block:
    lines: list[Line]
    kind: str                  # heading | text | list
    col: int | None
    section: str | None = None
    id: str = ""
    text: str = ""

    @property
    def x0(self) -> float:
        return min(line.x0 for line in self.lines)

    @property
    def x1(self) -> float:
        return max(line.x1 for line in self.lines)

    @property
    def top(self) -> float:
        return min(line.top for line in self.lines)

    @property
    def bottom(self) -> float:
        return max(line.bottom for line in self.lines)

    @property
    def is_section_heading(self) -> bool:
        return self.kind == "heading" and self.lines[0].section_heading


@dataclass
class PageLayout:
    width: float
    height: float
    lines: list[Line] = field(default_factory=list)
    blocks: list[Block] = field(default_factory=list)


# --------------------------------------------------------------------------
# Helpers
# --------------------------------------------------------------------------

def is_bold(fontname: str | None) -> bool:
    return bool(fontname) and bool(BOLD_FONT.search(fontname))


def body_size(words: list[Word]) -> float:
    """The font size most of the text is set in (median weighted by characters)."""
    sized = sorted((w.size, len(w.text)) for w in words if w.size > 0)
    if not sized:
        return 10.0
    half = sum(weight for _, weight in sized) / 2
    running = 0
    for size, weight in sized:
        running += weight
        if running >= half:
            return size
    return sized[-1][0]


def normalise_name(text: str) -> str:
    return re.sub(r"\s+", " ", text.strip().rstrip(":").strip()).lower()


def is_section_name(text: str) -> bool:
    name = normalise_name(text)
    if name in SECTION_NAMES:
        return True
    parts = re.split(r"\s*(?:&|\+|/|,|\band\b|\bund\b)\s*", name)
    return any(part in SECTION_NAMES for part in parts if part)


def clean_heading(text: str) -> str:
    return re.sub(r"\s+", " ", text.strip().rstrip(":").strip())


def _caps(text: str) -> bool:
    letters = [c for c in text if c.isalpha()]
    return len(letters) >= 4 and all(c.isupper() for c in letters)


def _bullet(text: str) -> tuple[bool, bool, str]:
    """(bullet, numbered, text without the bullet glyph)."""
    t = text.lstrip()
    if not t:
        return False, False, text
    first = t[0]
    if first in BULLET_CHARS or 0xE000 <= ord(first) <= 0xF8FF:
        rest = t[1:].lstrip()
        if rest:
            return True, False, rest
    if first in "-–—" and len(t) > 2 and t[1] == " ":
        return True, False, t[2:].lstrip()
    if NUMBERED.match(t):
        return False, True, t
    return False, False, text


def _join_words(words: list[Word]) -> str:
    """Join words with spaces, keeping letter-spaced headings together.

    "L E N A   S C H M I D T" (letters drawn one by one, as design tools do)
    becomes "LENA SCHMIDT": the small gaps join letters, the wide ones are spaces.
    """
    if len(words) == 1:
        return words[0].text
    gaps = [b.x0 - a.x1 for a, b in zip(words, words[1:])]
    singles = sum(1 for w in words if len(w.text) == 1 and w.text.isalpha())
    spaced = len(words) >= 3 and singles >= 0.8 * len(words)
    letter_gap = min((g for g in gaps if g > -1), default=0)
    text = words[0].text
    for gap, a, b in zip(gaps, words, words[1:]):
        size = max(a.size, b.size)
        if spaced:
            glue = gap <= letter_gap * 1.6 + 0.5
        else:
            glue = gap < 0.12 * size
        text += ("" if glue else " ") + b.text
    return text


def _make_line(words: list[Word]) -> Line:
    words = sorted(words, key=lambda w: w.x0)
    text = _join_words(words)
    bullet, numbered, text = _bullet(text)
    chars = sum(len(w.text) for w in words) or 1
    size = sum(w.size * len(w.text) for w in words) / chars
    return Line(
        words=words,
        text=text,
        x0=min(w.x0 for w in words),
        x1=max(w.x1 for w in words),
        top=min(w.top for w in words),
        bottom=max(w.bottom for w in words),
        size=size,
        bold=all(w.bold for w in words),
        caps=_caps(text),
        bullet=bullet,
        numbered=numbered,
    )


# --------------------------------------------------------------------------
# Words -> lines
# --------------------------------------------------------------------------

def group_lines(words: list[Word]) -> list[Line]:
    """Words on the same baseline form a row; wide gaps split a row into lines."""
    rows: list[list[Word]] = []
    keys: list[float] = []
    for word in sorted(words, key=lambda w: (w.baseline, w.x0)):
        placed = False
        for i in range(len(rows) - 1, max(-1, len(rows) - 4), -1):
            tolerance = max(1.5, 0.3 * min(word.size, rows[i][0].size))
            if abs(word.baseline - keys[i]) <= tolerance:
                rows[i].append(word)
                placed = True
                break
        if not placed:
            rows.append([word])
            keys.append(word.baseline)

    lines: list[Line] = []
    for row in rows:
        row.sort(key=lambda w: w.x0)
        current = [row[0]]
        for prev, word in zip(row, row[1:]):
            gap = word.x0 - prev.x1
            if gap > max(1.0 * max(prev.size, word.size), 7.0):
                lines.append(_make_line(current))
                current = [word]
            else:
                current.append(word)
        lines.append(_make_line(current))
    return lines


# --------------------------------------------------------------------------
# Headings
# --------------------------------------------------------------------------

def _looks_like_heading(line: Line, body: float) -> bool:
    text = line.text.strip()
    n_words = len(text.split())
    letters = [c for c in text if c.isalpha()]
    if line.bullet or line.numbered or n_words == 0 or n_words > 8 or len(text) > 60:
        return False
    if len(letters) < 2 or "@" in text or re.search(r"https?://|www\.", text, re.I):
        return False
    vocab = n_words <= 5 and is_section_name(text)
    if vocab:
        return True
    if sum(c.isdigit() for c in text) >= 4:            # dates, phone numbers
        return False
    if n_words > 2 and text.endswith((".", ",", ";")):  # a sentence
        return False
    big = line.size >= HEADING_RATIO * body
    caps = line.caps and n_words <= 4 and "," not in text and not any(c.isdigit() for c in text)
    return big or line.bold or caps


def _style(line: Line) -> tuple[float, bool, bool]:
    return (round(line.size * 2) / 2, line.bold, line.caps)


def mark_headings(lines: list[Line], body: float) -> None:
    """Mark headings, then which of them start a section.

    Section headings are the ones named like CV sections ("Experience",
    "Berufserfahrung") and any heading set in the same strong style (bigger
    or ALL CAPS), so "MEINE STÄRKEN" counts when "BERUFSERFAHRUNG" looks the
    same. Bold job titles stay headings but do not start a new section. With
    no known section names at all, every heading starts a section.
    """
    heads = [line for line in lines if _looks_like_heading(line, body)]
    for line in heads:
        line.heading = True

    named = [h for h in heads if is_section_name(h.text)]
    if not named:
        for h in heads:
            h.section_heading = True
        return
    strong = {
        _style(h) for h in named
        if h.size >= HEADING_RATIO * body or h.caps
    }
    for h in heads:
        h.section_heading = is_section_name(h.text) or _style(h) in strong


# --------------------------------------------------------------------------
# Columns
# --------------------------------------------------------------------------

def find_gutters(lines: list[Line]) -> list[tuple[float, float]]:
    """Empty vertical strips that split the page into columns.

    A strip counts when hardly any text crosses it (a full-width name or
    header may) and the columns on both sides have their own headings, or a
    good share of the text. A date column beside the content of a German
    tabular CV has neither, so it stays one column.
    """
    if len(lines) < 4:
        return []
    lo = min(line.x0 for line in lines)
    hi = max(line.x1 for line in lines)
    width = int(hi - lo) + 1
    if width < 50:
        return []
    coverage = [0.0] * width
    total = 0.0
    for line in lines:
        height = max(line.bottom - line.top, 1.0)
        total += height
        for i in range(max(0, int(line.x0 - lo)), min(width, int(line.x1 - lo))):
            coverage[i] += height
    limit = 0.06 * total

    candidates: list[tuple[float, float]] = []
    start = None
    for i, value in enumerate(coverage + [limit + 1]):
        if value <= limit and start is None:
            start = i
        elif value > limit and start is not None:
            if start > 0 and i < width and i - start >= 8:
                candidates.append((lo + start, lo + i))
            start = None

    def columns(gutters):
        result: list[list[Line]] = [[] for _ in range(len(gutters) + 1)]
        for line in lines:
            column = _column_of(line, gutters)
            if column is not None:
                result[column].append(line)
        return result

    area_total = sum((line.x1 - line.x0) * (line.bottom - line.top) for line in lines) or 1.0

    def strong(members):
        if any(m.heading for m in members):
            return True
        area = sum((m.x1 - m.x0) * (m.bottom - m.top) for m in members)
        return area >= 0.25 * area_total and len(members) >= 4

    gutters = candidates[:]
    changed = True
    while gutters and changed:
        changed = False
        cols = columns(gutters)
        for j, gutter in enumerate(gutters):
            if not (strong(cols[j]) and strong(cols[j + 1])):
                gutters.remove(gutter)
                changed = True
                break
    return gutters


def _column_of(line: Line, gutters: list[tuple[float, float]]) -> int | None:
    """Column index of a line, or None when it crosses a gutter."""
    if any(line.x0 < a and line.x1 > b for a, b in gutters):
        return None
    centre = (line.x0 + line.x1) / 2
    return sum(1 for a, b in gutters if (a + b) / 2 < centre)


def assign_columns(lines: list[Line], gutters: list[tuple[float, float]]) -> None:
    for line in lines:
        line.col = _column_of(line, gutters)


# --------------------------------------------------------------------------
# Lines -> blocks
# --------------------------------------------------------------------------

def _overlap(a0: float, a1: float, b0: float, b1: float) -> float:
    return min(a1, b1) - max(a0, b0)


def build_blocks(lines: list[Line]) -> list[Block]:
    blocks: list[Block] = []
    for line in sorted(lines, key=lambda l: (l.top, l.x0)):
        if line.heading:
            blocks.append(Block([line], "heading", line.col))
            continue
        best, best_gap = None, None
        for block in blocks[-12:]:
            last = block.lines[-1]
            if block.kind == "heading" or block.col != line.col:
                continue
            if _overlap(block.x0, block.x1, line.x0, line.x1) <= 0:
                continue
            gap = line.top - block.bottom
            if gap < -0.5 * line.size or gap > 0.65 * max(line.size, last.size):
                continue
            if max(line.size, last.size) / max(min(line.size, last.size), 0.1) > 1.2:
                continue
            if line.bullet or line.numbered:
                first = block.lines[0]
                if block.kind != "list" or abs(line.x0 - first.x0) > 3:
                    continue
            elif block.kind == "list" and line.x0 <= block.lines[0].x0 + 1:
                continue
            if best_gap is None or gap < best_gap:
                best, best_gap = block, gap
        if best is not None:
            best.lines.append(line)
        else:
            kind = "list" if (line.bullet or line.numbered) else "text"
            blocks.append(Block([line], kind, line.col))
    return blocks


def _is_prose(block: Block, left_edge: float, right_edge: float) -> bool:
    """A paragraph of running text rather than a stack of short lines.

    Running text fills its lines to the column edge and has several words a
    line; a contact list or a list of skills does neither.
    """
    if len(block.lines) < 2:
        return False
    width = max(right_edge - left_edge, 1.0)
    full = [line for line in block.lines[:-1] if line.x1 >= right_edge - 0.15 * width]
    words = sum(len(line.text.split()) for line in block.lines) / len(block.lines)
    return len(full) >= 0.5 * (len(block.lines) - 1) and words >= 5


def block_text(block: Block, left_edge: float, right_edge: float) -> str:
    """Lines of a block as copy-ready text.

    Wrapped lines of a paragraph (and of a bullet point) are joined into one;
    short lines such as an address or a list of skills keep their line breaks.
    A paragraph line counts as wrapped when the next line's first word would
    not have fit before the column's right edge.
    """
    prose = block.kind == "text" and _is_prose(block, left_edge, right_edge)
    out: list[str] = []
    prev: Line | None = None
    for line in block.lines:
        starts_item = line.bullet or line.numbered
        text = ("• " + line.text) if line.bullet else line.text
        if prev is None or starts_item:
            out.append(text)
        else:
            first = line.words[0]
            needed = prev.x1 + 0.3 * line.size + (first.x1 - first.x0)
            wrapped = prose and needed > right_edge - 1 and not out[-1].endswith(":")
            if wrapped or block.kind == "list":
                glue = "" if out[-1].endswith("-") and out[-1][-2:-1].isalpha() else " "
                out[-1] = out[-1] + glue + line.text
            else:
                out.append(text)
        prev = line
    return "\n".join(out)


def order_blocks(blocks: list[Block]) -> list[Block]:
    """Reading order: column by column, with full-width blocks between bands."""
    spanning = sorted((b for b in blocks if b.col is None), key=lambda b: (b.top, b.x0))
    position = {id(b): i for i, b in enumerate(spanning)}

    def key(block: Block):
        if block.col is None:
            return (position[id(block)] + 1, -1, block.top, block.x0)
        band = sum(1 for s in spanning if s.top < block.top)
        return (band, block.col, block.top, block.x0)

    return sorted(blocks, key=key)


def layout_page(page: PageLayout) -> None:
    gutters = find_gutters(page.lines)
    assign_columns(page.lines, gutters)
    blocks = build_blocks(page.lines)
    edges: dict[int | None, tuple[float, float]] = {}
    for line in page.lines:
        left, right = edges.get(line.col, (line.x0, line.x1))
        edges[line.col] = (min(left, line.x0), max(right, line.x1))
    for block in blocks:
        block.text = block_text(block, *edges.get(block.col, (block.x0, block.x1)))
    page.blocks = order_blocks(blocks)


def assign_sections(pages: list[PageLayout]) -> None:
    """Each block gets the nearest section heading above it in its column.

    Blocks above the first heading of a page carry on the last section of the
    page before (a CV section often runs over the page break).
    """
    carry: str | None = None
    for page in pages:
        heads = [b for b in page.blocks if b.is_section_heading]
        for block in heads:
            block.section = clean_heading(block.text)
        for block in page.blocks:
            if block.is_section_heading:
                continue
            candidates = [
                h for h in heads
                if h.top <= block.top + 2
                and (h.col == block.col or h.col is None or block.col is None)
            ]
            if candidates:
                block.section = max(candidates, key=lambda h: (h.top, -h.x0)).section
            else:
                block.section = carry
        for block in reversed(page.blocks):
            if block.section:
                carry = block.section
                break


def analyse(pages: list[PageLayout], words_by_page: list[list[Word]]) -> None:
    """Fill each page's lines and blocks from its words."""
    body = body_size([w for words in words_by_page for w in words])
    for page, words in zip(pages, words_by_page):
        page.lines = group_lines(words) if words else []
    mark_headings([line for page in pages for line in page.lines], body)
    for page in pages:
        layout_page(page)
    assign_sections(pages)
    n = 0
    for number, page in enumerate(pages, start=1):
        for block in page.blocks:
            n += 1
            block.id = f"p{number}-b{n}"


def median(values: list[float], default: float = 0.0) -> float:
    return statistics.median(values) if values else default
