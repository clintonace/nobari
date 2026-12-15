"""The /health and /scan endpoints, run against the sample CVs."""

import base64
import io

from PIL import Image

from conftest import block_with, blocks, sample


def post(client, name: str, data: bytes, mime: str = "application/pdf"):
    return client.post("/scan", files={"file": (name, data, mime)})


# --------------------------------------------------------------------------
# Health and refusals
# --------------------------------------------------------------------------

def test_health_reports_ocr_languages(client):
    response = client.get("/health")

    assert response.status_code == 200
    assert response.json()["status"] == "ok"
    assert {"eng", "deu"} <= set(response.json()["ocr_languages"])


def test_refuses_a_word_file(client):
    response = post(client, "word-cv.docx", sample("word-cv.docx"),
                    "application/vnd.openxmlformats-officedocument.wordprocessingml.document")

    assert response.status_code == 422
    assert response.json()["error"] == "not_pdf"


def test_refuses_a_word_file_renamed_to_pdf(client):
    response = post(client, "cv.pdf", sample("word-cv.docx"))

    assert response.status_code == 422
    assert response.json()["error"] == "not_pdf"


def test_refuses_a_password_protected_pdf(client):
    response = post(client, "password-protected.pdf", sample("password-protected.pdf"))

    assert response.status_code == 422
    assert response.json() == {
        "error": "password_protected",
        "message": "The PDF is protected with a password.",
    }


def test_refuses_files_over_5_mb(client):
    response = post(client, "big.pdf", b"%PDF-1.4\n" + b" " * (5 * 1024 * 1024))

    assert response.status_code == 422
    assert response.json()["error"] == "too_large"


def test_accepts_a_pdf_of_exactly_5_mb(client):
    data = sample("one-column.pdf")
    data += b"\n" * (5 * 1024 * 1024 - len(data))

    assert post(client, "cv.pdf", data).status_code == 200


def test_refuses_a_broken_pdf(client):
    response = post(client, "cv.pdf", b"%PDF-1.7\nthis is not really a PDF")

    assert response.status_code == 422
    assert response.json()["error"] == "unreadable"


def test_refuses_a_request_without_a_file(client):
    response = client.post("/scan", data={"cv": "nothing"})

    assert response.status_code == 422
    assert response.json()["error"] == "no_file"


# --------------------------------------------------------------------------
# Response shape
# --------------------------------------------------------------------------

def test_returns_pages_blocks_and_contacts(scan):
    result = scan("one-column.pdf")

    assert set(result) >= {"pages", "detected", "method", "took_ms"}
    assert result["method"] == "text"
    assert isinstance(result["took_ms"], int)
    assert set(result["detected"]) == {"emails", "phones", "urls", "linkedin"}

    page = result["pages"][0]
    assert page["number"] == 1
    assert (page["width"], page["height"]) == (595.28, 841.89)

    ids = [b["id"] for b in blocks(result)]
    assert len(ids) == len(set(ids))
    for block in blocks(result):
        assert block["kind"] in {"heading", "text", "list"}
        x0, y0, x1, y1 = block["bbox"]
        assert 0 <= x0 < x1 <= 1 and 0 <= y0 < y1 <= 1
        assert block["text"].strip()


def test_renders_each_page_as_a_png_at_one_and_a_half_times(scan):
    page = scan("one-column.pdf")["pages"][0]
    image = Image.open(io.BytesIO(base64.b64decode(page["image_png_base64"])))

    assert image.format == "PNG"
    assert abs(image.width - page["width"] * 1.5) <= 1
    assert abs(image.height - page["height"] * 1.5) <= 1


def test_block_boxes_match_the_text_on_the_page(scan):
    heading = block_with(scan("one-column.pdf"), "Profile")

    # "Profile" is drawn at x = 56 pt with its baseline 152 pt from the top
    x0, y0, x1, y1 = heading["bbox"]
    assert abs(x0 - 56 / 595.28) < 0.005
    assert y0 < 152 / 841.89 < y1


# --------------------------------------------------------------------------
# One column
# --------------------------------------------------------------------------

def test_one_column_headings_start_sections(scan):
    result = scan("one-column.pdf")
    headings = {b["text"]: b["section"] for b in blocks(result) if b["kind"] == "heading"}

    for name in ["Profile", "Experience", "Education", "Skills", "Languages"]:
        assert headings[name] == name


def test_one_column_blocks_get_the_section_above_them(scan):
    result = scan("one-column.pdf")

    assert block_with(result, "Data engineer with eight years")["section"] == "Profile"
    assert block_with(result, "Led a team of four")["section"] == "Experience"
    assert block_with(result, "Python, SQL, dbt")["section"] == "Skills"
    assert block_with(result, "English (native)")["section"] == "Languages"
    assert block_with(result, "Ada Lovelace")["section"] is None


def test_bold_job_titles_do_not_start_a_new_section(scan):
    result = scan("one-column.pdf")
    title = block_with(result, "Senior Data Engineer, Analytical Engines Ltd")

    assert title["kind"] == "heading"
    assert title["section"] == "Experience"
    assert block_with(result, "London, United Kingdom")["section"] == "Experience"


def test_paragraphs_are_unwrapped_and_bullets_kept_as_a_list(scan):
    result = scan("one-column.pdf")
    profile = block_with(result, "Data engineer with eight years")
    bullets = block_with(result, "Led a team of four")

    assert profile["text"].startswith("Data engineer with eight years of experience building reliable pipelines and reporting")
    assert "\n" not in profile["text"]
    assert bullets["kind"] == "list"
    assert bullets["text"].split("\n") == [
        "• Led a team of four engineers that moved 40 nightly jobs to Airflow.",
        "• Cut reporting costs by 30% with incremental dbt models.",
        "• Introduced data quality checks that catch broken feeds before the morning reports "
        "go out, so the finance team no longer has to fix numbers by hand.",
    ]


def test_right_aligned_dates_are_their_own_block(scan):
    result = scan("one-column.pdf")

    assert block_with(result, "2019 – 2024")["text"] == "2019 – 2024"
    assert block_with(result, "2019 – 2024")["section"] == "Experience"


def test_one_column_detects_contacts(scan):
    detected = scan("one-column.pdf")["detected"]

    assert detected["emails"] == ["ada.lovelace@example.com"]
    assert detected["phones"] == ["+44 20 7946 0958"]
    assert detected["linkedin"] == "https://www.linkedin.com/in/ada-lovelace-demo"


# --------------------------------------------------------------------------
# Two columns
# --------------------------------------------------------------------------

SIDEBAR = ["grace.hopper@example.de", "Python", "Power BI", "English (C2)", "Contact", "Skills"]
MAIN = ["Analytics engineer who builds", "Rebuilt the revenue model", "Profile", "Experience", "BSc Computer"]


def test_two_columns_never_share_a_block(scan):
    for block in blocks(scan("two-column.pdf")):
        in_sidebar = any(text in block["text"] for text in SIDEBAR)
        in_main = any(text in block["text"] for text in MAIN)
        assert not (in_sidebar and in_main), block["text"]


def test_two_column_sections_follow_their_own_column(scan):
    result = scan("two-column.pdf")

    assert block_with(result, "Python")["section"] == "Skills"
    assert block_with(result, "Python")["text"] == "Python\nSQL and dbt\nPower BI\nDocker"
    assert block_with(result, "grace.hopper@example.de")["section"] == "Contact"
    assert block_with(result, "English (C2)")["section"] == "Languages"
    assert block_with(result, "Analytics engineer who builds")["section"] == "Profile"
    assert block_with(result, "Rebuilt the revenue model")["section"] == "Experience"
    assert block_with(result, "BSc Computer Science")["section"] == "Education"


def test_two_column_reading_order_is_column_by_column(scan):
    texts = [b["text"] for b in blocks(scan("two-column.pdf"))]
    order = [next(i for i, t in enumerate(texts) if t.startswith(word))
             for word in ["Grace Hopper", "Contact", "Skills", "Languages", "Profile", "Experience"]]

    assert order == sorted(order)


def test_two_column_detects_contacts_and_links(scan):
    detected = scan("two-column.pdf")["detected"]

    assert detected["emails"] == ["grace.hopper@example.de"]
    assert detected["phones"] == ["+49 30 901820"]
    assert detected["urls"] == ["https://github.com/grace-demo"]
    assert detected["linkedin"] is None


# --------------------------------------------------------------------------
# Canva-style export
# --------------------------------------------------------------------------

def test_canva_letter_spaced_headings_read_as_words(scan):
    headings = [b["text"] for b in blocks(scan("canva-export.pdf")) if b["kind"] == "heading"]

    for name in ["LENA SCHMIDT", "KONTAKT", "KENNTNISSE", "SPRACHEN", "PROFIL", "BERUFSERFAHRUNG", "AUSBILDUNG"]:
        assert name in headings


def test_canva_words_drawn_one_by_one_keep_their_spaces(scan):
    result = scan("canva-export.pdf")

    assert block_with(result, "MS Project")["text"] == "MS Project\nScrum (PSM I)\nSAP S/4HANA\nJira & Confluence"
    assert block_with(result, "Projektmanagerin mit sieben Jahren")["text"].endswith(
        "und sorge dafür, dass alle wissen, was als Nächstes zu tun ist.")


def test_canva_sections_in_sidebar_and_main_column(scan):
    result = scan("canva-export.pdf")

    assert block_with(result, "MS Project")["section"] == "KENNTNISSE"
    assert block_with(result, "Deutsch (Muttersprache)")["section"] == "SPRACHEN"
    assert block_with(result, "Leitung von zwölf")["section"] == "BERUFSERFAHRUNG"
    assert block_with(result, "Leitung von zwölf")["kind"] == "list"
    assert block_with(result, "Universität Bremen")["section"] == "AUSBILDUNG"


def test_canva_contacts_come_from_text_and_links(scan):
    detected = scan("canva-export.pdf")["detected"]

    assert detected["emails"] == ["lena.schmidt@example.de"]
    assert detected["phones"] == ["+49 170 1234567"]
    # The page only says "LinkedIn-Profil"; the address is in the link
    assert detected["linkedin"] == "https://www.linkedin.com/in/lena-schmidt-demo"


# --------------------------------------------------------------------------
# Scanned CV (OCR)
# --------------------------------------------------------------------------

def test_scanned_cv_is_read_with_ocr(scan):
    result = scan("scanned.pdf")

    assert result["method"] == "ocr"
    assert block_with(result, "Berufserfahrung")["kind"] == "heading"
    assert block_with(result, "Schaltanlagen")["section"] == "Berufserfahrung"
    assert block_with(result, "Berufsschule Musterstadt")["section"] == "Ausbildung"
    assert block_with(result, "Englisch (B1)")["section"] == "Sprachen"


def test_scanned_cv_contacts_are_found(scan):
    detected = scan("scanned.pdf")["detected"]

    assert detected["emails"] == ["max.mustermann@example.de"]
    assert detected["phones"] == ["+49 30 1234567"]
