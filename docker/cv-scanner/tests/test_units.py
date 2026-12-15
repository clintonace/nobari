"""Contact detection, the OCR trigger and heading helpers on their own."""

import pytest

from app.detect import detect
from app.layout import Word, group_lines, is_section_name
from app.scanner import needs_ocr


def words(text: str, size: float = 10.0) -> list[Word]:
    out, x = [], 50.0
    for token in text.split():
        width = len(token) * size * 0.5
        out.append(Word(token, x, x + width, 100.0, 100.0 + size, size))
        x += width + size * 0.3
    return out


@pytest.mark.parametrize("text, phone", [
    ("Tel. +49 30 1234567", "+49 30 1234567"),
    ("Mobil: 0170 / 123 45 67", "0170 / 123 45 67"),
    ("Phone (030) 901820-12", "(030) 901820-12"),
    ("Call 07700 900123 any time", "07700 900123"),
])
def test_finds_phone_numbers(text, phone):
    assert detect(text)["phones"] == [phone]


@pytest.mark.parametrize("text", [
    "2019 – 2024", "2016 - 2019", "03/2020 – 12/2023", "01.02.2020 - 31.12.2022",
    "Budget 2,4 Mio. Euro", "PLZ 20095 Hamburg", "Cut costs by 30%",
])
def test_dates_and_numbers_are_not_phone_numbers(text):
    assert detect(text)["phones"] == []


def test_finds_emails_links_and_linkedin():
    found = detect(
        "ada@example.com | www.ada.dev | github.com/ada | LinkedIn: de.linkedin.com/in/ada-l/",
        links=["mailto:Ada.Work@example.org", "https://portfolio.example.net/ada"],
    )

    assert found["emails"] == ["ada@example.com", "Ada.Work@example.org"]
    assert found["linkedin"] == "https://www.linkedin.com/in/ada-l"
    assert found["urls"] == [
        "https://portfolio.example.net/ada", "https://www.ada.dev", "https://github.com/ada",
    ]


def test_ocr_runs_for_pages_with_little_text():
    assert needs_ocr([])
    assert needs_ocr(words("Page 1 of 2"))
    assert not needs_ocr(words("Data engineer with eight years of experience in pipelines and reporting."))


def test_ocr_runs_for_unreadable_symbols():
    assert needs_ocr(words("(cid:12)(cid:45)(cid:77) " * 20))
    assert needs_ocr(words(" " * 20))


@pytest.mark.parametrize("name", [
    "Experience", "WORK EXPERIENCE", "Berufserfahrung", "Über mich:", "Skills & Languages",
    "Sprachkenntnisse", "Persönliche Daten",
])
def test_knows_cv_section_names(name):
    assert is_section_name(name)


@pytest.mark.parametrize("name", ["Senior Data Engineer", "Analytical Engines Ltd", "Python"])
def test_other_lines_are_not_section_names(name):
    assert not is_section_name(name)


def test_letter_spaced_words_are_joined():
    letters = []
    x = 50.0
    for i, char in enumerate("LENA SCHMIDT"):
        if char == " ":
            x += 8
            continue
        letters.append(Word(char, x, x + 7, 100, 112, 12))
        x += 7 + 2.5

    assert [line.text for line in group_lines(letters)] == ["LENA SCHMIDT"]


def test_a_wide_gap_splits_a_row_into_two_lines():
    row = words("Senior Engineer") + [Word("2019", 480, 500, 100, 110, 10)]

    assert [line.text for line in group_lines(row)] == ["Senior Engineer", "2019"]
