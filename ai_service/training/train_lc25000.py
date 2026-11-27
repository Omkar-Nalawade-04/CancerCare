"""
CancerCare AI — LC25000 Lung & Colon Histopathology Training Script
Dataset: https://github.com/tampapath/lung_colon_image_set
Citation: Borkowski et al., arXiv 1912.12142 (2019)
License: CC BY 4.0

Setup:
  1. Download LC25000 dataset and extract to: ai_service/datasets/raw/lc25000/
     Ensure structure: lc25000/train/, lc25000/test/ with class subdirectories
  2. Run: python ai_service/training/train_lc25000.py
"""

import json
import numpy as np
from pathlib import Path

try:
    import tensorflow as tf
    from tensorflow.keras.applications import EfficientNetB0
    from tensorflow.keras.layers import GlobalAveragePooling2D, Dense, Dropout
    from tensorflow.keras.models import Model
    from tensorflow.keras.optimizers import Adam
    from tensorflow.keras.preprocessing.image import ImageDataGenerator
    from sklearn.metrics import classification_report
    TF_AVAILABLE = True
except ImportError:
    TF_AVAILABLE = False

DATASET_DIR  = Path(__file__).parent.parent / "datasets" / "raw" / "lc25000"
OUTPUT_DIR   = Path(__file__).parent.parent / "saved_models" / "lc25000_efficientnetb0_v1"
CLASS_LABELS = ["colon_aca", "colon_bnt", "lung_aca", "lung_bnt", "lung_scc"]
IMG_SIZE     = (224, 224)
BATCH_SIZE   = 32


def run():
    if not TF_AVAILABLE:
        print("[ERROR] TensorFlow required: pip install tensorflow")
        return
    if not DATASET_DIR.exists():
        print(f"[ERROR] Dataset not found: {DATASET_DIR}")
        return

    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    gen = ImageDataGenerator(
        preprocessing_function=tf.keras.applications.efficientnet.preprocess_input,
        rotation_range=20, horizontal_flip=True, vertical_flip=True,
        zoom_range=0.1, validation_split=0.15,
    )

    train_ds = gen.flow_from_directory(str(DATASET_DIR / "train"), target_size=IMG_SIZE,
        batch_size=BATCH_SIZE, class_mode="categorical", subset="training",
        classes=CLASS_LABELS, seed=42)
    val_ds = gen.flow_from_directory(str(DATASET_DIR / "train"), target_size=IMG_SIZE,
        batch_size=BATCH_SIZE, class_mode="categorical", subset="validation",
        classes=CLASS_LABELS, seed=42)

    base = EfficientNetB0(input_shape=(224, 224, 3), include_top=False, weights="imagenet")
    base.trainable = False
    x = GlobalAveragePooling2D()(base.output)
    x = Dropout(0.3)(x)
    outputs = Dense(len(CLASS_LABELS), activation="softmax")(x)
    model = Model(base.input, outputs)

    model.compile(optimizer=Adam(1e-3), loss="categorical_crossentropy", metrics=["accuracy"])
    print("[LC25000] Training Phase 1 (top layers)...")
    model.fit(train_ds, validation_data=val_ds, epochs=5)

    base.trainable = True
    for layer in base.layers[:-20]:
        layer.trainable = False
    model.compile(optimizer=Adam(1e-5), loss="categorical_crossentropy", metrics=["accuracy"])
    print("[LC25000] Training Phase 2 (fine-tuning)...")
    model.fit(train_ds, validation_data=val_ds, epochs=10)

    model_path = OUTPUT_DIR / "model.keras"
    model.save(str(model_path))
    with open(OUTPUT_DIR / "label_map.json", "w") as f:
        json.dump(CLASS_LABELS, f)
    print(f"[LC25000] Model saved → {model_path}")


if __name__ == "__main__":
    run()

