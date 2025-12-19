import os
import sys
import json
import argparse
import pickle
import shutil
import shutil
import datetime

import cv2
import numpy as np
import mediapipe as mp
import mysql.connector
from sklearn.neighbors import KNeighborsClassifier
from sklearn.preprocessing import LabelEncoder


# =========================
# CONFIG
# =========================
DB_CONFIG = {
    "host": "localhost",
    "user": "root",
    "password": "",
    "database": "manis_medical_center",
}

BASE_DIR = os.path.join(os.path.dirname(__file__), "palm_database")
MODEL_PATH = os.path.join(os.path.dirname(__file__), "palm_model.pkl")

PALM_UPLOAD_DIR = r"C:\xampp\htdocs\palm_vein\uploads\palms"
os.makedirs(PALM_UPLOAD_DIR, exist_ok=True)
os.makedirs(BASE_DIR, exist_ok=True)

THRESHOLD = 0.60


# =========================
# IMPORTANT: stdout must be JSON ONLY
# Put logs/warnings into stderr log file
# =========================
LOG_DIR = os.path.join(os.path.dirname(__file__), "logs")
os.makedirs(LOG_DIR, exist_ok=True)
stderr_log = os.path.join(LOG_DIR, "palm_service_stderr.log")
sys.stderr = open(stderr_log, "a", encoding="utf-8")

print(f"\n==== {datetime.datetime.now()} START palm_service ====", file=sys.stderr)


# =========================
# MediaPipe init
# =========================
if not hasattr(mp, "solutions"):
    # Hard fail with JSON so PHP can show useful error
    print(json.dumps({
        "status": "error",
        "message": "mediapipe has no attribute 'solutions'. Reinstall mediapipe (use 0.10.11)."
    }), flush=True)
    sys.exit(1)

mp_hands = mp.solutions.hands
hands = mp_hands.Hands(
    static_image_mode=True,
    max_num_hands=1,
    min_detection_confidence=0.6,
    min_tracking_confidence=0.6
)


# =========================
# DB helpers
# =========================
def db_connect():
    return mysql.connector.connect(**DB_CONFIG)

def db_batch_id_exists(batch_id: str) -> bool:
    conn = db_connect()
    cur = conn.cursor()
    cur.execute("SELECT 1 FROM users WHERE batch_id = %s LIMIT 1", (batch_id,))
    row = cur.fetchone()
    cur.close()
    conn.close()
    return bool(row)

def db_set_palm_pic_by_batch_id(batch_id: str, palm_filename: str) -> int:
    conn = db_connect()
    cur = conn.cursor()
    cur.execute(
        "UPDATE users SET palm_pic = %s WHERE batch_id = %s LIMIT 1",
        (palm_filename, batch_id)
    )
    conn.commit()
    n = cur.rowcount
    cur.close()
    conn.close()
    return n


# =========================
# Feature extraction
# =========================
def normalize_landmarks(hand_landmarks):
    landmarks = np.array([[lm.x, lm.y, lm.z] for lm in hand_landmarks.landmark], dtype=np.float32)
    wrist = landmarks[0]
    landmarks = landmarks - wrist

    middle_mcp = landmarks[9]
    angle = -np.arctan2(middle_mcp[1], middle_mcp[0])

    rot = np.array([
        [np.cos(angle), -np.sin(angle), 0],
        [np.sin(angle),  np.cos(angle), 0],
        [0, 0, 1]
    ], dtype=np.float32)

    rotated = np.dot(landmarks, rot)

    mx = np.max(np.abs(rotated))
    if mx > 0:
        rotated = rotated / mx

    return rotated.flatten()

def iter_images(folder: str):
    if not os.path.isdir(folder):
        return
    for name in sorted(os.listdir(folder)):
        low = name.lower()
        if low.endswith(".jpg") or low.endswith(".jpeg") or low.endswith(".png"):
            yield os.path.join(folder, name)

def extract_features_from_folder(folder: str, max_keep: int = 120):
    feats = []
    first_good = None

    for img_path in iter_images(folder):
        img = cv2.imread(img_path)
        if img is None:
            continue

        try:
            img = cv2.resize(img, (640, 480))
        except Exception:
            pass

        rgb = cv2.cvtColor(img, cv2.COLOR_BGR2RGB)
        results = hands.process(rgb)

        if results.multi_hand_landmarks:
            hlm = results.multi_hand_landmarks[0]
            feat = normalize_landmarks(hlm)
            feats.append(feat)
            if first_good is None:
                first_good = img_path

        if len(feats) >= max_keep:
            break

    return feats, first_good


# =========================
# Train model
# =========================
def train_model():
    X, y = [], []

    if not os.path.isdir(BASE_DIR):
        return {"status": "error", "message": "palm_database folder missing"}

    for batch_id in os.listdir(BASE_DIR):
        lm_dir = os.path.join(BASE_DIR, batch_id, "landmarks")
        if not os.path.isdir(lm_dir):
            continue

        for f in os.listdir(lm_dir):
            if f.lower().endswith(".npy"):
                X.append(np.load(os.path.join(lm_dir, f)))
                y.append(batch_id)

    if not X:
        return {"status": "error", "message": "No training data found in palm_database"}

    le = LabelEncoder()
    y_enc = le.fit_transform(y)

    model = KNeighborsClassifier(n_neighbors=3)
    model.fit(X, y_enc)

    with open(MODEL_PATH, "wb") as fp:
        pickle.dump({"model": model, "le": le}, fp)

    return {"status": "success", "message": "Model trained", "users": len(set(y))}


# =========================
# Register from folder
# =========================
def register_from_folder(batch_id: str, folder: str, max_keep: int = 100, do_train: bool = True):
    if not db_batch_id_exists(batch_id):
        return {"status": "error", "message": f"batch_id not found in users table: {batch_id}"}

    feats, first_good = extract_features_from_folder(folder, max_keep=max_keep)

    if len(feats) < 15:
        return {
            "status": "fail",
            "message": "Not enough valid palm frames. Try again with better lighting/position.",
            "frames_used": len(feats),
            "batch_id": batch_id
        }

    # Save landmarks
    user_dir = os.path.join(BASE_DIR, batch_id)
    lm_dir = os.path.join(user_dir, "landmarks")
    os.makedirs(lm_dir, exist_ok=True)

    existing = [f for f in os.listdir(lm_dir) if f.lower().endswith(".npy")]
    start_idx = len(existing)

    for i, feat in enumerate(feats):
        np.save(os.path.join(lm_dir, f"{start_idx + i}.npy"), feat)

    # ✅ Save main palm image (GRAYSCALE for palm_pic only)
    palm_filename = f"{batch_id}.jpg"
    dst_main = os.path.join(PALM_UPLOAD_DIR, palm_filename)

    if first_good is not None:
        try:
            img = cv2.imread(first_good)  # original (BGR)
            if img is None:
                raise Exception("cv2.imread returned None")

            # optional: keep consistent size
            try:
                img = cv2.resize(img, (640, 480))
            except Exception:
                pass

            palm_img = cv2.cvtColor(img, cv2.COLOR_BGR2GRAY)  # ✅ grayscale
            cv2.imwrite(dst_main, palm_img)

        except Exception as e:
            print(f"[WARN] failed to save grayscale palm image: {e}", file=sys.stderr)

    updated = db_set_palm_pic_by_batch_id(batch_id, palm_filename)
    if updated == 0:
        return {
            "status": "error",
            "message": "DB update failed (no row updated)",
            "frames_used": len(feats),
            "batch_id": batch_id
        }

    result = {
        "status": "success",
        "batch_id": batch_id,
        "frames_used": len(feats),
        "palm_pic": palm_filename
    }

    if do_train:
        result["train"] = train_model()

    return result


# =========================
# Scan from folder
# =========================
def scan_from_folder(folder: str):
    if not os.path.exists(MODEL_PATH):
        return {"status": "error", "message": "Model not found. Train first."}

    with open(MODEL_PATH, "rb") as fp:
        data = pickle.load(fp)
        model = data["model"]
        le = data["le"]

    feats, _ = extract_features_from_folder(folder, max_keep=80)
    if len(feats) < 5:
        return {"status": "fail", "message": "Palm not detected. Try again."}

    best_conf = -1.0
    best_id = None

    for feat in feats:
        proba = model.predict_proba([feat])[0]
        conf = float(np.max(proba))
        pred = le.inverse_transform([int(np.argmax(proba))])[0]

        if conf > best_conf:
            best_conf = conf
            best_id = pred

    if best_id is None:
        return {"status": "fail", "message": "No prediction"}

    if best_conf >= THRESHOLD:
        return {"status": "success", "batch_id": best_id, "confidence": round(best_conf, 3)}

    return {"status": "fail", "message": "Authentication failed", "confidence": round(best_conf, 3)}


# =========================
# MAIN (stdout JSON only)
# =========================
def main():
    parser = argparse.ArgumentParser()
    parser.add_argument("--register-from-folder", action="store_true")
    parser.add_argument("--scan-from-folder", action="store_true")
    parser.add_argument("--train", action="store_true")

    parser.add_argument("--batch_id", type=str, default="")
    parser.add_argument("--folder", type=str, default="")
    parser.add_argument("--max_keep", type=int, default=100)
    args = parser.parse_args()

    try:
        if args.register_from_folder:
            if not args.batch_id or not args.folder:
                print(json.dumps({"status": "error", "message": "Missing --batch_id or --folder"}), flush=True)
                return

            out = register_from_folder(
                args.batch_id,
                args.folder,
                max_keep=args.max_keep,
                do_train=args.train
            )
            print(json.dumps(out), flush=True)
            return

        if args.scan_from_folder:
            if not args.folder:
                print(json.dumps({"status": "error", "message": "Missing --folder"}), flush=True)
                return
            out = scan_from_folder(args.folder)
            print(json.dumps(out), flush=True)
            return

        if args.train:
            print(json.dumps(train_model()), flush=True)
            return

        print(json.dumps({"status": "error", "message": "No action provided"}), flush=True)

    except Exception as e:
        print(json.dumps({"status": "error", "message": str(e)}), flush=True)


if __name__ == "__main__":
    main()
