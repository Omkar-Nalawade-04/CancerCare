"""
CancerCare AI — Training Script Template (HAM10000 Skin Lesion Classifier)
Run this ONCE before serving the AI endpoint.

Prerequisites:
  1. Download HAM10000 dataset from: https://dataverse.harvard.edu/dataset.xhtml?persistentId=doi:10.7910/DVN/DBW86T
  2. Extract to:  ai_service/datasets/raw/ham10000/
  3. Run:  python ai_service/training/train_ham10000.py

License: CC BY-NC 4.0 — Academic research use only.
Citation: Tschandl et al., Scientific Data 2018.
"""

import os
import json
import numpy as np
from pathlib import Path

try:
    import tensorflow as tf
    from tensorflow.keras.applications import MobileNetV2
    from tensorflow.keras.layers import GlobalAveragePooling2D, Dense, Dropout
    from tensorflow.keras.models import Model
    from tensorflow.keras.optimizers import Adam
    from tensorflow.keras.preprocessing.image import ImageDataGenerator
    from sklearn.metrics import classification_report, confusion_matrix
    TF_AVAILABLE = True
except ImportError:
    TF_AVAILABLE = False

DATASET_DIR  = Path(__file__).parent.parent / "datasets" / "raw" / "ham10000"
OUTPUT_DIR   = Path(__file__).parent.parent / "saved_models" / "ham10000_mobilenetv2_v1"
CLASS_LABELS = ["akiec", "bcc", "bkl", "df", "mel", "nv", "vasc"]
IMG_SIZE     = (224, 224)
BATCH_SIZE   = 32
EPOCHS_TUNE  = 5
EPOCHS_FINE  = 10


def run():
    if not TF_AVAILABLE:
        print("[ERROR] TensorFlow is not installed. Run: pip install tensorflow")
        return

    if not DATASET_DIR.exists():
        print(f"[ERROR] Dataset not found at {DATASET_DIR}")
        print("Please download HAM10000 from Harvard Dataverse and extract here.")
        return

    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    # ── Data Generators ────────────────────────────────────────────────────────
    train_gen = ImageDataGenerator(
        preprocessing_function=tf.keras.applications.mobilenet_v2.preprocess_input,
        rotation_range=20,
        width_shift_range=0.1,
        height_shift_range=0.1,
        horizontal_flip=True,
        vertical_flip=True,
        zoom_range=0.15,
        validation_split=0.15,
    )

    train_ds = train_gen.flow_from_directory(
        str(DATASET_DIR / "train"),
        target_size=IMG_SIZE,
        batch_size=BATCH_SIZE,
        class_mode="categorical",
        subset="training",
        classes=CLASS_LABELS,
        seed=42,
    )

    val_ds = train_gen.flow_from_directory(
        str(DATASET_DIR / "train"),
        target_size=IMG_SIZE,
        batch_size=BATCH_SIZE,
        class_mode="categorical",
        subset="validation",
        classes=CLASS_LABELS,
        seed=42,
    )

    # ── Model Architecture (Transfer Learning) ─────────────────────────────────
    base = MobileNetV2(input_shape=(224, 224, 3), include_top=False, weights="imagenet")
    base.trainable = False

    x = GlobalAveragePooling2D()(base.output)
    x = Dropout(0.3)(x)
    outputs = Dense(len(CLASS_LABELS), activation="softmax")(x)
    model = Model(base.input, outputs)

    model.compile(optimizer=Adam(1e-3), loss="categorical_crossentropy", metrics=["accuracy"])

    print(f"[HAM10000] Phase 1: Training top layers ({EPOCHS_TUNE} epochs)...")
    model.fit(train_ds, validation_data=val_ds, epochs=EPOCHS_TUNE)

    # Fine-tune last 30 base layers
    base.trainable = True
    for layer in base.layers[:-30]:
        layer.trainable = False
    model.compile(optimizer=Adam(1e-5), loss="categorical_crossentropy", metrics=["accuracy"])

    print(f"[HAM10000] Phase 2: Fine-tuning ({EPOCHS_FINE} epochs)...")
    model.fit(train_ds, validation_data=val_ds, epochs=EPOCHS_FINE)

    # ── Evaluation ─────────────────────────────────────────────────────────────
    test_gen = ImageDataGenerator(
        preprocessing_function=tf.keras.applications.mobilenet_v2.preprocess_input
    )
    test_ds = test_gen.flow_from_directory(
        str(DATASET_DIR / "test"),
        target_size=IMG_SIZE,
        batch_size=BATCH_SIZE,
        class_mode="categorical",
        classes=CLASS_LABELS,
        shuffle=False,
    )

    if test_ds.samples > 0:
        preds = model.predict(test_ds)
        y_pred = np.argmax(preds, axis=1)
        y_true = test_ds.classes[:len(y_pred)]

        report = classification_report(y_true, y_pred, target_names=CLASS_LABELS, output_dict=True)
        metrics = {
            "classification_report": report,
            "confusion_matrix": confusion_matrix(y_true, y_pred).tolist(),
            "class_labels": CLASS_LABELS,
        }
        with open(OUTPUT_DIR / "metrics.json", "w") as f:
            json.dump(metrics, f, indent=2)
        print(f"[HAM10000] Accuracy: {report.get('accuracy', 'N/A'):.4f}")
        print(f"[HAM10000] Metrics saved to {OUTPUT_DIR / 'metrics.json'}")

    # ── Save Model ─────────────────────────────────────────────────────────────
    model_path = OUTPUT_DIR / "model.keras"
    model.save(str(model_path))
    print(f"[HAM10000] Model saved → {model_path}")

    with open(OUTPUT_DIR / "label_map.json", "w") as f:
        json.dump(CLASS_LABELS, f)
    print("[HAM10000] Training complete.")


if __name__ == "__main__":
    run()

