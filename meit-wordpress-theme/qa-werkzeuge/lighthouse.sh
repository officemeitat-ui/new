#!/bin/bash
# Lighthouse (Mobil) für eine Liste von Pfaden; gibt pro Seite eine Zeile mit den Werten aus.
#   BASE=http://localhost:8890 ./lighthouse.sh pfade.txt ausgabe-ordner
# Voraussetzung: npm i lighthouse (im Ordner LH_DIR, Standard: ./lh), CHROME_PATH zeigt auf Chromium.
LIST="$1"; OUT="${2:-lh-ergebnis}"; BASE="${BASE:-http://localhost:8890}"; LH_DIR="${LH_DIR:-./lh}"
export CHROME_PATH="${CHROME_PATH:-$(ls -d /opt/pw-browsers/chromium-*/chrome-linux64/chrome 2>/dev/null | head -1)}"
mkdir -p "$OUT"
while read -r p; do
  [ -z "$p" ] && continue
  k=$(echo "$p" | tr -d / ); k=${k:-home}
  "$LH_DIR/node_modules/.bin/lighthouse" "$BASE$p" --quiet --output=json --output-path="$OUT/$k.json" \
    --chrome-flags="--headless=new --no-sandbox --no-proxy-server" \
    --only-categories=performance,accessibility,best-practices,seo --max-wait-for-load=60000 >/dev/null 2>&1
  node -e 'const r=require(require("path").resolve(process.argv[1]));const c=r.categories,m=r.audits.metrics.details.items[0];console.log(process.argv[2].padEnd(30),"perf",Math.round(c.performance.score*100),"a11y",Math.round(c.accessibility.score*100),"bp",Math.round(c["best-practices"].score*100),"seo",Math.round(c.seo.score*100),"| LCP",(m.largestContentfulPaint/1000).toFixed(1),"CLS",(r.audits["cumulative-layout-shift"].numericValue).toFixed(3),"TBT",Math.round(m.totalBlockingTime))' "$OUT/$k.json" "$p"
done < "$LIST"
