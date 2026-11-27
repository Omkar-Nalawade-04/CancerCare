"""
CancerCare AI — BUSI Breast Ultrasound Training Script
Dataset: Al-Dhabyani W et al., Data in Brief, 2020 (CC BY 4.0)
Download: https://www.kaggle.com/datasets/aryashah2k/breast-ultrasound-images-dataset

Setup:
  1. Extract to: ai_service/datasets/raw/busi/
     Structure: busi/train/{benign,malignant,normal}/, busi/test/
  2. Run: python ai_service/training/train_busi.py
"""

import json
from pathlib import Path

try:
    import tensorflow as tf
    from tensorflow.keras.applications import MobileNetV2
    from tensorflow.keras.layers import GlobalAveragePooling2D, Dense, Dropout
    from tensorflow.keras.models import Model
    from tensorflow.keras.optimizers import Adam
    from tensorflow.keras.preprocessing.image import ImageDataGenerator
    TF_AVAILABLE = True
except ImportError:
    TF_AVAILABLE = False

DATASET_DIR  = Path(__file__).parent.parent / "datasets" / "raw" / "busi"
OUTPUT_DIR   = Path(__file__).parent.parent / "saved_models" / "busi_mobilenetv2_v1"
CLASS_LABELS = ["benign", "malignant", "normal"]
IMG_SIZE     = (224, 224)
BATCH_SIZE   = 16


def run():
    if not TF_AVAILABLE:
        print("[ERROR] TensorFlow required: pip install tensorflow")
        return
    if not DATASET_DIR.exists():
        print(f"[ERROR] Dataset not found: {DATASET_DIR}")
        return

    OUTPUT_DIR.mkdir(parents=True, exist_ok=True)

    gen = ImageDataGenerator(
        preprocessing_function=tf.keras.applications.mobilenet_v2.preprocess_input,
        rotation_range=15, horizontal_flip=True, zoom_range=0.1,
        brightness_range=[0.8, 1.2], validation_split=0.2,
    )
    train_ds = gen.flow_from_directory(str(DATASET_DIR / "train"), target_size=IMG_SIZE,
        batch_size=BATCH_SIZE, class_mode="categorical", subset="training",
        classes=CLASS_LABELS, seed=42)
    val_ds = gen.flow_from_directory(str(DATASET_DIR / "train"), target_size=IMG_SIZE,
        batch_size=BATCH_SIZE, class_mode="categorical", subset="validation",
        classes=CLASS_LABELS, seed=42)

    base = MobileNetV2(input_shape=(224, 224, 3), include_top=False, weights="imagenet")
    base.trainable = False
    x = GlobalAveragePooling2D()(base.output)
    x = Dropout(0.4)(x)
    outputs = Dense(len(CLASS_LABELS), activation="softmax")(x)
    model = Model(base.input, outputs)

    model.compile(optimizer=Adam(1e-3), loss="categorical_crossentropy", metrics=["accuracy"])
    print("[BUSI] Training Phase 1 (top layers, 8 epochs)...")
    model.fit(train_ds, validation_data=val_ds, epochs=8)

    base.trainable = True
    for layer in base.layers[:-30]:
        layer.trainable = False
    model.compile(optimizer=Adam(1e-5), loss="categorical_crossentropy", metrics=["accuracy"])
    print("[BUSI] Training Phase 2 (fine-tuning, 12 epochs)...")
    model.fit(train_ds, validation_data=val_ds, epochs=12)

    model_path = OUTPUT_DIR / "model.keras"
    model.save(str(model_path))
    with open(OUTPUT_DIR / "label_map.json", "w") as f:
        json.dump(CLASS_LABELS, f)
    print(f"[BUSI] Model saved → {model_path}")


if __name__ == "__main__":
    run()

