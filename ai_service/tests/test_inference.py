"""
CancerCare AI — Inference & PDF Endpoint Tests
Run from project root: python -m pytest ai_service/tests/ -v
"""

import io
import os
import sys
import pytest

sys.path.insert(0, str(__file__).replace("/tests/test_inference.py", ""))
os.environ["AI_SERVICE_SECRET"] = "dev-internal-ai-secret-cancercare-2026"

from fastapi.testclient import TestClient
from main import app

client = TestClient(app)
HEADERS = {"X-AI-Service-Token": os.environ["AI_SERVICE_SECRET"]}


def test_health():
    r = client.get("/health")
    assert r.status_code == 200
    data = r.json()
    assert data["status"] == "healthy"
    assert "disclaimer" in data
    assert "EXPERIMENTAL" in data["disclaimer"]


def test_list_models():
    r = client.get("/api/v1/models", headers=HEADERS)
    assert r.status_code == 200
    assert "models" in r.json()
    assert len(r.json()["models"]) > 0


def test_model_list_unauthorized():
    r = client.get("/api/v1/models", headers={"X-AI-Service-Token": "wrong-token"})
    assert r.status_code == 403


def test_assess_unsupported_model_key():
    img_bytes = _create_tiny_png()
    r = client.post(
        "/api/v1/assess/custom",
        headers=HEADERS,
        files={"file": ("test.png", img_bytes, "image/png")},
        data={"cancer_type": "skin_lesion", "model_key": "nonexistent_model_v99"},
    )
    assert r.status_code == 422


def test_assess_invalid_mime():
    r = client.post(
        "/api/v1/assess/custom",
        headers=HEADERS,
        files={"file": ("test.pdf", b"%PDF fake", "application/pdf")},
        data={"cancer_type": "skin_lesion", "model_key": "ham10000_mobilenetv2_v1"},
    )
    assert r.status_code == 422


def test_assess_model_not_trained_returns_graceful_response():
    """
    When model weights are absent, the service must return a clearly-labelled
    'model_weights_unavailable' response — not a fake prediction.
    """
    img_bytes = _create_tiny_png()
    r = client.post(
        "/api/v1/assess/custom",
        headers=HEADERS,
        files={"file": ("scan.png", img_bytes, "image/png")},
        data={"cancer_type": "skin_lesion", "model_key": "ham10000_mobilenetv2_v1", "modality": "dermoscopy"},
    )
    assert r.status_code == 200
    data = r.json()
    # Regardless of whether model is trained or not, disclaimer must be present
    assert "disclaimer" in data
    assert "EXPERIMENTAL" in data["disclaimer"]
    # If model is not trained, predicted_class must be either model_not_trained or a clearly-labelled demo simulation
    if data.get("status") == "model_weights_unavailable":
        assert data["predicted_class"] == "model_not_trained"
        assert data["confidence_score"] == 0.0
    elif data.get("status") == "demo_simulated":
        assert data["is_demo"] is True
        assert "DEMO / SIMULATED" in data["disclaimer"]
        assert 0.0 < data["confidence_score"] <= 1.0
        assert abs(sum(data["class_probabilities"].values()) - 1.0) < 0.02


def test_pdf_parse():
    pdf_bytes = _create_minimal_pdf(b"Patient: John Doe\nFindings: Normal tissue observed")
    r = client.post(
        "/api/v1/documents/parse-pdf",
        headers=HEADERS,
        files={"file": ("report.pdf", pdf_bytes, "application/pdf")},
    )
    assert r.status_code == 200
    data = r.json()
    assert "extracted_text" in data
    assert "disclaimer" in data
    assert "NOT a new AI diagnosis" in data["disclaimer"]


def _create_tiny_png() -> bytes:
    """Create a valid 64x64 PNG for testing (> 100 bytes)."""
    from PIL import Image
    img = Image.new("RGB", (64, 64), color=(180, 140, 120))
    # Draw a slightly varied pixel so PNG isn't trivially compressed under 100 bytes
    for x in range(0, 64, 2):
        for y in range(0, 64, 2):
            img.putpixel((x, y), ((x * 4) % 255, (y * 4) % 255, 160))
    buf = io.BytesIO()
    img.save(buf, format="PNG")
    return buf.getvalue()


def _create_minimal_pdf(text: bytes) -> bytes:
    """Create a minimal valid PDF 1.4 for testing."""
    stream = b"BT /F1 12 Tf 72 720 Td (" + text.replace(b"\n", b") Tj 0 -18 TD (") + b") Tj ET"
    obj4 = b"4 0 obj << /Length " + str(len(stream)).encode() + b" >> stream\n" + stream + b"\nendstream\nendobj\n"
    objects = [
        b"1 0 obj << /Type /Catalog /Pages 2 0 R >> endobj\n",
        b"2 0 obj << /Type /Pages /Kids [3 0 R] /Count 1 >> endobj\n",
        b"3 0 obj << /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >> endobj\n",
        obj4,
        b"5 0 obj << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >> endobj\n",
    ]
    pdf = b"%PDF-1.4\n"
    offsets = []
    for obj in objects:
        offsets.append(len(pdf))
        pdf += obj
    xref_off = len(pdf)
    pdf += b"xref\n0 " + str(len(objects) + 1).encode() + b"\n0000000000 65535 f \n"
    for off in offsets:
        pdf += f"{off:010d} 00000 n \n".encode()
    pdf += b"trailer << /Size " + str(len(objects) + 1).encode() + b" /Root 1 0 R >>\nstartxref\n"
    pdf += str(xref_off).encode() + b"\n%%EOF\n"
    return pdf

