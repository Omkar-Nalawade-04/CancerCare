"""
Shared model evaluation utilities for CancerCare AI training scripts.
Generates confusion matrix, ROC/AUC curves, per-class metrics, and
saves a JSON summary to the model's saved_models directory.
"""

import os
import json
import numpy as np
import matplotlib
matplotlib.use("Agg")  # headless backend — no display required
import matplotlib.pyplot as plt

try:
    from sklearn.metrics import (
        classification_report,
        confusion_matrix,
        roc_auc_score,
        roc_curve,
        auc as sklearn_auc,
    )
    from sklearn.preprocessing import label_binarize
except ImportError:
    print("ERROR: scikit-learn not installed. Run: pip install scikit-learn")
    raise


# ─────────────────────────────────────────────────────────────────────────────
# Confusion Matrix
# ─────────────────────────────────────────────────────────────────────────────

def plot_confusion_matrix(
    y_true, y_pred, class_names: list, save_path: str, title: str = "Confusion Matrix"
):
    """
    Compute and save a confusion matrix heatmap PNG.

    Args:
        y_true      : 1-D array of ground-truth integer labels
        y_pred      : 1-D array of predicted integer labels
        class_names : list of class name strings (must match label integers)
        save_path   : full path (including filename) to save the PNG
        title       : chart title string
    """
    cm = confusion_matrix(y_true, y_pred)
    cm_norm = cm.astype(float) / cm.sum(axis=1, keepdims=True)

    fig, ax = plt.subplots(figsize=(max(6, len(class_names)), max(5, len(class_names) - 1)))
    im = ax.imshow(cm_norm, interpolation="nearest", cmap="Blues")
    plt.colorbar(im, ax=ax)

    ax.set(
        xticks=np.arange(len(class_names)),
        yticks=np.arange(len(class_names)),
        xticklabels=class_names,
        yticklabels=class_names,
        xlabel="Predicted Label",
        ylabel="True Label",
        title=title,
    )
    plt.setp(ax.get_xticklabels(), rotation=45, ha="right", rotation_mode="anchor")

    thresh = cm_norm.max() / 2.0
    for i in range(len(class_names)):
        for j in range(len(class_names)):
            ax.text(
                j, i,
                f"{cm[i, j]}\n({cm_norm[i, j]:.2f})",
                ha="center", va="center",
                color="white" if cm_norm[i, j] > thresh else "black",
                fontsize=8,
            )

    fig.tight_layout()
    plt.savefig(save_path, dpi=120)
    plt.close(fig)
    print(f"Confusion matrix saved → {save_path}")
    return cm


# ─────────────────────────────────────────────────────────────────────────────
# ROC Curves
# ─────────────────────────────────────────────────────────────────────────────

def plot_roc_curves(
    y_true, y_prob, class_names: list, save_path: str, title: str = "ROC Curves"
):
    """
    Compute and save ROC curves PNG for binary or multiclass problems.

    Args:
        y_true      : 1-D integer labels
        y_prob      : 2-D probability array [n_samples, n_classes]
                      or 1-D for binary
        class_names : list of class name strings
        save_path   : full path to save the PNG
        title       : chart title string

    Returns:
        dict of per-class AUC values (or single 'auc' for binary)
    """
    n_classes = len(class_names)
    fig, ax = plt.subplots(figsize=(8, 6))

    if n_classes == 2:
        # Binary
        proba = y_prob if y_prob.ndim == 1 else y_prob[:, 1]
        fpr, tpr, _ = roc_curve(y_true, proba)
        roc_auc = sklearn_auc(fpr, tpr)
        ax.plot(fpr, tpr, lw=2, label=f"ROC (AUC = {roc_auc:.3f})")
        ax.plot([0, 1], [0, 1], "k--", lw=1)
        aucs = {"auc": float(roc_auc)}
    else:
        # Multiclass — one-vs-rest
        y_bin = label_binarize(y_true, classes=list(range(n_classes)))
        aucs = {}
        colors = plt.cm.tab10(np.linspace(0, 1, n_classes))
        for i, (cls, color) in enumerate(zip(class_names, colors)):
            fpr, tpr, _ = roc_curve(y_bin[:, i], y_prob[:, i])
            roc_auc = sklearn_auc(fpr, tpr)
            aucs[cls] = float(roc_auc)
            ax.plot(fpr, tpr, lw=2, color=color, label=f"{cls} (AUC={roc_auc:.3f})")
        ax.plot([0, 1], [0, 1], "k--", lw=1)

    ax.set(
        xlim=[0.0, 1.0], ylim=[0.0, 1.05],
        xlabel="False Positive Rate",
        ylabel="True Positive Rate",
        title=title,
    )
    ax.legend(loc="lower right", fontsize=8)
    fig.tight_layout()
    plt.savefig(save_path, dpi=120)
    plt.close(fig)
    print(f"ROC curves saved → {save_path}")
    return aucs


# ─────────────────────────────────────────────────────────────────────────────
# Full Evaluation Report
# ─────────────────────────────────────────────────────────────────────────────

def evaluate_and_save(
    y_true,
    y_pred,
    y_prob,
    class_names: list,
    save_dir: str,
    model_key: str,
    test_loss: float = None,
    test_accuracy: float = None,
):
    """
    Run a full evaluation and save:
      - confusion_matrix.png
      - roc_curves.png
      - evaluation_report.json

    Args:
        y_true          : 1-D ground-truth integer labels
        y_pred          : 1-D predicted integer labels
        y_prob          : probability array [n_samples, n_classes] or [n_samples]
        class_names     : list of class name strings
        save_dir        : directory to write artefacts (must already exist)
        model_key       : short identifier used in filenames and JSON
        test_loss       : optional test loss value
        test_accuracy   : optional test accuracy value

    Returns:
        dict containing the full evaluation report
    """
    os.makedirs(save_dir, exist_ok=True)

    # ── Classification Report ─────────────────────────────────────────────────
    report_dict = classification_report(
        y_true, y_pred, target_names=class_names, output_dict=True
    )
    print("\nClassification Report:")
    print(classification_report(y_true, y_pred, target_names=class_names))

    # ── Confusion Matrix ──────────────────────────────────────────────────────
    cm = plot_confusion_matrix(
        y_true, y_pred, class_names,
        save_path=os.path.join(save_dir, "confusion_matrix.png"),
        title=f"{model_key} — Confusion Matrix",
    )

    # ── ROC Curves ────────────────────────────────────────────────────────────
    if y_prob is not None:
        y_prob_arr = np.array(y_prob)
        aucs = plot_roc_curves(
            y_true, y_prob_arr, class_names,
            save_path=os.path.join(save_dir, "roc_curves.png"),
            title=f"{model_key} — ROC Curves (One-vs-Rest)",
        )
    else:
        aucs = {}

    # ── Training Curve (if CSV log exists) ───────────────────────────────────
    _plot_training_history(save_dir, model_key)

    # ── JSON Report ───────────────────────────────────────────────────────────
    report = {
        "model_key":       model_key,
        "test_loss":       float(test_loss)     if test_loss     is not None else None,
        "test_accuracy":   float(test_accuracy) if test_accuracy is not None else None,
        "per_class":       report_dict,
        "macro_avg":       report_dict.get("macro avg", {}),
        "weighted_avg":    report_dict.get("weighted avg", {}),
        "roc_auc":         aucs,
        "confusion_matrix": cm.tolist(),
        "num_classes":     len(class_names),
        "class_names":     class_names,
        "disclaimer":      "EXPERIMENTAL — For academic research only. Not a clinical diagnostic tool.",
    }

    report_path = os.path.join(save_dir, "evaluation_report.json")
    with open(report_path, "w") as f:
        json.dump(report, f, indent=2)
    print(f"Evaluation report saved → {report_path}")

    return report


# ─────────────────────────────────────────────────────────────────────────────
# Training History Plotter (reads Keras CSVLogger output)
# ─────────────────────────────────────────────────────────────────────────────

def _plot_training_history(save_dir: str, model_key: str):
    """
    Look for log_head.csv and log_fine.csv (written by Keras CSVLogger)
    and plot combined accuracy/loss curves.
    """
    try:
        import pandas as pd
    except ImportError:
        return

    dfs = []
    for stage in ["head", "fine"]:
        csv_path = os.path.join(save_dir, f"log_{stage}.csv")
        if os.path.exists(csv_path):
            df = pd.read_csv(csv_path)
            df["stage"] = stage
            dfs.append(df)

    if not dfs:
        return

    history = pd.concat(dfs, ignore_index=True)
    history = history.reset_index(drop=True)

    fig, axes = plt.subplots(1, 2, figsize=(12, 4))
    for col, ax, label in [
        ("accuracy",     axes[0], "Accuracy"),
        ("loss",         axes[1], "Loss"),
    ]:
        val_col = f"val_{col}"
        if col in history.columns:
            ax.plot(history[col].values,     label="Train", lw=2)
        if val_col in history.columns:
            ax.plot(history[val_col].values, label="Val",   lw=2, linestyle="--")
        ax.set(xlabel="Epoch", ylabel=label, title=f"Training {label}")
        ax.legend()
        ax.grid(True, alpha=0.3)

    fig.suptitle(f"{model_key} — Training History", fontsize=12)
    fig.tight_layout()
    out_path = os.path.join(save_dir, "training_history.png")
    plt.savefig(out_path, dpi=120)
    plt.close(fig)
    print(f"Training history chart saved → {out_path}")


# ─────────────────────────────────────────────────────────────────────────────
# CLI usage
# ─────────────────────────────────────────────────────────────────────────────
if __name__ == "__main__":
    print("evaluate_metrics.py — Import this module from training scripts.")
    print("Functions: evaluate_and_save(), plot_confusion_matrix(), plot_roc_curves()")

