#!/bin/sh
set -eu

PYTHON="${FINBERT_PYTHON:-$(dirname "$0")/.venv/bin/python}"

if "$PYTHON" -c 'import torch, transformers' >/dev/null 2>&1; then
    exec "$PYTHON" "$@"
fi

if command -v arch >/dev/null 2>&1 && arch -x86_64 "$PYTHON" -c 'import torch, transformers' >/dev/null 2>&1; then
    exec arch -x86_64 "$PYTHON" "$@"
fi

exec "$PYTHON" "$@"
