"""Build the sample CVs the scanner tests read.

Run inside the cv-scanner image (it needs pdfminer's font metrics and Pillow):

    docker compose run --rm --no-deps \
        -v ./docker/cv-scanner/tests/samples:/out cv-scanner \
        python tests/samples/make_samples.py /out

All people, companies and contact details are made up. The phone numbers are
from ranges kept free for drama and examples.
"""

from __future__ import annotations

import hashlib
import io
import struct
import sys
import zipfile
from pathlib import Path

from pdfminer.fontmetrics import FONT_METRICS
from PIL import Image, ImageDraw, ImageFont

A4 = (595.28, 841.89)


# --------------------------------------------------------------------------
# A tiny PDF writer
# --------------------------------------------------------------------------

def esc(text: str) -> bytes:
    data = text.encode("cp1252")
    return data.replace(b"\\", b"\\\\").replace(b"(", b"\\(").replace(b")", b"\\)")


def metrics(base: str) -> dict:
    return FONT_METRICS[base][1]


def text_width(text: str, base: str, size: float, tc: float = 0.0) -> float:
    widths = metrics(base)
    return sum(widths.get(c, 556) for c in text) / 1000 * size + tc * len(text)


class Font:
    """A WinAnsi font: one of the standard 14, or a named font that borrows
    Helvetica's widths (to look like a design-tool export with subset fonts)."""

    def __init__(self, key: str, base: str, name: str | None = None):
        self.key, self.base, self.name = key, base, name or base

    def objects(self, pdf: "Pdf") -> int:
        if self.name == self.base:
            return pdf.add(
                b"<< /Type /Font /Subtype /Type1 /BaseFont /%s /Encoding /WinAnsiEncoding >>"
                % self.base.encode()
            )
        widths = metrics(self.base)
        row = []
        for code in range(32, 256):
            try:
                char = bytes([code]).decode("cp1252")
            except UnicodeDecodeError:
                char = None
            row.append(str(widths.get(char, 556) if char else 0))
        bold = "Bold" in self.base
        descriptor = pdf.add(
            b"<< /Type /FontDescriptor /FontName /%s /Flags %d /FontBBox [-166 -225 1000 931]"
            b" /ItalicAngle 0 /Ascent 718 /Descent -207 /CapHeight 718 /StemV %d >>"
            % (self.name.encode(), 32 + (262144 if bold else 0), 140 if bold else 88)
        )
        return pdf.add(
            b"<< /Type /Font /Subtype /TrueType /BaseFont /%s /FirstChar 32 /LastChar 255"
            b" /Widths [%s] /Encoding /WinAnsiEncoding /FontDescriptor %d 0 R >>"
            % (self.name.encode(), " ".join(row).encode(), descriptor)
        )


class Canvas:
    """One page. `top` values are the baseline's distance from the top edge."""

    def __init__(self, fonts: dict[str, Font], size=A4):
        self.fonts, self.w, self.h = fonts, size[0], size[1]
        self.ops: list[str] = []
        self.links: list[tuple[float, float, float, float, str]] = []

    def width(self, text, font, size, tc=0.0):
        return text_width(text, self.fonts[font].base, size, tc)

    def rect(self, x, top, w, h, rgb):
        self.ops.append("%.3f %.3f %.3f rg %.2f %.2f %.2f %.2f re f 0 g" % (*rgb, x, self.h - top - h, w, h))

    def text(self, x, top, text, font="R", size=10.5, rgb=None, tc=0.0, per_word=False):
        """Draw text; per_word draws each word on its own, without spaces."""
        colour = "%.3f %.3f %.3f rg " % rgb if rgb else ""
        reset = " 0 g" if rgb else ""
        if not per_word:
            self.ops.append(
                "%sBT /%s %.2f Tf %.2f Tc 1 0 0 1 %.2f %.2f Tm (%s) Tj ET%s"
                % (colour, font, size, tc, x, self.h - top, esc(text).decode("latin-1"), reset)
            )
            return self.width(text, font, size, tc)
        cursor = x
        space = self.width(" ", font, size) + tc
        for word in text.split(" "):
            self.ops.append(
                "%sBT /%s %.2f Tf %.2f Tc 1 0 0 1 %.2f %.2f Tm (%s) Tj ET%s"
                % (colour, font, size, tc, cursor, self.h - top, esc(word).decode("latin-1"), reset)
            )
            cursor += self.width(word, font, size, tc) + space
        return cursor - space - x

    def right(self, x_right, top, text, font="R", size=10.5, **kw):
        self.text(x_right - self.width(text, font, size, kw.get("tc", 0.0)), top, text, font, size, **kw)

    def wrap(self, text, font, size, width, tc=0.0):
        lines, current = [], ""
        for word in text.split():
            trial = (current + " " + word).strip()
            if current and self.width(trial, font, size, tc) > width:
                lines.append(current)
                current = word
            else:
                current = trial
        if current:
            lines.append(current)
        return lines

    def paragraph(self, x, top, text, width, font="R", size=10.5, leading=14.0, **kw):
        lines = self.wrap(text, font, size, width, kw.get("tc", 0.0))
        for i, line in enumerate(lines):
            self.text(x, top + i * leading, line, font, size, **kw)
        return top + len(lines) * leading

    def bullet(self, x, top, text, width, font="R", size=10.5, leading=14.0, **kw):
        self.text(x, top, "•", font, size, **kw)
        return self.paragraph(x + 12, top, text, width - 12, font, size, leading, **kw)

    def link(self, x, top, w, h, uri):
        self.links.append((x, self.h - top - h, x + w, self.h - top, uri))


def rc4(key: bytes, data: bytes) -> bytes:
    s = list(range(256))
    j = 0
    for i in range(256):
        j = (j + s[i] + key[i % len(key)]) % 256
        s[i], s[j] = s[j], s[i]
    i = j = 0
    out = bytearray()
    for byte in data:
        i = (i + 1) % 256
        j = (j + s[i]) % 256
        s[i], s[j] = s[j], s[i]
        out.append(byte ^ s[(s[i] + s[j]) % 256])
    return bytes(out)


PAD = bytes.fromhex("28BF4E5E4E758A4164004E56FFFA01082E2E00B6D0683E802F0CA9FE6453697A")


def padded(password: str) -> bytes:
    return (password.encode("latin-1") + PAD)[:32]


class Standard128:
    """PDF standard security handler, revision 3 (128-bit RC4)."""

    P = -3904

    def __init__(self, user: str, owner: str, file_id: bytes):
        digest = hashlib.md5(padded(owner)).digest()
        for _ in range(50):
            digest = hashlib.md5(digest).digest()
        owner_key = digest[:16]
        o = rc4(owner_key, padded(user))
        for i in range(1, 20):
            o = rc4(bytes(b ^ i for b in owner_key), o)

        digest = hashlib.md5(padded(user) + o + struct.pack("<i", self.P) + file_id).digest()
        for _ in range(50):
            digest = hashlib.md5(digest[:16]).digest()
        key = digest[:16]

        u = rc4(key, hashlib.md5(PAD + file_id).digest())
        for i in range(1, 20):
            u = rc4(bytes(b ^ i for b in key), u)

        self.key, self.o, self.u = key, o, u + bytes(16)

    def encrypt(self, number: int, data: bytes) -> bytes:
        object_key = hashlib.md5(self.key + struct.pack("<i", number)[:3] + b"\x00\x00").digest()
        return rc4(object_key[:16], data)

    def dictionary(self) -> bytes:
        return b"<< /Filter /Standard /V 2 /R 3 /Length 128 /P %d /O <%s> /U <%s> >>" % (
            self.P, self.o.hex().encode(), self.u.hex().encode()
        )


class Pdf:
    def __init__(self, security: Standard128 | None = None, file_id: bytes | None = None):
        self.objects: list[bytes | None] = []
        self.security = security
        self.file_id = file_id or hashlib.md5(b"nobari-sample").digest()

    def reserve(self) -> int:
        self.objects.append(None)
        return len(self.objects)

    def add(self, body: bytes) -> int:
        self.objects.append(body)
        return len(self.objects)

    def set(self, number: int, body: bytes) -> None:
        self.objects[number - 1] = body

    def stream(self, data: bytes) -> int:
        number = self.reserve()
        if self.security:
            data = self.security.encrypt(number, data)
        self.set(number, b"<< /Length %d >>\nstream\n" % len(data) + data + b"\nendstream")
        return number

    def build(self, pages: list[Canvas]) -> bytes:
        fonts = {}
        for canvas in pages:
            for key, font in canvas.fonts.items():
                if key not in fonts:
                    fonts[key] = font.objects(self)
        font_dict = b" ".join(b"/%s %d 0 R" % (k.encode(), n) for k, n in fonts.items())
        pages_number = self.reserve()
        kids = []
        for canvas in pages:
            content = self.stream("\n".join(canvas.ops).encode("latin-1"))
            annots = []
            for x0, y0, x1, y1, uri in canvas.links:
                uri_bytes = uri.encode("latin-1")
                number = self.reserve()
                if self.security:
                    uri_bytes = b"<" + self.security.encrypt(number, uri_bytes).hex().encode() + b">"
                else:
                    uri_bytes = b"(" + uri_bytes + b")"
                self.set(number,
                    b"<< /Type /Annot /Subtype /Link /Rect [%.2f %.2f %.2f %.2f] /Border [0 0 0]"
                    b" /A << /S /URI /URI %s >> >>" % (x0, y0, x1, y1, uri_bytes))
                annots.append(number)
            annot_ref = (b" /Annots [" + b" ".join(b"%d 0 R" % n for n in annots) + b"]") if annots else b""
            kids.append(self.add(
                b"<< /Type /Page /Parent %d 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << %s >> >>"
                b" /Contents %d 0 R%s >>" % (pages_number, canvas.w, canvas.h, font_dict, content, annot_ref)
            ))
        self.set(pages_number, b"<< /Type /Pages /Kids [%s] /Count %d >>" % (
            b" ".join(b"%d 0 R" % k for k in kids), len(kids)))
        root = self.add(b"<< /Type /Catalog /Pages %d 0 R >>" % pages_number)
        encrypt = self.add(self.security.dictionary()) if self.security else None

        out = bytearray(b"%PDF-1.4\n%\xe2\xe3\xcf\xd3\n")
        offsets = []
        for number, body in enumerate(self.objects, start=1):
            offsets.append(len(out))
            out += b"%d 0 obj\n" % number + body + b"\nendobj\n"
        xref = len(out)
        out += b"xref\n0 %d\n0000000000 65535 f \n" % (len(self.objects) + 1)
        out += b"".join(b"%010d 00000 n \n" % offset for offset in offsets)
        trailer = b"/Size %d /Root %d 0 R /ID [<%s> <%s>]" % (
            len(self.objects) + 1, root, self.file_id.hex().encode(), self.file_id.hex().encode())
        if encrypt:
            trailer += b" /Encrypt %d 0 R" % encrypt
        out += b"trailer\n<< " + trailer + b" >>\nstartxref\n%d\n%%EOF\n" % xref
        return bytes(out)


STANDARD = {"R": Font("R", "Helvetica"), "B": Font("B", "Helvetica-Bold")}


# --------------------------------------------------------------------------
# The samples
# --------------------------------------------------------------------------

def one_column() -> bytes:
    """A plain one-column CV, as Word or Google Docs export it."""
    c = Canvas(STANDARD)
    left, right, width = 56, 539, 483
    c.text(left, 80, "Ada Lovelace", "B", 24)
    c.text(left, 100, "Data Engineer, Berlin, Germany", "R", 11)
    c.text(left, 118, "ada.lovelace@example.com  |  +44 20 7946 0958  |  linkedin.com/in/ada-lovelace-demo", "R", 10)

    y = 152
    c.text(left, y, "Profile", "B", 14)
    y = c.paragraph(left, y + 20, PROFILE_ADA, width)

    y += 16
    c.text(left, y, "Experience", "B", 14)
    y += 20
    c.text(left, y, "Senior Data Engineer, Analytical Engines Ltd", "B", 11)
    c.right(right, y, "2019 – 2024", "R", 10)
    y += 14
    c.text(left, y, "London, United Kingdom", "R", 10.5)
    y += 18
    for item in BULLETS_ADA:
        y = c.bullet(left + 10, y, item, width - 10)
    y += 10
    c.text(left, y, "Data Analyst, Difference Works GmbH", "B", 11)
    c.right(right, y, "2016 – 2019", "R", 10)
    y += 14
    c.text(left, y, "Hamburg, Germany", "R", 10.5)
    y += 18
    y = c.bullet(left + 10, y, "Built the monthly sales dashboard used by 120 people across four countries.", width - 10)

    y += 16
    c.text(left, y, "Education", "B", 14)
    y += 20
    c.text(left, y, "MSc Mathematics, University of London", "B", 11)
    c.right(right, y, "2014 – 2016", "R", 10)

    y += 32
    c.text(left, y, "Skills", "B", 14)
    y = c.paragraph(left, y + 20, "Python, SQL, dbt, Airflow, Power BI, Docker", width)

    y += 16
    c.text(left, y, "Languages", "B", 14)
    c.paragraph(left, y + 20, "English (native), German (C1), French (B2)", width)
    return Pdf().build([c])


PROFILE_ADA = (
    "Data engineer with eight years of experience building reliable pipelines and "
    "reporting for finance and logistics teams. I enjoy turning messy spreadsheets "
    "into clean, documented data products that people trust."
)
BULLETS_ADA = [
    "Led a team of four engineers that moved 40 nightly jobs to Airflow.",
    "Cut reporting costs by 30% with incremental dbt models.",
    "Introduced data quality checks that catch broken feeds before the morning "
    "reports go out, so the finance team no longer has to fix numbers by hand.",
]


def two_column() -> bytes:
    """A sidebar CV: contact and skills on the left, experience on the right.

    Lines in both columns share baselines, so a reader that only follows the
    text rows would mix them.
    """
    c = Canvas(STANDARD)
    c.rect(0, 100, 200, A4[1] - 100, (0.93, 0.94, 0.96))
    c.text(36, 62, "Grace Hopper", "B", 26)
    c.text(36, 84, "Analytics engineer with a focus on BI, data quality and clear reporting", "R", 12)

    side, main, main_right = 36, 230, 559
    main_width = main_right - main

    # Sidebar
    y = 136
    c.text(side, y, "Contact", "B", 13)
    for line in ["grace.hopper@example.de", "+49 30 901820", "Munich, Germany", "github.com/grace-demo"]:
        y += 14
        c.text(side, y, line, "R", 10)
    y += 30
    c.text(side, y, "Skills", "B", 13)
    for line in ["Python", "SQL and dbt", "Power BI", "Docker"]:
        y += 14
        c.text(side, y, line, "R", 10)
    y += 30
    c.text(side, y, "Languages", "B", 13)
    for line in ["English (C2)", "German (B2)"]:
        y += 14
        c.text(side, y, line, "R", 10)

    # Main column, starting on the same baseline as "Contact"
    y = 136
    c.text(main, y, "Profile", "B", 13)
    y = c.paragraph(main, y + 18, PROFILE_GRACE, main_width, size=10, leading=14)
    y += 16
    c.text(main, y, "Experience", "B", 13)
    y += 18
    c.text(main, y, "Analytics Engineer, Compiler Systems AG", "B", 11)
    c.right(main_right, y, "2020 – today", "R", 10)
    y += 18
    for item in BULLETS_GRACE:
        y = c.bullet(main + 6, y, item, main_width - 6, size=10, leading=14)
    y += 16
    c.text(main, y, "Education", "B", 13)
    y += 18
    c.text(main, y, "BSc Computer Science, TU München", "B", 11)
    c.right(main_right, y, "2015 – 2019", "R", 10)
    return Pdf().build([c])


PROFILE_GRACE = (
    "Analytics engineer who builds the models and dashboards behind weekly business "
    "reviews. Calm under deadlines and happy to explain numbers to people who do not "
    "work with data every day."
)
BULLETS_GRACE = [
    "Rebuilt the revenue model in dbt and cut the dashboard load time from 40 to 6 seconds.",
    "Wrote the team's SQL style guide and ran monthly training for analysts.",
]


CANVA_FONTS = {
    "R": Font("R", "Helvetica", "BCDEEF+OpenSans-Regular"),
    "B": Font("B", "Helvetica-Bold", "BCDEEE+Montserrat-Bold"),
}


def canva_export() -> bytes:
    """A design-tool CV: dark sidebar, subset font names, letter-spaced ALL
    CAPS headings, every word drawn on its own and links on the contact lines."""
    c = Canvas(CANVA_FONTS)
    white = (1, 1, 1)
    c.rect(0, 0, 205, A4[1], (0.16, 0.23, 0.31))

    side, main, main_right = 30, 235, 565
    main_width = main_right - main
    word = {"per_word": True}

    c.text(main, 70, "LENA SCHMIDT", "B", 28, tc=3)
    c.text(main, 92, "Projektmanagerin", "R", 13, tc=1, **word)

    # Sidebar
    y = 140
    c.text(side, y, "KONTAKT", "B", 12, rgb=white, tc=2.5)
    y += 20
    email = "lena.schmidt@example.de"
    w = c.text(side, y, email, "R", 10, rgb=white)
    c.link(side, y - 10, w, 13, "mailto:" + email)
    y += 15
    c.text(side, y, "+49 170 1234567", "R", 10, rgb=white, **word)
    y += 15
    c.text(side, y, "Hamburg", "R", 10, rgb=white)
    y += 15
    w = c.text(side, y, "LinkedIn-Profil", "R", 10, rgb=white)
    c.link(side, y - 10, w, 13, "https://www.linkedin.com/in/lena-schmidt-demo/")

    y += 36
    c.text(side, y, "KENNTNISSE", "B", 12, rgb=white, tc=2.5)
    for line in ["MS Project", "Scrum (PSM I)", "SAP S/4HANA", "Jira & Confluence"]:
        y += 16
        c.text(side, y, line, "R", 10, rgb=white, **word)

    y += 36
    c.text(side, y, "SPRACHEN", "B", 12, rgb=white, tc=2.5)
    for line in ["Deutsch (Muttersprache)", "Englisch (C1)"]:
        y += 16
        c.text(side, y, line, "R", 10, rgb=white, **word)

    # Main column; "P R O F I L" is typed with spaces, as some templates do
    y = 140
    c.text(main, y, "P R O F I L", "B", 12, tc=1)
    y = c.paragraph(main, y + 20, PROFILE_LENA, main_width, size=10, leading=15, **word)

    y += 18
    c.text(main, y, "BERUFSERFAHRUNG", "B", 12, tc=2.5)
    y += 22
    c.text(main, y, "Projektmanagerin", "B", 11, **word)
    y += 15
    c.text(main, y, "Hafen Logistik GmbH, Hamburg | 03/2020 – heute", "R", 10, **word)
    y += 18
    for item in BULLETS_LENA:
        c.text(main + 4, y, "•", "R", 10)
        y = c.paragraph(main + 16, y, item, main_width - 16, size=10, leading=15, **word)

    y += 18
    c.text(main, y, "AUSBILDUNG", "B", 12, tc=2.5)
    y += 22
    c.text(main, y, "B.Sc. Wirtschaftsingenieurwesen", "B", 11, **word)
    y += 15
    c.text(main, y, "Universität Bremen | 2013 – 2017", "R", 10, **word)
    return Pdf().build([c])


PROFILE_LENA = (
    "Projektmanagerin mit sieben Jahren Erfahrung in Logistik und Hafenwirtschaft. "
    "Ich bringe Teams zusammen, halte Termine und Budgets im Blick und sorge dafür, "
    "dass alle wissen, was als Nächstes zu tun ist."
)
BULLETS_LENA = [
    "Leitung von zwölf Digitalisierungsprojekten mit einem Budget von 2,4 Mio. Euro.",
    "Einführung von Scrum in drei Teams; Lieferzeiten um 25 Prozent verkürzt.",
]


def scanned() -> bytes:
    """A CV that was printed and scanned: one image, no text layer."""
    dpi = 300
    width, height = round(A4[0] / 72 * dpi), round(A4[1] / 72 * dpi)
    image = Image.new("L", (width, height), 255)
    draw = ImageDraw.Draw(image)

    def font(points):
        return ImageFont.load_default(size=round(points / 72 * dpi))

    left = 240
    y = 260
    for text, points, gap in [
        ("Max Mustermann", 24, 70),
        ("max.mustermann@example.de  |  +49 30 1234567", 11, 110),
        ("Berufserfahrung", 16, 90),
        ("Elektriker, Stadtwerke Musterstadt, 2018 - 2024", 11, 20),
        ("Wartung und Reparatur von Schaltanlagen in Wohn- und", 11, 20),
        ("Gewerbebauten.", 11, 110),
        ("Ausbildung", 16, 90),
        ("Elektroniker, Berufsschule Musterstadt, 2015 - 2018", 11, 110),
        ("Sprachen", 16, 90),
        ("Deutsch (Muttersprache), Englisch (B1)", 11, 60),
    ]:
        draw.text((left, y), text, fill=0, font=font(points))
        y += round(points / 72 * dpi) + gap

    buffer = io.BytesIO()
    image.save(buffer, "PDF", resolution=dpi)
    return buffer.getvalue()


def password_protected() -> bytes:
    """A CV that opens only with a password ("nobari")."""
    file_id = hashlib.md5(b"nobari-password-sample").digest()
    security = Standard128("nobari", "nobari-owner", file_id)
    c = Canvas(STANDARD)
    c.text(56, 80, "Secret Candidate", "B", 24)
    c.paragraph(56, 110, "This CV can only be opened with its password.", 483)
    return Pdf(security, file_id).build([c])


def word_cv() -> bytes:
    """A Word CV (.docx), which the scanner must refuse: PDF only."""
    buffer = io.BytesIO()
    with zipfile.ZipFile(buffer, "w", zipfile.ZIP_DEFLATED) as docx:
        docx.writestr("[Content_Types].xml",
            '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            '<Default Extension="xml" ContentType="application/xml"/>'
            '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>')
        docx.writestr("word/document.xml",
            '<?xml version="1.0" encoding="UTF-8"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            '<w:body><w:p><w:r><w:t>Ada Lovelace, Data Engineer</w:t></w:r></w:p></w:body></w:document>')
    return buffer.getvalue()


SAMPLES = {
    "one-column.pdf": one_column,
    "two-column.pdf": two_column,
    "canva-export.pdf": canva_export,
    "scanned.pdf": scanned,
    "password-protected.pdf": password_protected,
    "word-cv.docx": word_cv,
}


if __name__ == "__main__":
    target = Path(sys.argv[1] if len(sys.argv) > 1 else Path(__file__).parent)
    target.mkdir(parents=True, exist_ok=True)
    for name, build in SAMPLES.items():
        (target / name).write_bytes(build())
        print(f"wrote {name}")
