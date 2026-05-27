"""
Example Flask endpoint for activity-case model inference.

Copy the route into your Python API (app.py) and adjust model paths if needed.
"""

from pathlib import Path
import json

import joblib
import numpy as np
from flask import Flask, jsonify, request

app = Flask(__name__)


BASE_DIR = Path(__file__).resolve().parent
MODEL_PATH = BASE_DIR / "data" / "activity_case_model_v1.joblib"
LIBRARY_PATH = BASE_DIR / "data" / "activity_library.json"

activity_case_model = joblib.load(MODEL_PATH)
library = json.loads(LIBRARY_PATH.read_text(encoding="utf-8"))
library_by_id = {a.get("id", ""): a for a in library.get("activities", [])}


@app.route("/predict_activity_case", methods=["POST"])
def predict_activity_case():
    payload = request.get_json(silent=True) or {}
    text = str(payload.get("text", "")).strip()
    criterion = str(payload.get("criterion", "")).strip()
    category = str(payload.get("category", "")).strip()
    domain_id = str(payload.get("domain_id", "")).strip()
    strategy_id = str(payload.get("strategy_id", "")).strip()

    full_text = " ".join(x for x in [text, criterion, category, domain_id, strategy_id] if x)
    if not full_text:
        return jsonify({"status": "error", "message": "empty input"}), 400

    pred = activity_case_model.predict([full_text])[0]
    proba = activity_case_model.predict_proba([full_text])[0]
    classes = activity_case_model.named_steps["clf"].classes_
    top_idx = int(np.argmax(proba))
    conf = float(proba[top_idx])

    activity_id = str(pred)
    row = library_by_id.get(activity_id, {})
    inferred_strategy = str(row.get("strategy_id", ""))
    inferred_domain = str(row.get("domain_id", ""))

    return jsonify(
        {
            "status": "success",
            "activity_id": activity_id,
            "strategy_id": inferred_strategy,
            "domain_id": inferred_domain,
            "confidence": round(conf, 4),
        }
    )


if __name__ == "__main__":
    app.run(host="127.0.0.1", port=5000, debug=True)

