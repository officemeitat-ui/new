#!/usr/bin/env bash
# Baut meit.zip zum Hochladen in WordPress (Design → Themes → Theme hochladen).
# Vorher entstehen die verkleinerten Stylesheets und Skripte in meit/assets/dist/ (build-assets.mjs).
# Ohne Node.js wird das ZIP trotzdem gebaut – die Website lädt dann die lesbaren Dateien.
set -euo pipefail
cd "$(dirname "$0")"
if command -v node >/dev/null 2>&1; then
  [ -d node_modules/esbuild ] || npm ci --no-audit --no-fund
  node build-assets.mjs | tail -n 1
else
  echo "Hinweis: Node.js fehlt – ohne verkleinerte Dateien gebaut (langsamer, aber vollständig)." >&2
fi
zip -FSrq meit.zip meit -x "*.DS_Store"
echo "meit.zip erstellt ($(du -h meit.zip | cut -f1))"
