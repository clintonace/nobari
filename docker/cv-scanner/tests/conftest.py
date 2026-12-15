"""Shared fixtures for the CV scanner tests (run with `pytest -q` in /srv)."""

import sys
from pathlib import Path

import pytest

ROOT = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(ROOT))

SAMPLES = Path(__file__).resolve().parent / "samples"


def pytest_configure(config):
    # Starlette asks for httpx2; the image installs httpx, which still works.
    config.addinivalue_line("filterwarnings", "ignore:Using `httpx` with `starlette.testclient`")


@pytest.fixture(scope="session")
def client():
    from fastapi.testclient import TestClient

    from app.main import app

    return TestClient(app)


def sample(name: str) -> bytes:
    path = SAMPLES / name
    if not path.exists():
        pytest.fail(f"Missing sample {name}: see tests/samples/README.md")
    return path.read_bytes()


@pytest.fixture(scope="session")
def scan(client):
    """Scan a sample once per test run and reuse the JSON."""
    cache: dict[str, dict] = {}

    def run(name: str) -> dict:
        if name not in cache:
            response = client.post("/scan", files={"file": (name, sample(name), "application/pdf")})
            assert response.status_code == 200, response.text
            cache[name] = response.json()
        return cache[name]

    return run


def blocks(result: dict) -> list[dict]:
    return [block for page in result["pages"] for block in page["blocks"]]


def block_with(result: dict, text: str) -> dict:
    found = [b for b in blocks(result) if text in b["text"]]
    assert found, f"no block contains {text!r}"
    return found[0]
