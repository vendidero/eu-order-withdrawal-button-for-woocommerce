# wp.org assets: logo, banner and screenshots

Everything shown on wordpress.org for **EU Order Withdrawal & Contract Termination Button for WooCommerce** is generated from this folder. The results go into `.wordpress-org/`, which the deploy workflow syncs to the plugin's SVN `assets/` (with `--delete`, so never put other files there).

```bash
export PATH=~/.nvm/versions/node/v24.22.2/bin:$PATH   # node >= 22
./brand.sh              # icon + banner -> ~/.cache/eu-owb-wporg-screenshots/out/, rebuilds the screenshot wrapper
./shots.sh              # all six screenshots -> ~/.cache/eu-owb-wporg-screenshots/out/ (+ montage.png preview)
./shots.sh 2 5          # only some
COPY=1 ./brand.sh       # also copy into ../../.wordpress-org/ (same for shots.sh)
```

You need Google Chrome, Python 3, ImageMagick (only for the montage) and the Public Sans font family (Bold, Medium) in `~/Library/Fonts`. `node_modules`, the Python venv (Pillow), the captures and the results go into `~/.cache/eu-owb-wporg-screenshots` (`WORK`), not into the repo.

## Logo

Split button "WITHDRAW | TERMINATE" next to a circular EU star badge, subline "Orders & Subscriptions in WooCommerce" left-aligned to the button. `scripts/brand.py` holds the geometry and writes the masters to `assets/brand/`:

| File | Use |
|---|---|
| `badge.svg` | badge only (`.wordpress-org/icon.svg`, icon PNGs) |
| `logo.svg` | lockup on light grounds (banner, screenshot wrapper) |
| `logo-dark.svg` | lockup on dark grounds |
| `logo-blue.svg` | lockup on EU-blue grounds, badge one shade darker |

Colors: blue `#2a4ea3` (badge on blue `#1d3a82`), stars `#ffcf33`. Type: Public Sans Bold (button, caps, +2% tracking) and Medium (subline). The lockups use live text, so render them where Public Sans is installed.

## Banner

`scripts/banner.py` writes the banner page (1544×500), light EU-tinted ground with soft curves, an EU-blue panel with the feature list and both footer buttons, the withdrawal receipt notification overlapping it and the light lockup on the left. `brand.sh` renders it with headless Chrome and scales it down to 772×250.

## Screenshots

| # | Title | Source |
|---|---|---|
| 1 | Withdrawal form | demo page with `[eu_owb_order_withdrawal_request_form]`, filled in as guest |
| 2 | Contract termination form | demo page with `[eu_owb_contract_cancellation_form]` as customer `max.mustermann`, picking one of three demo contracts (mu-plugin filter, no WooCommerce Subscriptions needed) |
| 3 | Manage withdrawals | WooCommerce > Withdrawals |
| 4 | Manage order | order with a pending full withdrawal request |
| 5 | Record a withdrawal | completed demo order without withdrawals, the form in the Withdrawals box opened and filled in (partial withdrawal + note) |

Captions live in `readme.txt` (`== Screenshots ==`); add their translations via `bin/readme-i18n.py`.

## How shots.sh works

- **Site:** the Local site **screenshots** (`http://screenshots.local`, Germanized demo shop "Wollwerk"). Override with `SITE_PATH`, `WP` (wp-cli wrapper) and `SHOT_SITE`.
- **Temporary changes only:** `shots.sh` symlinks this checkout into the site's plugins, writes `scripts/mu-plugin.php` as `zz-eu-owb-headless-shots.php` (with a random login token) and seeds demo data via `scripts/seed.php`. On exit it removes the demo data, the mu-plugin and the symlink again, so the site stays as it was for the Germanized screenshots.
- **mu-plugin** (only for local headless Chrome requests with the shot cookies and WP-CLI calls with `EU_OWB_SHOTS=1`): logs in as `admin`, loads WooCommerce + this plugin only (Germanized bundles an older copy and moves the settings into its own tabs), prefers this checkout in the Jetpack autoloader (`JETPACK_AUTOLOAD_DEV`), switches to `en_US`, translates the German demo product and page names, enables contract cancellations, points the plugin pages to the demo pages, skips the plugin's install routine and turns off emails and stock changes.
- **Demo data:** five orders by customers from DE, NL, AT and FR with withdrawals in every state (requested, partial + confirmed, confirmed, retracted, rejected) and five terminations (received, received for a date, extraordinary, confirmed, rejected), with received dates spread over a few days. Everything carries the `_eu_owb_shot_demo` meta. If a run is interrupted, clean up with
  `EU_OWB_SHOTS=1 "$HOME/Local Sites/screenshots/tools/wp.sh" eval-file "$PWD/scripts/seed.php" cleanup` (with the mu-plugin and symlink in place, e.g. by running `./shots.sh 0`).
- **Admin screens** show only the main content: no admin bar, menu, footer, WooCommerce header or settings tabs (`scripts/lib.mjs`). Shot 4 also hides the sidebar and the custom fields box.
- **Frontend shots** hide the shop header, the footer and the plugin's footer buttons, drop WooCommerce's green "validated" state from filled fields and use a narrow viewport (1200 / 1650 px, same aspect ratio as the card), so the forms appear larger.
- **Wrapper (sidebar style):** `assets/wrapper-bg.png` (light `#e9eefb` left panel with the logo, EU-blue field, rebuilt by `brand.sh` via `scripts/wrapper.py`) and `assets/wrapper-card.png` (fixed rounded card mask, card box 510,374 - 3459,2200 on the 4000×2200 canvas). `scripts/compose.py` places the capture into the card and draws the title (2000×1100 result). To use another panel color:
  `~/.cache/eu-owb-wporg-screenshots/.venv/bin/python scripts/wrapper.py ~/.cache/eu-owb-wporg-screenshots/out/logo.png assets e9eefb`
- **Plugin build:** the site runs this checkout as is, so run `composer dump-autoload` and `npm run build` first after adding classes or changing assets.
