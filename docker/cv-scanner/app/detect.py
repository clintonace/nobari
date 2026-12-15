"""Find email addresses, phone numbers, web links and the LinkedIn profile."""

from __future__ import annotations

import re

EMAIL = re.compile(r"[A-Za-z0-9._%+-]+@[A-Za-z0-9-]+(?:\.[A-Za-z0-9-]+)*\.[A-Za-z]{2,}")

LINKEDIN = re.compile(
    r"(?:https?://)?(?:[a-z]{2,3}\.)?linkedin\.com/(in|pub)/([A-Za-z0-9_%.-]+)", re.I
)

# Full links, www. links, and bare domains with a path ("github.com/ada").
# A bare domain without a path is too easily a word like "ASP.NET".
URL = re.compile(
    r"(?:https?://|www\.)[^\s<>()\"'|,;]+"
    r"|\b(?:[a-z0-9-]+\.)+[a-z]{2,24}/[^\s<>()\"'|,;]+",
    re.I,
)

# Starts with +, 00, 0 or "(" as phone numbers do; stays on one line.
PHONE = re.compile(r"(?<![\w+])(?:\+|\()?\d[\d()./ \t -]{5,}\d")

# Month/year and full dates, which look like numbers too: 03/2020, 01.02.2020.
DATE_LIKE = re.compile(
    r"(?<!\d)(?:0?[1-9]|1[0-2])\s*[./]\s*(?:19|20)\d{2}(?!\d)"
    r"|(?<!\d)\d{1,2}\.\d{1,2}\.(?:19|20)?\d{2}(?!\d)"
)
YEAR_RANGE = re.compile(r"^(?:19|20)\d{2}\s*[-–]\s*(?:19|20)\d{2}$")

TRAILING = ".,;:)]}>'\""


def _unique(values: list[str], key=lambda v: v.lower()) -> list[str]:
    seen, out = set(), []
    for value in values:
        k = key(value)
        if value and k not in seen:
            seen.add(k)
            out.append(value)
    return out


def linkedin_url(text: str) -> str | None:
    match = LINKEDIN.search(text)
    if not match:
        return None
    slug = match.group(2).rstrip(TRAILING).rstrip("/")
    return f"https://www.linkedin.com/{match.group(1).lower()}/{slug}" if slug else None


def _phone(candidate: str) -> str | None:
    candidate = re.sub(r"[ \t ]+", " ", candidate.strip()).rstrip("-./ ")
    digits = re.sub(r"\D", "", candidate)
    if not 8 <= len(digits) <= 15:
        return None
    if not (candidate.startswith(("+", "(", "0"))):
        return None
    if DATE_LIKE.search(candidate) or YEAR_RANGE.match(candidate):
        return None
    if candidate.count("(") != candidate.count(")"):
        candidate = candidate.replace("(", "").replace(")", "").strip()
    return candidate


def _url(raw: str) -> str:
    url = raw.rstrip(TRAILING)
    if url.lower().startswith("www."):
        return "https://" + url
    if not re.match(r"https?://", url, re.I):
        return "https://" + url
    return url


def detect(text: str, links: list[str] | None = None) -> dict:
    """Contacts found in the CV text and in its clickable links."""
    links = links or []
    emails = [m.rstrip(".") for m in EMAIL.findall(text)]
    phones: list[str] = []
    urls: list[str] = []
    linkedin = None

    for link in links:
        lower = link.lower()
        if lower.startswith("mailto:"):
            address = link[7:].split("?")[0]
            if EMAIL.fullmatch(address):
                emails.append(address)
        elif lower.startswith("tel:"):
            phone = _phone(link[4:])
            if phone:
                phones.append(phone)
        elif "linkedin.com/" in lower:
            linkedin = linkedin or linkedin_url(link)
        elif lower.startswith(("http://", "https://")):
            urls.append(link)

    linkedin = linkedin_url(text) or linkedin

    without_emails = EMAIL.sub(" ", text)
    for match in URL.findall(without_emails):
        if "linkedin.com/" not in match.lower():
            urls.append(_url(match))

    for line in text.splitlines():
        for match in PHONE.findall(EMAIL.sub(" ", line)):
            phone = _phone(match)
            if phone:
                phones.append(phone)

    return {
        "emails": _unique(emails),
        "phones": _unique(phones, key=lambda v: re.sub(r"\D", "", v)),
        "urls": _unique(urls, key=lambda v: v.lower().rstrip("/")),
        "linkedin": linkedin,
    }
