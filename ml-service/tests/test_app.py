from __future__ import annotations

import json
from pathlib import Path

import pytest

from app import app, load_model_bundle


SAMPLES = Path(__file__).resolve().parents[2] / "dataset" / "samples" / "sample_transactions.json"


@pytest.fixture(scope="module")
def client():
    app.config["TESTING"] = True
    with app.test_client() as client:
        yield client


def build_sample_payload() -> dict:
    rows = json.loads(SAMPLES.read_text(encoding="utf-8"))["rows"]
    return dict(rows[0]["features"])


def test_health(client):
    response = client.get("/health")
    assert response.status_code == 200
    body = response.get_json()
    assert body["status"] == "ok"
    assert body["model_loaded"] is True


def test_predict_success(client):
    payload = build_sample_payload()
    response = client.post("/predict", json=payload)
    assert response.status_code == 200
    body = response.get_json()
    assert "prediction" in body
    assert body["label"] in {"fraud", "non_fraud"}


def test_invalid_json(client):
    response = client.post("/predict", data="not-json", content_type="application/json")
    assert response.status_code == 400
    assert "JSON object" in response.get_json()["error"]


def test_missing_feature(client):
    payload = build_sample_payload()
    payload.pop("Amount")
    response = client.post("/predict", json=payload)
    assert response.status_code == 400
    assert "Missing required feature" in response.get_json()["error"]


def test_model_loading_failure():
    with pytest.raises(FileNotFoundError):
        load_model_bundle(Path("path-does-not-exist.joblib"))


def test_model_info(client):
    response = client.get("/model/info")
    assert response.status_code == 200
    body = response.get_json()
    assert body["target"] == "Class"
    assert len(body["feature_names"]) == 30


def test_non_numeric_feature(client):
    payload = build_sample_payload()
    payload["Amount"] = "abc"
    response = client.post("/predict", json=payload)
    assert response.status_code == 400
    assert "numeric" in response.get_json()["error"]


def test_fraud_fixture_predicted_fraud(client):
    rows = json.loads(SAMPLES.read_text(encoding="utf-8"))["rows"]
    fraud_row = next(r for r in rows if r["model_prediction_at_creation"] == 1)
    response = client.post("/predict", json=fraud_row["features"])
    assert response.status_code == 200
    assert response.get_json()["label"] == "fraud"
