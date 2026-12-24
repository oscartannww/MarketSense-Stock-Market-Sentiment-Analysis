#!/usr/bin/env python3
"""Batch JSON bridge for ProsusAI/finbert (Araci, 2019)."""
import json
import os
import sys

MODEL = os.getenv("FINBERT_MODEL", "ProsusAI/finbert")


def main():
    try:
        payload = json.load(sys.stdin)
        texts = payload.get("texts")
        scalar = texts is None
        if scalar:
            texts = [payload.get("text", "")]
        texts = [str(x).strip() for x in texts]
        if not texts or any(not x for x in texts):
            raise ValueError("One or more texts are empty")
        from transformers import AutoModelForSequenceClassification, AutoTokenizer
        import torch

        tokenizer = AutoTokenizer.from_pretrained(MODEL)
        model = AutoModelForSequenceClassification.from_pretrained(MODEL)
        model.eval()
        results = []

        # Keep batches small and return one result per input in the same order.
        for start in range(0, len(texts), 8):
            inputs = tokenizer(
                texts[start : start + 8],
                return_tensors="pt",
                padding=True,
                truncation=True,
                max_length=512,
            )
            with torch.no_grad():
                rows = torch.softmax(model(**inputs).logits, dim=-1).tolist()
            for probs in rows:
                raw = {
                    model.config.id2label[i].lower(): float(p)
                    for i, p in enumerate(probs)
                }
                scores = {
                    k: raw.get(k, 0.0) for k in ("positive", "neutral", "negative")
                }
                results.append(
                    {
                        "label": max(scores, key=scores.get),
                        "scores": scores,
                        "model": MODEL,
                        "model_version": getattr(model.config, "_commit_hash", None),
                    }
                )
        print(json.dumps(results[0] if scalar else {"results": results}))
    except Exception as exc:
        print(f"FinBERT error: {exc}", file=sys.stderr)
        return 1
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
