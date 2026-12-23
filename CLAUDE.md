# J&T Weight Shipping (WooCommerce plugin)

Shipping method that prices by cart weight: a rate table ("up to X kg = RM Y") plus one excess rule ("above the table, RM X per Y kg"). Spec: [PRD.md](PRD.md). Plan and progress: [ROADMAP.md](ROADMAP.md).

## Identity
- Name **J&T Weight Shipping**, slug / text domain `jnt-weight-shipping`, namespace `Penxel\JntWeightShipping\` (PSR-4 `src/`).
- Method ID and hook prefix `jnt_weight_shipping`; option `woocommerce_jnt_weight_shipping_{instance}_settings`.
- Free, GPL-2.0-or-later, distributed **only** from penxelstudio.com (never WordPress.org). Updates via `Update URI` header + plugin-update-checker reading the latest GitHub Release of github.com/penxelstudio/jntweightshipping (attached zip only; the CMS download page serves the same zip). Keep the "not an official J&T Express product" notice.

## Architecture rules
- `src/Domain/*` and `src/Support/*` are pure PHP: no WordPress calls. All weights are **integer grams**, all money **integer cents**. Never compare floats.
- Rows store only the upper bound (`upto`), so bands can't gap or overlap. The excess rule always starts at the last row.
- No excess rule and weight above the table → `null` → method hidden (never RM0).
- `assets/js/calculator.js` mirrors `RateCalculator` for the admin preview. Change both together; the fixtures in `tests/Fixtures/` feed both PHP and JS tests: `jnt-2025-10.json` is the current J&T price list and must match `data/presets.php`; `jnt-2026.json` is an older sheet kept to test the excess rule.
- Settings open on their own page (no `instance-settings-modal`); the editor writes one hidden JSON input that `validate_jnt_rate_table_field()` re-validates.
- Runtime minimum PHP 8.1: no readonly classes, no 8.2+ syntax (PHPCompatibility checks this).

## Commands
- `composer qa`: PHPCS (WPCS), PHPStan level 6, Pest
- `npm test`: JS parity tests
- `composer build`: release zip in `build/` (attach it to the GitHub release)
- Integration (wptester bench, plugin symlinked as `wp-content/plugins/jnt-weight-shipping`):
  `cd ~/Herd/wptester && wp eval-file "<plugin>/bin/dev-setup.php" && wp eval-file "<plugin>/tests/Integration/run.php"`
- Editor in a browser without logging in: `wp eval-file "<plugin>/bin/editor-harness.php"` → `build/editor-harness.html`
- Local bench login for this plugin: `bin/.dev-bench.env` (gitignored).

## Conventions
- WPCS formatting (tabs, Yoda, `array()`); camelCase methods in our classes, snake_case for WooCommerce overrides.
- Every user-facing string goes through `__()` with the text domain; after adding strings run `wp i18n make-pot` and update `languages/jnt-weight-shipping-ms_MY.po`.
