#!/usr/bin/env bash
# Renders the wp.org icon + banner from the logo masters. See README.md.
#
#   ./brand.sh            # -> $WORK/out/ (icon-128x128.png, icon-256x256.png, icon.svg, banner-1544x500.png, banner-772x250.png)
#                         #    and rebuilds the screenshot wrapper background (assets/wrapper-bg.png)
#   COPY=1 ./brand.sh     # also copy the results to <plugin>/.wordpress-org/
#
# env: WORK (local work dir for node_modules/venv/out), PYTHON
set -euo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
PLUGIN_DIR="$(cd "$DIR/../.." && pwd)"
WORK="${WORK:-$HOME/.cache/eu-owb-wporg-screenshots}"
PYTHON="${PYTHON:-$WORK/.venv/bin/python}"
OUT="$WORK/out"
S="$WORK/scripts"

mkdir -p "$OUT" "$S"
cp "$DIR"/scripts/* "$S/"
cp "$DIR/package.json" "$WORK/"
[ -d "$WORK/node_modules" ] || (cd "$WORK" && npm install --silent)
[ -x "$PYTHON" ] || { python3 -m venv "$WORK/.venv" && "$WORK/.venv/bin/pip" install -q pillow; PYTHON="$WORK/.venv/bin/python"; }

# Logo masters (committed to assets/brand/ so they can be reused elsewhere).
"$PYTHON" -I "$S/brand.py" "$DIR/assets/brand" >/dev/null
cp "$DIR/assets/brand/badge.svg" "$OUT/icon.svg"

node "$S/render.mjs" "$DIR/assets/brand/badge.svg" "$OUT/icon-256x256.png" 256 256
node "$S/render.mjs" "$DIR/assets/brand/badge.svg" "$OUT/icon-128x128.png" 128 128

"$PYTHON" -I "$S/banner.py" "$OUT/banner.html" >/dev/null
node "$S/render.mjs" "$OUT/banner.html" "$OUT/banner-1544x500.png" 1544 500
"$PYTHON" -I -c 'import sys; from PIL import Image; Image.open(sys.argv[1]).convert("RGB").resize((772, 250), Image.LANCZOS).save(sys.argv[2], optimize=True)' "$OUT/banner-1544x500.png" "$OUT/banner-772x250.png"
echo "$OUT/banner-772x250.png"

# Screenshot wrapper background for compose.py (logo + panel, the card mask stays as is).
node "$S/render.mjs" "$DIR/assets/brand/logo.svg" "$OUT/logo.png" 740 200 2 >/dev/null
"$PYTHON" -I "$S/wrapper.py" "$OUT/logo.png" "$DIR/assets"

if [ "${COPY:-0}" = "1" ]; then
	cp "$OUT"/icon.svg "$OUT"/icon-128x128.png "$OUT"/icon-256x256.png "$OUT"/banner-1544x500.png "$OUT"/banner-772x250.png "$PLUGIN_DIR/.wordpress-org/"
	echo "Copied to .wordpress-org/"
fi
echo "Done: $OUT"
