#!/usr/bin/env bash
# Baut meit.zip zum Hochladen in WordPress (Design → Themes → Theme hochladen).
set -euo pipefail
cd "$(dirname "$0")"
zip -FSrq meit.zip meit -x "*.DS_Store"
echo "meit.zip erstellt ($(du -h meit.zip | cut -f1))"
