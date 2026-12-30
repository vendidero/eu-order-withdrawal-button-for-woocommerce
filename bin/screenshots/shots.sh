#!/usr/bin/env bash
# Captures + composes the wordpress.org screenshots. See README.md.
#
#   ./shots.sh            # all screenshots -> $WORK/out/
#   ./shots.sh 2 5        # only screenshot-2 and screenshot-5
#   COPY=1 ./shots.sh     # also copy the results to <plugin>/.wordpress-org/
#
# env: SITE_PATH (Local site docroot), WP (wp-cli wrapper for that site), SHOT_SITE (host, see scripts/lib.mjs),
#      WORK (local work dir for node_modules/venv/raw/out), PYTHON
set -euo pipefail

DIR="$(cd "$(dirname "$0")" && pwd)"
PLUGIN_DIR="$(cd "$DIR/../.." && pwd)"
SLUG="eu-order-withdrawal-button-for-woocommerce"
WORK="${WORK:-$HOME/.cache/eu-owb-wporg-screenshots}"
SITE_PATH="${SITE_PATH:-$HOME/Local Sites/screenshots/app/public}"
WP="${WP:-$HOME/Local Sites/screenshots/tools/wp.sh}"
PYTHON="${PYTHON:-$WORK/.venv/bin/python}"
MU="$SITE_PATH/wp-content/mu-plugins/zz-eu-owb-headless-shots.php"
LINK="$SITE_PATH/wp-content/plugins/$SLUG"
RAW="$WORK/raw"
OUT="$WORK/out"
S="$WORK/scripts"

mkdir -p "$RAW" "$OUT" "$S" "$WORK/assets"
cp "$DIR"/scripts/* "$S/"
cp "$DIR/package.json" "$WORK/"
cp "$DIR"/assets/*.png "$WORK/assets/"
[ -d "$WORK/node_modules" ] || (cd "$WORK" && npm install --silent)
[ -x "$PYTHON" ] || { python3 -m venv "$WORK/.venv" && "$WORK/.venv/bin/pip" install -q pillow; PYTHON="$WORK/.venv/bin/python"; }

# The site runs this checkout via a temporary symlink (only for shot requests, see scripts/mu-plugin.php).
CREATED_LINK=0
if [ ! -e "$LINK" ]; then
	ln -s "$PLUGIN_DIR" "$LINK"
	CREATED_LINK=1
fi

export SHOT_TOKEN="$(openssl rand -hex 16)"
sed "s/__TOKEN__/$SHOT_TOKEN/" "$DIR/scripts/mu-plugin.php" > "$MU"

cleanup() {
	EU_OWB_SHOTS=1 "$WP" eval-file "$S/seed.php" cleanup >/dev/null 2>&1 || echo "Demo data cleanup failed - run: EU_OWB_SHOTS=1 \"$WP\" eval-file \"$DIR/scripts/seed.php\" cleanup"
	rm -f "$MU"
	[ "$CREATED_LINK" = "1" ] && rm -f "$LINK"
	return 0
}
trap cleanup EXIT

DEMO="$(EU_OWB_SHOTS=1 "$WP" eval-file "$S/seed.php" | tail -1)"
demo() { "$PYTHON" -I -c 'import json,sys; d=json.loads(sys.argv[1]); [d:=d[k] for k in sys.argv[2:]]; print(d)' "$DEMO" "$@"; }
echo "Demo data: $DEMO"

SELECTED="$*"
want() { [ -z "$SELECTED" ] || [[ " $SELECTED " == *" $1 "* ]]; }
compose() { "$PYTHON" -I "$S/compose.py" "$RAW/$1.png" "$2" "$OUT/screenshot-$3.png"; }

# Frontend: hide the shop header so the form sits at the top of the card.
FRONT_CSS='header.wp-block-template-part, footer.wp-block-template-part, .eu-owb-order-withdraw-from-contract-button { display:none !important; } .wp-site-blocks { padding-top:8px !important; }'

# Frontend shots use a narrow viewport (same aspect ratio as the wrapper card), so the forms appear larger.
if want 1; then
	FILL='{"#order-withdrawal-request-order-number":"1042","#order-withdrawal-request-email":"lena.hoffmann@example.com","#order-withdrawal-request-first-name":"Lena","#order-withdrawal-request-last-name":"Hoffmann"}' \
	CSS="$FRONT_CSS" node "$S/frontend.mjs" "$RAW/withdrawal-form.png" "/?page_id=$(demo pages withdrawal)" 1200
	compose withdrawal-form "Withdrawal form" 1
fi

if want 2; then
	USER_LOGIN=max.mustermann FILL='{"#contract-cancellation-contract-id":"9210"}' \
	CSS="$FRONT_CSS" node "$S/frontend.mjs" "$RAW/cancellation-form-customer.png" "/?page_id=$(demo pages cancellation)" 1650
	compose cancellation-form-customer "Contract termination form" 2
fi

if want 3; then
	node "$S/admin.mjs" "$RAW/withdrawals.png" "/wp-admin/admin.php?page=wc-owb-withdrawals"
	compose withdrawals "Manage withdrawals" 3
fi

if want 4; then
	CSS='#postbox-container-1, #postcustom, #order_custom, #woocommerce-order-downloads { display:none !important; } #poststuff #post-body.columns-2 { margin-right:0 !important; }' \
		node "$S/admin.mjs" "$RAW/order.png" "/wp-admin/admin.php?page=wc-orders&action=edit&id=$(demo order)"
	compose order "Manage order" 4
fi

if want 5; then
	# Open the form to record a withdrawal and enter a partial withdrawal (first item only) incl. a note.
	CSS='#woocommerce-order-notes, #woocommerce-order-downloads, #postcustom, #order_custom, #woocommerce-order-actions, #woocommerce-order-source-data, #woocommerce-customer-history { display:none !important; }' \
	JS='document.querySelector(".eu-owb-manual-withdrawal-start").click(); document.querySelectorAll(".eu-owb-manual-withdrawal-items input[type=number]").forEach((e,i)=>{ e.value = i ? 0 : 1; e.dispatchEvent(new Event("change",{bubbles:true})); }); const n=document.getElementById("eu_owb_manual_withdrawal_note"); n.value="Customer withdrew the sweater by phone."; n.dispatchEvent(new Event("input",{bubbles:true})); 1' \
		node "$S/admin.mjs" "$RAW/manual-withdrawal.png" "/wp-admin/admin.php?page=wc-orders&action=edit&id=$(demo manual_order)"
	compose manual-withdrawal "Record a withdrawal" 5
fi

(cd "$OUT" && ls screenshot-*.png >/dev/null 2>&1 && magick montage screenshot-*.png -tile 2x3 -geometry 800x440+6+6 -background '#888' montage.png 2>/dev/null || true)

if [ "${COPY:-0}" = "1" ]; then
	# Replace the whole set, so removed screenshots do not linger in .wordpress-org/.
	[ -z "$SELECTED" ] && rm -f "$PLUGIN_DIR"/.wordpress-org/screenshot-*.png
	cp "$OUT"/screenshot-*.png "$PLUGIN_DIR/.wordpress-org/"
	echo "Copied to .wordpress-org/"
fi
echo "Done: $OUT"
