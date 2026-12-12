#!/usr/bin/env bash
# Render HTML mockups to PNG with headless Firefox.
# Supersampling: page is zoomed 2x, rendered into a 3200px window, then downscaled to 1600px.
set -euo pipefail

cd "$(dirname "$0")"
PORT=4319
OUT="$PWD/shots"
TMP="$PWD/.rnd"
mkdir -p "$OUT" "$TMP"

python3 -m http.server "$PORT" >/dev/null 2>&1 &
SRV=$!
trap 'kill $SRV 2>/dev/null || true' EXIT
sleep 1.2

PAGES=("$@")
if [ ${#PAGES[@]} -eq 0 ]; then
  PAGES=(01-hero.html 02-features.html 03-dashboard.html 04-unit.html)
fi

declare -A H=( [01-hero]=820 [02-features]=960 [03-dashboard]=950 [04-unit]=800 )

for P in "${PAGES[@]}"; do
  NAME="${P%.html}"
  HGT=${H[$NAME]:-1000}
  sed 's/<body>/<body class="zz">/' "$P" > "_rnd_$P"
  PROF=$(mktemp -d /tmp/ffp.XXXXXX)
  cat > "$PROF/user.js" <<'EOF'
user_pref("browser.shell.checkDefaultBrowser", false);
user_pref("toolkit.telemetry.enabled", false);
user_pref("datareporting.policy.dataSubmissionEnabled", false);
user_pref("browser.startup.page", 0);
EOF
  timeout 90 firefox --headless --profile "$PROF" --window-size=3200,2200 \
    --screenshot "$TMP/$NAME.raw.png" "http://127.0.0.1:$PORT/_rnd_$P" 2>/dev/null || true
  rm -rf "$PROF"
  rm -f "_rnd_$P"
  if [ -f "$TMP/$NAME.raw.png" ]; then
    magick "$TMP/$NAME.raw.png" -crop $((1600*2))x$((HGT*2))+0+0 +repage -resize 50% "$OUT/$NAME.png"
    echo "ok $NAME $(identify -format '%wx%h' "$OUT/$NAME.png")"
  else
    echo "FAIL $NAME"
  fi
done
