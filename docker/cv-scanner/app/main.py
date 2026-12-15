"""NOBARI CV scanner: reads a PDF CV into page images and copyable text blocks.

    GET  /health   {"status": "ok", "ocr_languages": [...]}
    POST /scan     multipart field "file": a PDF of at most 5 MB

Errors are JSON with HTTP 422: {"error": code, "message": text}, where code
is one of no_file, too_large, not_pdf, password_protected, unreadable.
Only the app and queue containers can reach this service (no ports).
"""

from __future__ import annotations

import pytesseract
from fastapi import FastAPI, File, UploadFile
from fastapi.exceptions import RequestValidationError
from fastapi.responses import JSONResponse

from .scanner import ScanError, scan_pdf

MAX_BYTES = 5 * 1024 * 1024
PDF_SIGNATURE = b"%PDF"

app = FastAPI(title="NOBARI CV scanner", docs_url=None, redoc_url=None, openapi_url=None)


def error(code: str, message: str) -> JSONResponse:
    return JSONResponse(status_code=422, content={"error": code, "message": message})


@app.exception_handler(RequestValidationError)
async def invalid_request(request, exc) -> JSONResponse:
    return error("no_file", 'Send the CV as a multipart field named "file".')


@app.get("/health")
def health() -> JSONResponse:
    try:
        languages = sorted(pytesseract.get_languages(config=""))
    except Exception:
        languages = []
    ready = {"eng", "deu"} <= set(languages)
    return JSONResponse(
        status_code=200 if ready else 503,
        content={"status": "ok" if ready else "ocr_unavailable", "ocr_languages": languages},
    )


@app.post("/scan")
def scan(file: UploadFile = File(...)) -> JSONResponse:
    data = file.file.read(MAX_BYTES + 1)
    if len(data) > MAX_BYTES:
        return error("too_large", "The CV is larger than 5 MB.")
    if not data.startswith(PDF_SIGNATURE):
        return error("not_pdf", "The file is not a PDF.")
    try:
        return JSONResponse(scan_pdf(data))
    except ScanError as failure:
        return error(failure.code, failure.message)
