# J&T Weight Shipping — Product Roadmap

> Kos penghantaran ikut berat untuk WooCommerce: satu table asas + satu formula excess. Tiada lagi row 11kg, 12kg, 13kg…

Rujukan keperluan: [PRD.md](PRD.md)

**Pengedaran:** percuma (GPL-2.0-or-later), muat turun dari laman web Penxel Studio. Tidak dihantar ke repo WordPress.org.

---

## Phase 0 — Foundation (Week 1, Hari 1–2)

*Sediakan repo, tooling dan site WordPress tempatan supaya setiap baris kod boleh di-test dari hari pertama.*

- [x] `git init` + `.gitignore` (vendor/, node_modules/, build/, *.zip, `bin/.dev-bench.env`)
- [x] `CLAUDE.md` + `.claudeignore` dengan ringkasan PRD, konvensyen dan arahan test
- [x] `composer.json`: PSR-4 `Penxel\\JntWeightShipping\\` → `src/`, PHP `>=8.1`
- [x] Dev deps: `pestphp/pest`, `phpstan/phpstan`, `szepeviktor/phpstan-wordpress`, `php-stubs/woocommerce-stubs`, `wp-coding-standards/wpcs`, `phpcompatibility/phpcompatibility-wp`, `dealerdirect/phpcodesniffer-composer-installer`
- [x] `phpcs.xml.dist` (WordPress-Extra, text domain `jnt-weight-shipping`) + `phpstan.neon.dist` (level 6)
- [x] `jnt-weight-shipping.php`: plugin header (Requires PHP 8.1, Requires Plugins: woocommerce, WC tested up to, `Update URI` ke laman Penxel Studio, License GPL-2.0-or-later), guard `ABSPATH`, load autoloader
- [x] Isytihar `FeaturesUtil::declare_compatibility('custom_order_tables')` dan `('cart_checkout_blocks')` dalam hook `before_woocommerce_init`
- [x] ~~Site baru `weight-shipping.test`~~ → guna bench sedia ada `wptester.test` (WP 7.1, WC 11.2); plugin di-symlink ke `wp-content/plugins/jnt-weight-shipping`
- [x] Produk contoh 0.3 / 1.2 / 4.8 / 9.9 / 25kg + produk sedia ada tanpa berat, melalui `bin/dev-setup.php` (idempotent; juga tukar unit berat bench ke kg)
- [x] GitHub Actions `.github/workflows/ci.yml`: lint PHP 8.1–8.4, PHPCS + PHPStan + Pest (PHP 8.2 / 8.4), JS parity. *Remote: github.com/penxelstudio/jntweightshipping.*

**Milestone:** Plugin kosong aktif tanpa ralat di Herd; CI hijau.

---

## Phase 1 — MVP: Enjin Kiraan + Method Asas (Week 1–2)

*Admin boleh tambah method pada zon, isi table, dan checkout papar harga yang tepat untuk sebarang berat.*

### 1.1 Domain (PHP tulen, test-first)
- [x] `src/Domain/Rounding.php`: enum `Ceil | Round | None` dengan `units(int $excess_grams, int $step_grams)` (integer, tiada float)
- [x] `src/Domain/RateRow.php`: `upto_grams (int)`, `price_cents (int)` (+ `Money` dan `Weight` helper)
- [x] `src/Domain/ExcessRule.php`: `stepGrams (int > 0)`, `rate`, `Rounding`
- [x] `src/Domain/RateTable.php`: `fromArray()` / `toArray()` / `fromJson()` / `toJson()`, validation (menaik ketat, harga ≥ 0, ≥ 1 row), lontar `InvalidRateTable` dengan kod ralat per row (diterjemah di lapisan admin)
- [x] `src/Domain/RateCalculator.php`: `quote(int $grams, RateTable $t): ?Quote`
- [x] `src/Domain/Quote.php`: `cost`, `matchedRowIndex`, `excessUnits` (untuk preview & debug)
- [x] Fixture `tests/Fixtures/jnt-2026.json` (20 row × 4 zon + sampel excess); dikongsi oleh test PHP dan JS
- [x] Pest: `it('matches the J&T sheet for every row in every zone')` (80 kes) + 80 kes "1 gram melepasi sempadan"
- [x] Pest: sempadan 0g, 1g, 500g, 501g, 10000g, 10001g, 10500g, 10501g, 12300g, 50000g
- [x] Pest: `it('returns null when weight exceeds table and no excess rule')`
- [x] Pest: rounding `ceil` vs `round` vs `none` untuk 10.3kg

### 1.2 Shipping Method
- [x] `src/ShippingMethod.php`: `id = jnt_weight_shipping`, `supports = ['shipping-zones', 'instance-settings']`. Tanpa modal: setting dibuka di halaman sendiri sebab editor perlukan ruang
- [x] `instance_form_fields`: `title`, `tax_status`, `rate_table` (custom type)
- [x] `src/Support/WeightResolver.php`: Σ berat × qty via `wc_get_weight($w, 'g')`, abaikan item `! needs_shipping()`
- [x] `calculate_shipping($package)`: resolve → quote → `add_rate()`; tiada rate jika `null`
- [x] `src/Plugin.php`: daftar method via filter `woocommerce_shipping_methods`

### 1.3 Admin Field Asas
- [x] `src/Admin/RateTableField.php` (trait): `generate_jnt_rate_table_html()`; editor 2 column (Sehingga kg | Harga RM) + Tambah/Buang row dibina oleh `assets/js/editor.js`
- [x] Ayat excess: "Lebih dari **{last.upto}** kg, tambah RM [__] setiap [__] kg" + dropdown rounding
- [x] `validate_jnt_rate_table_field()`: decode JSON, `RateTable` validation, lontar exception dengan mesej per row (WooCommerce papar ralat dan kekalkan table lama)
- [x] `assets/js/editor.js` + `assets/js/calculator.js` (vanilla, tiada build): repeater, serialize ke hidden input JSON; enqueue hanya pada halaman instance method ini
- [x] Semua string melalui `__()` / `esc_html__()` dengan text domain

### 1.4 Setup Zon & Verifikasi
- [x] Cipta 4 zon di bench: Klang Valley (postcode range) → Sabah & Labuan → Sarawak → Malaysia (fallback Semenanjung), melalui `bin/dev-setup.php`
- [x] Isi table J&T untuk setiap zon (dari preset)
- [x] Verifikasi **Blocks**: Store API + Cart Block, 4 zon (KL RM32, Penang RM60, Sabah RM303, Sarawak RM301 untuk 25kg)
- [x] Verifikasi enjin cart WooCommerce (`WC()->cart->calculate_totals()`, laluan yang sama untuk checkout Classic): 25kg + 2 × 1.2kg ke Penang = RM66
- [x] Checkout penuh sampai order dalam browser: **Blocks** order #131 (29.8kg → Sarawak RM361, tukar ke Penang dikemas kini secara langsung ke RM70, order disimpan dengan meta `_jnt_weight_grams=29800`) dan **Classic** shortcode order #133 (9.9kg → Penang RM30). Checkout WooCommerce bench berada di `/checkout-2/`
- [x] Integration test `tests/Integration/run.php` (wp eval-file pada bench, bukan wp-env): 38 semakan meliputi zon, harga, setting berat, filter dan simpan setting

### MVP Definition of Done
> Admin isi table 20 row + 1 baris excess untuk setiap zon, dan pelanggan nampak harga J&T yang tepat di checkout untuk sebarang berat, termasuk 37kg.

---

## Phase 2 — UX Admin & Production Ready (Week 2–3) → v1.0

*Setup zon dalam < 5 minit, dan tiada order yang terlepas dengan berat RM0.*

### 2.1 Input Pantas
- [x] `src/Support/SpreadsheetParser.php`: terima teks tab/comma-separated; parse `0.00-0.50` → ambil upper bound, `RM12.00` → `12.00`, abaikan header & baris `ABOVE`
- [x] Pest: parser dengan paste sebenar dari Google Sheets (column B + D, B + E, dll.)
- [x] Modal "Paste dari spreadsheet" dalam admin field → isi repeater; endpoint AJAX dengan nonce + `manage_woocommerce`
- [x] `data/presets.php` + `src/Admin/Presets.php`: preset J&T (Klang Valley, Semenanjung, Sarawak, Sabah) bertarikh `2026-12`; filter `jnt_weight_shipping_presets`
- [x] Kemas kini preset ke price list J&T 251008 (dari Selangor, termasuk SST, hingga 30kg): Klang Valley, Semenanjung, Sabah/Sarawak/Labuan, Langkawi & Pangkor (1.0.1)
- [x] Butang "Load preset" (dropdown zon) dengan confirm sebelum overwrite

### 2.2 Live Preview
- [x] Panel preview: input berat (kg) → harga + breakdown ("Row 20: RM30 + 3 × RM2 = RM36")
- [x] Kiraan preview dalam JS mirror `RateCalculator` (gram integer); test parity dengan dataset fixture yang sama (export JSON)

### 2.3 Pelarasan Berat
- [x] Setting instance: `default_item_weight` (kg), `packaging_weight` (kg), `max_weight` (kg, kosong = tiada had)
- [x] `WeightResolver` guna default untuk item tanpa berat; tambah packaging sekali per pakej
- [x] Sorok method bila melebihi `max_weight`
- [x] Admin notice (dismissible): "X produk tiada berat" + link ke senarai produk ditapis (produk simple sahaja; variable dilangkau)
- [x] Filter `jnt_weight_shipping_package_grams` dan `jnt_weight_shipping_cost`

### 2.4 Polish & Release
- [x] Terjemahan `languages/jnt-weight-shipping-ms_MY.po/.mo`
- [x] `uninstall.php`: buang option `woocommerce_jnt_weight_shipping_*_settings`
- [x] `README.md` dengan panduan setup zon, senarai postcode Klang Valley, dan notis "bukan produk rasmi J&T Express"
- [x] Script build zip: `composer install --no-dev -o` + exclude tests/dev files; jana `update.json` (version, download_url, requires, tested, changelog)

### 2.5 Pengedaran di Laman Penxel Studio
- [x] Pasang `yahnis-elsts/plugin-update-checker` v6 (namespace berversi `v6p0`, jadi tak perlu scoping), baca GitHub Releases (zip release sahaja) sejak 1.0.1; dimatikan pada environment `local`
- [ ] Halaman produk di laman Penxel Studio: penerangan, screenshot, panduan setup, butang muat turun zip *(live di penxelstudio.com/solutions/jt-weight-shipping: penerangan, features, FAQ, docs, v1.0.0 dari GitHub. Belum: screenshot dan cover)*
- [ ] ~~Hos `update.json` pada penxelstudio.com~~ Diganti: update dibaca terus dari GitHub Releases (1.0.1). *v1.0.1 di-release. Belum: uji update sebenar dari 1.0.1 ke versi seterusnya*
- [x] Salinan zip sebagai GitHub Release (backup jika laman down): github.com/penxelstudio/jntweightshipping/releases/tag/v1.0.0
- [x] Test aliran update: feed tempatan v1.0.1 → updater kesan versi baru + maklumat View details. *Muat turun dan pasang update belum diuji (perlu zip sebenar dihoskan)*
- [x] Test install bersih dari zip release pada bench (38 integration test lulus) + uninstall bersih
- [ ] Install pada staging/production kedai dan buang plugin table rate lama
- [x] `CHANGELOG.md` untuk 1.0.0
- [x] Commit + tag `v1.0.0` (push ke github.com/penxelstudio/jntweightshipping)

**Milestone:** v1.0.0 live pada kedai production dan boleh dimuat turun percuma dari laman Penxel Studio, dengan update automatik berfungsi.

---

## Phase 3 — Pilihan Komersial (Week 4) → v1.1

*Ciri yang biasa diminta kedai tanpa perlu plugin tambahan.*

- [ ] Setting `free_shipping_min_subtotal` (RM): rate jadi RM0 + label "(Percuma)" bila subtotal ≥ nilai (sebelum/selepas kupon, pilihan)
- [ ] Setting `handling_fee` (RM tetap) ditambah pada setiap rate
- [ ] Paparan anggaran berat di cart (optional, filter on/off)
- [ ] Pest + integration test untuk kedua-dua ciri

**Milestone:** v1.1.0.

---

## Phase 4 — Lanjutan (Month 2) → v1.2

*Ketepatan untuk barang besar dan konfigurasi mudah dipindahkan antara site.*

- [ ] Volumetric weight: `P × L × T / divisor` (default 6000), guna max(sebenar, volumetric); toggle per instance
- [ ] Import/export konfigurasi semua instance dalam JSON (WP-CLI: `wp jnt-shipping export|import`)
- [ ] E2E automasi Playwright: checkout Classic + Blocks untuk 4 zon
- [ ] Audit keselamatan (`/soc-analyst`) + Plugin Check (`wp plugin check`)
- [ ] Preset kurier lain (Pos Laju, Ninja Van, DHL eCommerce)

**Milestone:** v1.2.0 diterbitkan melalui updater.

---

## MVP Scope

### In ✅
- Shipping method pada WooCommerce Shipping Zones
- Rate table 2 column ("sehingga kg" + harga)
- Excess rule: RM X setiap Y kg, rounding ceil/round/none
- Kiraan berat dalam gram integer (tiada gap sempadan, tiada isu float)
- Sorok method bila melebihi table tanpa excess rule
- Validation table + mesej ralat
- Serasi Classic + Blocks checkout, HPOS
- Header `Update URI` (elak ditimpa plugin WordPress.org)
- Unit test 80 kes J&T + kes sempadan

### Out ❌ (v1.0+)
- Paste dari spreadsheet & preset J&T (v1.0)
- Live preview calculator (v1.0)
- Default weight, packaging weight, max weight (v1.0)
- Self-hosted updater + halaman muat turun di laman Penxel Studio (v1.0)
- Free shipping threshold, handling fee (v1.1)
- Volumetric weight, import/export, E2E automasi (v1.2)
- Integrasi API J&T (booking, tracking, AWB): bukan dalam skop
- Penghantaran ke repo WordPress.org: bukan dalam skop

---

## Dependency Map

```
Phase 0 (Foundation)
  └── Phase 1 (MVP)
        ├── 1.1 Domain ──► 1.2 Shipping Method ──► 1.4 Verifikasi
        │        └──────► 1.3 Admin Field ───────┘
        └── Phase 2 (v1.0)
              ├── 2.1 Input Pantas   ┐
              ├── 2.2 Live Preview   ├── boleh selari
              ├── 2.3 Pelarasan Berat┘
              ├── 2.4 Release (tunggu 2.1–2.3)
              └── 2.5 Pengedaran (selari dengan 2.4)
                    ├── Phase 3 (v1.1) ┐ boleh selari
                    └── Phase 4 (v1.2) ┘
```

---

## Tech Debt / Future

- Logik kiraan JS (preview) duplikasi PHP: pertimbang endpoint REST preview jika parity susah dijaga
- `RateCalculator` boleh diekstrak jadi package Composer berasingan untuk projek Laravel (contoh sistem order tanpa WooCommerce)
- Multi-package (split shipment ikut vendor/gudang) belum disokong: satu pakej = satu kiraan
- Kadar berbeza ikut shipping class (contoh baja cecair vs pepejal): tangguh sehingga ada keperluan sebenar

---

## Quick Reference

| Command | Purpose |
|---|---|
| `composer install` | Pasang dependency dev |
| `./vendor/bin/pest` | Run test suite |
| `npm test` | JS preview parity tests |
| `./vendor/bin/pest --coverage` | Test dengan coverage |
| `./vendor/bin/phpcs` | Semak WordPress Coding Standards |
| `./vendor/bin/phpcbf` | Auto-fix isu coding standard |
| `./vendor/bin/phpstan analyse` | Static analysis |
| `wp eval-file bin/dev-setup.php` | Setup zon + produk test pada bench (jalan dari `~/Herd/wptester`) |
| `wp eval-file tests/Integration/run.php` | Integration test dalam WordPress sebenar |
| `wp plugin check jnt-weight-shipping` | Plugin Check sebelum release |
| `composer build` | Hasilkan zip production (lampir pada GitHub Release) |
