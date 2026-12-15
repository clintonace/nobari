# CV scanner test samples

The tests in `docker/cv-scanner/tests` read these files by name. All people,
companies, emails and phone numbers in them are made up.

| File | What it is | What the tests expect |
|---|---|---|
| `one-column.pdf` | A plain one-column CV (Ada Lovelace), as Word or Google Docs export it: bold headings, bold job titles, right-aligned dates, bullet points | Text method; sections Profile, Experience, Education, Skills, Languages; paragraphs unwrapped; email, phone and LinkedIn found |
| `two-column.pdf` | A sidebar CV (Grace Hopper): contact, skills and languages on the left, profile, experience and education on the right, with lines of both columns on the same baselines | No block mixes the two columns; each block gets the heading of its own column; GitHub link found |
| `canva-export.pdf` | A design-tool CV in German (Lena Schmidt): dark sidebar, subset font names (`BCDEEE+Montserrat-Bold`), letter-spaced ALL CAPS headings, every word drawn on its own, email and LinkedIn as clickable links | Headings read as words (`BERUFSERFAHRUNG`, `PROFIL`); words keep their spaces; LinkedIn taken from the link |
| `scanned.pdf` | A scanned CV in German (Max Mustermann): one 300 dpi image, no text layer | OCR method; sections Berufserfahrung, Ausbildung, Sprachen; email and phone found |
| `password-protected.pdf` | A CV that opens only with the password `nobari` (128-bit RC4) | Refused with 422 `password_protected` |
| `word-cv.docx` | A Word CV | Refused with 422 `not_pdf`, also when renamed to `.pdf` |

## Rebuilding the samples

The samples are made by `make_samples.py`, which needs the scanner image
(pdfminer's font metrics and Pillow). From the project root:

```
docker compose run --rm --no-deps -v ./docker/cv-scanner/tests/samples:/out cv-scanner python tests/samples/make_samples.py /out
docker compose up -d --build cv-scanner
```

The tests are baked into the image, so rebuild it after changing a sample.

To try the scanner on a real CV instead, without changing the tests:

```
docker compose cp my-cv.pdf app:/tmp/my-cv.pdf
docker compose exec app curl -s -F "file=@/tmp/my-cv.pdf" http://cv-scanner:8000/scan | head -c 800
```
