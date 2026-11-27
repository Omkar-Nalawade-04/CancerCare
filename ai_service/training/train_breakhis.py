"""
BreakHis Breast Cancer Histopathology - EfficientNetB0 Training Script
Dataset: BreakHis (Breast Cancer Histopathological Database)
Source: https://www.kaggle.com/ambarish/breakhis
Classes: 2 (benign, malignant) — binary classification
Architecture: EfficientNetB0 + Transfer Learning
Expected Accuracy: ~90-95% binary, ~80-88% 8-subtype
"""

import os
import sys
import json
import numpy as np
import pandas as pd
from pathlib import Path

# ── TensorFlow / Keras ──────────────────────────────────────────────────────
try:
    import tensorflow as tf
    from tensorflow.keras import layers, Model, callbacks
    from tensorflow.keras.applications import EfficientNetB0
    from tensorflow.keras.preprocessing.image import ImageDataGenerator
except ImportError:
    print("ERROR: TensorFlow not installed. Run: pip install tensorflow")
    sys.exit(1)

# ── scikit-learn ─────────────────────────────────────────────────────────────
from sklearn.metrics import classification_report, confusion_matrix, roc_auc_score
from sklearn.model_selection import train_test_split

# ── Paths ────────────────────────────────────────────────────────────────────
BASE_DIR    = Path(__file__).resolve().parent.parent
DATASET_DIR = BASE_DIR / "datasets" / "raw" / "BreakHis"
SAVE_DIR    = BASE_DIR / "saved_models" / "breakhis"
SAVE_DIR.mkdir(parents=True, exist_ok=True)

# ── Hyperparameters ───────────────────────────────────────────────────────────
IMG_SIZE    = (224, 224)
BATCH_SIZE  = 32
EPOCHS_HEAD = 10      # train only new head
EPOCHS_FINE = 20      # fine-tune last 50 layers
LEARNING_RATE_HEAD = 1e-3
LEARNING_RATE_FINE = 1e-5
BINARY_MODE = True    # True → 2-class (benign/malignant); False → 8-subtype

BINARY_CLASSES = ["benign", "malignant"]

# BreakHis folder structure can vary — try common patterns
# Pattern A: BreaKHis_v1/histology_slides/breast/<class>/<magnification>/<images>
# Pattern B: flat folders per class: benign/ malignant/
# Pattern C: by magnification: 40X/ 100X/ 200X/ 400X/


def find_dataset_root(base: Path) -> Path:
    """Locate the actual image root by scanning for benign/malignant subdirectories."""
    for candidate in [base, *base.rglob("*")]:
        if candidate.is_dir():
            children = {c.name.lower() for c in candidate.iterdir() if c.is_dir()}
            if "benign" in children and "malignant" in children:
                return candidate
    raise FileNotFoundError(
        f"Cannot find benign/malignant folders under {base}.\n"
        "Download with: kaggle datasets download -d ambarish/breakhis -p ai_service/datasets/raw/BreakHis --unzip"
    )


def build_dataframe(root: Path) -> pd.DataFrame:
    """Walk the dataset tree and build a flat (filepath, label) DataFrame."""
    records = []
    for label in ["benign", "malignant"]:
        for img_path in (root / label).rglob("*.png"):
            records.append({"filepath": str(img_path), "label": label})
        for img_path in (root / label).rglob("*.jpg"):
            records.append({"filepath": str(img_path), "label": label})
    df = pd.DataFrame(records)
    if df.empty:
        raise ValueError(f"No images found under {root}. Check dataset structure.")
    print(f"Found {len(df)} images — {df['label'].value_counts().to_dict()}")
    return df


def build_model(num_classes: int) -> Model:
    base = EfficientNetB0(
        include_top=False,
        weights="imagenet",
        input_shape=(*IMG_SIZE, 3),
        pooling="avg",
    )
    base.trainable = False  # freeze during head training

    inputs  = base.input
    x       = base.output
    x       = layers.BatchNormalization()(x)
    x       = layers.Dropout(0.4)(x)
    x       = layers.Dense(256, activation="relu")(x)
    x       = layers.Dropout(0.3)(x)
    outputs = layers.Dense(
        num_classes,
        activation="softmax" if num_classes > 2 else "sigmoid"
    )(x)

    model = Model(inputs, outputs, name="BreakHis_EfficientNetB0")
    return model, base


def get_callbacks(stage: str):
    return [
        callbacks.EarlyStopping(monitor="val_loss", patience=5, restore_best_weights=True),
        callbacks.ReduceLROnPlateau(monitor="val_loss", factor=0.5, patience=3, min_lr=1e-7),
        callbacks.ModelCheckpoint(
            str(SAVE_DIR / f"best_{stage}.keras"),
            monitor="val_accuracy", save_best_only=True, verbose=1
        ),
        callbacks.CSVLogger(str(SAVE_DIR / f"log_{stage}.csv")),
    ]


def train():
    print("=" * 60)
    print("CancerCare AI — BreakHis EfficientNetB0 Training")
    print("=" * 60)

    # ── Locate dataset ───────────────────────────────────────────────────────
    if not DATASET_DIR.exists():
        print(f"ERROR: Dataset directory not found: {DATASET_DIR}")
        print("Download with: kaggle datasets download -d ambarish/breakhis ...")
        sys.exit(1)

    root = find_dataset_root(DATASET_DIR)
    print(f"Dataset root: {root}")

    df = build_dataframe(root)

    num_classes = 2  # always binary for this script
    class_names = BINARY_CLASSES

    # ── Train/Val/Test split ─────────────────────────────────────────────────
    train_df, temp_df = train_test_split(df, test_size=0.2, stratify=df["label"], random_state=42)
    val_df,   test_df = train_test_split(temp_df, test_size=0.5, stratify=temp_df["label"], random_state=42)

    print(f"Train: {len(train_df)} | Val: {len(val_df)} | Test: {len(test_df)}")

    # ── Data Generators ───────────────────────────────────────────────────────
    def make_generator(df_subset, augment=False):
        datagen = ImageDataGenerator(
            rescale=1.0 / 255,
            rotation_range=20       if augment else 0,
            width_shift_range=0.1   if augment else 0,
            height_shift_range=0.1  if augment else 0,
            horizontal_flip=True    if augment else False,
            vertical_flip=True      if augment else False,
            zoom_range=0.15         if augment else 0,
            brightness_range=[0.8, 1.2] if augment else None,
        )
        return datagen.flow_from_dataframe(
            df_subset,
            x_col="filepath",
            y_col="label",
            target_size=IMG_SIZE,
            batch_size=BATCH_SIZE,
            class_mode="binary" if num_classes == 2 else "categorical",
            shuffle=augment,
        )

    train_gen = make_generator(train_df, augment=True)
    val_gen   = make_generator(val_df,   augment=False)
    test_gen  = make_generator(test_df,  augment=False)

    # ── Build & compile (head-only) ───────────────────────────────────────────
    model, base = build_model(num_classes)
    loss = "binary_crossentropy" if num_classes == 2 else "categorical_crossentropy"
    model.compile(
        optimizer=tf.keras.optimizers.Adam(LEARNING_RATE_HEAD),
        loss=loss,
        metrics=["accuracy"]
    )
    model.summary(line_length=80)

    print(f"\n── Phase 1: Head Training ({EPOCHS_HEAD} epochs) ──")
    model.fit(
        train_gen,
        epochs=EPOCHS_HEAD,
        validation_data=val_gen,
        callbacks=get_callbacks("head"),
        verbose=1,
    )

    # ── Fine-tune last 50 layers ──────────────────────────────────────────────
    print(f"\n── Phase 2: Fine-tuning last 50 layers ({EPOCHS_FINE} epochs) ──")
    base.trainable = True
    for layer in base.layers[:-50]:
        layer.trainable = False

    model.compile(
        optimizer=tf.keras.optimizers.Adam(LEARNING_RATE_FINE),
        loss=loss,
        metrics=["accuracy"]
    )
    model.fit(
        train_gen,
        epochs=EPOCHS_FINE,
        validation_data=val_gen,
        callbacks=get_callbacks("fine"),
        verbose=1,
    )

    # ── Evaluate on test set ──────────────────────────────────────────────────
    print("\n── Evaluating on test set ──")
    test_loss, test_acc = model.evaluate(test_gen, verbose=0)
    print(f"Test Loss:     {test_loss:.4f}")
    print(f"Test Accuracy: {test_acc:.4f}")

    # ── Predictions & Report ──────────────────────────────────────────────────
    test_gen.reset()
    preds_raw = model.predict(test_gen, verbose=0)
    if num_classes == 2:
        y_pred = (preds_raw > 0.5).astype(int).flatten()
    else:
        y_pred = np.argmax(preds_raw, axis=1)
    y_true = test_gen.classes[:len(y_pred)]

    print("\nClassification Report:")
    print(classification_report(y_true, y_pred, target_names=class_names))

    # ── Save final model ──────────────────────────────────────────────────────
    final_path = SAVE_DIR / "breakhis_efficientnetb0.keras"
    model.save(str(final_path))
    print(f"\nModel saved → {final_path}")

    # ── Save metadata ─────────────────────────────────────────────────────────
    metadata = {
        "model_key":           "breakhis_binary",
        "model_name":          "Breast Histopathology (BreakHis)",
        "architecture":        "EfficientNetB0",
        "dataset":             "BreakHis",
        "input_shape":         list(IMG_SIZE) + [3],
        "output_classes":      class_names,
        "num_classes":         num_classes,
        "test_accuracy":       float(test_acc),
        "test_loss":           float(test_loss),
        "train_samples":       len(train_df),
        "val_samples":         len(val_df),
        "test_samples":        len(test_df),
        "model_file":          "breakhis_efficientnetb0.keras",
        "disclaimer":          "EXPERIMENTAL — For academic research only. Not a clinical diagnostic tool.",
    }
    with open(SAVE_DIR / "metadata.json", "w") as f:
        json.dump(metadata, f, indent=2)
    print(f"Metadata saved → {SAVE_DIR / 'metadata.json'}")
    print("\n✓ BreakHis training complete.")


if __name__ == "__main__":
    train()

