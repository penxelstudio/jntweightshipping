# PRD — J&T Weight Shipping for WooCommerce

> Plugin WooCommerce untuk kira kos penghantaran ikut berat, berasaskan table kadar kurier (J&T Express sebagai rujukan pertama): satu table asas + satu formula "excess" untuk berat melebihi had.

| | |
|---|---|
| **Status** | v1.0.0 dibina (Phase 0–2 siap; lihat ROADMAP.md) |
| **Tarikh** | 13 Disember 2026 |
| **Pemilik** | Penxel Studio |
| **Nama plugin** | J&T Weight Shipping (slug: `jnt-weight-shipping`) |
| **Lesen & harga** | Percuma, GPL-2.0-or-later |
| **Pengedaran** | Muat turun dari laman web Penxel Studio sahaja (tidak dihantar ke repo WordPress.org) |
| **Platform** | WordPress + WooCommerce |

---

## 1. Latar Belakang & Masalah

Kedai WooCommerce (contoh: kedai crops & fertilizer) guna kadar J&T Express yang berbeza ikut **zon** (Klang Valley, Semenanjung, Sarawak, Sabah) dan **berat** (setiap 0.5kg sehingga 10kg). Bila lebih 10kg, kadar ditukar ke formula tetap, contoh *RM2.00 per kg* (Semenanjung) atau *RM6.00 per 0.5kg* (Sabah/Sarawak).

Plugin "table rate" yang ada sekarang menganggap setiap julat berat sebagai satu rule berasingan. Kesannya:

1. **Tak ada formula excess.** Untuk berat lebih 10kg, admin kena tambah row satu-satu (10–11kg, 11–12kg, …) dan tetap ada had atas. Order 37kg terlepas atau tersalah kira.
2. **Input menyusahkan.** Setiap row perlu dropdown "When", field "from", field "to" dan harga, sedangkan data asal cuma 2 column.
3. **Masalah sempadan.** Julat `0.00–0.50` dan `0.51–1.00` tinggalkan gap (0.505kg?). Plugin lama terpaksa guna `6.001` sebagai workaround.
4. **Isu floating point** pada perbandingan berat perpuluhan.

## 2. Matlamat

| # | Matlamat | Ukuran kejayaan |
|---|---|---|
| G1 | Kira kos penghantaran **tepat** untuk sebarang berat, termasuk >10kg | 100% padan dengan table J&T untuk semua 20 row + sampel excess (lulus test suite) |
| G2 | Setup zon baru **dalam masa < 5 minit** | Admin paste 2 column dari Google Sheets, isi 1 baris excess, siap |
| G3 | Tiada gap atau overlap pada sempadan berat | Model "sehingga X kg" sahaja; test sempadan lulus |
| G4 | Serasi dengan WooCommerce moden | Jalan pada Classic Checkout **dan** Cart/Checkout Blocks; HPOS compatible |

### Bukan Matlamat (Non-goals)

- Integrasi API J&T (booking, tracking, cetak AWB). Plugin ni hanya **kira harga** di checkout.
- Bina sistem zon sendiri. Kita guna WooCommerce Shipping Zones yang sedia ada.
- Live rate dari API kurier.

## 3. Pengguna Sasaran

| Persona | Keperluan |
|---|---|
| **Pemilik kedai (admin)** | Masukkan kadar kurier dengan mudah, ubah bila kurier naik harga, yakin harga betul |
| **Pelanggan (shopper)** | Nampak kos penghantaran yang tepat dan konsisten di cart/checkout |
| **Developer (Penxel)** | Kod yang boleh di-test, senang diselenggara, satu tempat untuk keluarkan update kepada semua pengguna |

## 4. User Stories

| ID | Sebagai… | Saya mahu… | Supaya… |
|---|---|---|---|
| US-01 | admin | tambah method "J&T Weight Shipping" pada mana-mana shipping zone | setiap zon ada kadar sendiri |
| US-02 | admin | isi table 2 column (Sehingga kg, Harga RM) | input sama macam spreadsheet kurier |
| US-03 | admin | tetapkan "lebih dari had, tambah RM X setiap Y kg" | berat tanpa had dikira automatik |
| US-04 | admin | paste terus dari Google Sheets / Excel | tak perlu taip 20 row secara manual |
| US-05 | admin | taip berat dan nampak harga serta-merta (preview) | sahkan table betul sebelum save |
| US-06 | admin | dapat amaran bila table tak sah (tak menaik, kosong, negatif) | elak salah harga di checkout |
| US-07 | admin | tetapkan berat default untuk produk tanpa berat | order tak jadi RM0 secara senyap |
| US-08 | admin | tambah berat packaging setiap order | kos lebih realistik |
| US-09 | admin | load preset kadar J&T dengan satu klik | setup pantas untuk kedai baru |
| US-10 | shopper | nampak kos penghantaran yang tepat ikut alamat saya | tiada caj tambahan mengejut |
| US-11 | admin | set had berat maksimum | method disorok untuk order yang terlalu berat |
| US-12 | admin | tetapkan free shipping bila subtotal ≥ RM X (optional) | promosi tanpa plugin lain |

## 5. Keperluan Fungsian (Functional Requirements)

### 5.1 Shipping Method

| ID | Keperluan | Keutamaan |
|---|---|---|
| FR-01 | Daftar shipping method `jnt_weight_shipping` (`extends WC_Shipping_Method`) dengan sokongan `shipping-zones` dan `instance-settings` | Must |
| FR-02 | Setiap instance (per zon) ada setting: Title, Tax status, Rate table, Excess rule | Must |
| FR-03 | Kira jumlah berat pakej = Σ (berat produk × kuantiti), tukar ke **gram (integer)** guna `wc_get_weight()` | Must |
| FR-04 | Produk virtual / tanpa keperluan shipping tidak dikira | Must |
| FR-05 | Hantar satu rate melalui `add_rate()` dengan label = Title instance | Must |
| FR-06 | Serasi dengan Cart/Checkout Blocks (tiada kod khas, guna API shipping standard) | Must |
| FR-07 | Isytihar keserasian HPOS (`custom_order_tables`) dan Cart/Checkout Blocks | Must |

### 5.2 Model Kadar (Rate Table)

| ID | Keperluan | Keutamaan |
|---|---|---|
| FR-10 | Table terdiri daripada row `{ upto_kg, price }`, disusun menaik ikut `upto_kg` | Must |
| FR-11 | Lookup: harga = row **pertama** di mana `berat ≤ upto`. Tiada field "from", jadi tiada gap | Must |
| FR-12 | Excess rule: `{ step_kg, rate, rounding }`. Had `after` = `upto` row terakhir (auto, tak perlu input) | Must |
| FR-13 | Formula excess: `harga_row_terakhir + units × rate`, di mana `units = round_fn((berat − after) / step)` | Must |
| FR-14 | Mod rounding: `ceil` (default, standard kurier), `round`, `none` (pro-rata) | Should |
| FR-15 | Jika berat > had dan tiada excess rule → method **tidak dipaparkan** (bukan RM0) | Must |
| FR-16 | Berat 0 (atau semua produk tiada berat dan tiada default) → guna row pertama | Must |
| FR-17 | Harga dibundarkan ke 2 tempat perpuluhan | Must |

**Contoh kiraan (12.3kg):**

| Zon | Row terakhir (10kg) | Excess | Units | Harga |
|---|---|---|---|---|
| Klang Valley | RM17 | RM1 / 1kg | ceil(2.3) = 3 | **RM20.00** |
| Semenanjung | RM30 | RM2 / 1kg | ceil(2.3) = 3 | **RM36.00** |
| Sarawak | RM121 | RM6 / 0.5kg | ceil(4.6) = 5 | **RM151.00** |
| Sabah | RM123 | RM6 / 0.5kg | ceil(4.6) = 5 | **RM153.00** |

### 5.3 Pelarasan Berat

| ID | Keperluan | Keutamaan |
|---|---|---|
| FR-20 | Setting **berat default per item** (kg) untuk produk tanpa berat | Should |
| FR-21 | Setting **berat packaging** (kg) ditambah sekali per pakej | Should |
| FR-22 | Setting **had berat maksimum**: jika melebihi, method disorok | Could |
| FR-23 | **Volumetric weight**: `P × L × T / divisor` (default 6000), guna nilai lebih besar | Could (v1.2) |

### 5.4 Admin UX

| ID | Keperluan | Keutamaan |
|---|---|---|
| FR-30 | Custom field type `rate_table`: repeater 2 column (Sehingga kg, Harga RM), butang tambah/buang row | Must |
| FR-31 | Ayat excess dalam bentuk natural: *"Lebih dari **10** kg, tambah RM [__] setiap [__] kg"* (nilai 10 auto dari row terakhir) | Must |
| FR-32 | **Paste from spreadsheet**: textarea/modal terima data tab-separated; parse `0.00-0.50`, `RM12.00`, `12` | Should |
| FR-33 | **Live preview calculator**: input berat → paparkan harga + breakdown (row/excess) | Should |
| FR-34 | Validation semasa save: `upto` menaik ketat, harga ≥ 0, minimum 1 row, step > 0 | Must |
| FR-35 | Mesej ralat yang jelas dalam BM/EN (i18n-ready) | Must |
| FR-36 | **Preset J&T** (4 zon): butang "Load preset" isi table + excess untuk zon dipilih | Could |
| FR-37 | Import/export konfigurasi zon dalam JSON | Could (v1.2) |

### 5.5 Pilihan Tambahan

| ID | Keperluan | Keutamaan |
|---|---|---|
| FR-40 | Free shipping jika subtotal ≥ RM X (per instance) | Could |
| FR-41 | Handling fee tetap (RM) ditambah pada setiap rate | Could |
| FR-42 | Filter hook `jnt_weight_shipping_cost` untuk developer ubah harga akhir | Should |

### 5.6 Pengedaran & Kemas Kini

| ID | Keperluan | Keutamaan |
|---|---|---|
| FR-50 | Header `Update URI` menunjuk ke laman Penxel Studio, supaya WordPress tidak sekali-kali menimpa plugin ini dengan plugin lain bernama sama dari WordPress.org | Must |
| FR-51 | Kemas kini automatik dari laman Penxel Studio: plugin semak fail JSON metadata (versi, URL zip, changelog) melalui library `yahnis-elsts/plugin-update-checker` (MIT) | Should |
| FR-52 | Halaman "View details" dalam WP Admin papar changelog dan keperluan (PHP/WP/WC) dari metadata JSON yang sama | Could |
| FR-53 | Notis dalam README dan halaman plugin: "Plugin bebas, bukan produk rasmi J&T Express" | Must |

## 6. Keperluan Bukan Fungsian (NFR)

| ID | Keperluan |
|---|---|
| NFR-01 | **Ketepatan:** semua perbandingan berat dalam gram integer; tiada perbandingan float |
| NFR-02 | **Prestasi:** kiraan O(n) pada bilangan row (n ≤ 100); < 1ms per pakej |
| NFR-03 | **Keserasian:** PHP 8.1+, WordPress 6.5+, WooCommerce 9.0+ (diuji pada WordPress 7.1, WooCommerce 11.2, PHP 8.4) |
| NFR-04 | **Keselamatan:** semua input disanitize (`wc_format_decimal`, `absint`), output di-escape, nonce/capability ikut WC settings API |
| NFR-05 | **Kualiti kod:** WordPress Coding Standards (PHPCS), PHPStan level 6+ dengan WP/WC stubs |
| NFR-06 | **Testability:** `RateCalculator` ialah PHP tulen tanpa dependency WordPress, unit test coverage ≥ 95% |
| NFR-07 | **i18n:** semua string guna text domain `jnt-weight-shipping`; terjemahan `ms_MY` disediakan |
| NFR-08 | **Uninstall bersih:** `uninstall.php` buang option instance plugin |
| NFR-09 | **Aksesibiliti admin:** label untuk setiap input, boleh guna keyboard, fokus jelas |
| NFR-10 | **Pakej release:** zip production tanpa fail dev (tests, composer dev deps, config CI); fail metadata update dijana automatik semasa build |

## 7. Architecture

### 7.1 Keputusan Utama

| Keputusan | Pilihan | Sebab |
|---|---|---|
| Zon | **WooCommerce Shipping Zones** native | Sudah support postcode range (`40000...48300`), state, negara. Tak perlu reinvent |
| Jenis plugin | Shipping Method (`WC_Shipping_Method`) | Automatik jalan dengan Classic + Blocks checkout |
| Storan | Instance settings (option `woocommerce_jnt_weight_shipping_{id}_settings`), rate table sebagai JSON | Ikut cara WooCommerce, tiada table DB custom |
| Logik kira | Class PHP tulen `RateCalculator` | Boleh di-unit-test tanpa WordPress |
| Admin JS | Vanilla JS (tiada build step) | Ringan, kurang dependency; cukup untuk repeater + preview |
| Halaman setting | Halaman sendiri (tanpa `instance-settings-modal`) | Editor table perlukan lebih ruang daripada modal zon |
| Autoload | Composer PSR-4 (`Penxel\JntWeightShipping\`) | Struktur moden, senang test |

### 7.2 Struktur Fail

```
jnt-weight-shipping/
├── jnt-weight-shipping.php      # header, bootstrap, compat declarations
├── uninstall.php
├── composer.json
├── src/
│   ├── Plugin.php                  # register hooks & method
│   ├── ShippingMethod.php          # extends WC_Shipping_Method
│   ├── Domain/
│   │   ├── RateTable.php           # value object + validation
│   │   ├── RateRow.php
│   │   ├── ExcessRule.php
│   │   ├── Rounding.php            # enum: Ceil | Round | None
│   │   └── RateCalculator.php      # pure: grams → Quote
│   ├── Support/
│   │   ├── WeightResolver.php      # package → grams (default, packaging, volumetric)
│   │   └── SpreadsheetParser.php   # paste text → rows
│   └── Admin/
│       ├── RateTableField.php      # generate_rate_table_html / validate
│       └── Presets.php             # J&T preset data
├── assets/
│   ├── admin.js
│   └── admin.css
├── languages/
└── tests/
    ├── Unit/                       # Pest, tanpa WP
    └── Integration/                # wp eval-file pada bench wptester (WooCommerce sebenar)
```

### 7.3 Aliran Kiraan

```
WC Cart → calculate_shipping($package)
   │
   ├─ WeightResolver::grams($package, settings)
   │     Σ(weight × qty) → gram, + default weight, + packaging, (volumetric)
   │
   ├─ RateTable::fromJson(settings['rate_table'])
   │
   ├─ RateCalculator::quote($grams, $table) → Quote { cost, matched_row?, excess_units }
   │     ├─ grams ≤ last.upto → harga row pertama yang padan
   │     ├─ grams > last.upto && excess → last.price + units × rate
   │     └─ grams > last.upto && !excess → null (method disorok)
   │
   └─ apply_filters('jnt_weight_shipping_cost', $cost, $package, $this)
         → add_rate()
```

### 7.4 Model Data (JSON dalam instance setting)

```json
{
  "rows": [
    { "upto": 500,   "price": "12.00" },
    { "upto": 1000,  "price": "12.00" },
    { "upto": 10000, "price": "30.00" }
  ],
  "excess": { "step": 1000, "rate": "2.00", "rounding": "ceil" }
}
```

Berat disimpan dalam **gram**; UI paparkan dalam kg.

## 8. Konfigurasi Rujukan (J&T)

Sumber: price list J&T 251008, dari Selangor, termasuk SST, berkuat kuasa 8 Oktober 2025. Contoh kiraan di 5.2 guna helaian kadar lama.

| Zon WooCommerce | Kawasan | Harga ≤5kg | Harga @10kg | Harga @30kg |
|---|---|---|---|---|
| Klang Valley | Postcode KL, Selangor (Lembah Klang), Putrajaya | RM6.99 | RM18.02 | RM39.22 |
| Langkawi & Pangkor | Postcode 07000–07999, 32300 | RM10.60–RM23.32 | RM33.92 | RM55.12 |
| Malaysia Timur | State: Sabah, Sarawak, Labuan | RM10.34–RM57.24 | RM100.70 | RM296.80 |
| Semenanjung | Malaysia (fallback zone) | RM6.99 | RM31.80 | RM53.00 |

Tiada kadar rasmi melebihi 30kg. Preset sambung kenaikan row terakhir: RM1.06/kg, atau RM10.60/kg untuk Malaysia Timur (anggaran, perlu disahkan dengan J&T).

Susunan zon: **Klang Valley → Langkawi & Pangkor → Malaysia Timur → Semenanjung**. Zon spesifik mesti di atas zon umum.

## 9. Strategi Testing

| Lapisan | Alat | Skop |
|---|---|---|
| Unit | Pest | `RateCalculator`, `RateTable` validation, `SpreadsheetParser`, `WeightResolver` |
| Integration | `wp eval-file tests/Integration/run.php` pada bench wptester | Method didaftar, zon dipadankan, harga, setting berat, filter, simpan setting |
| E2E (manual → automasi v1.2) | Checkout pada site Herd tempatan | Classic + Blocks checkout, 4 zon |

**Kes sempadan wajib:** 0g, 1g, 500g, 501g, 9999g, 10000g, 10001g, 10500g, 10501g, 12300g, 50000g; dan **semua 20 row × 4 zon** dari spreadsheet J&T sebagai data fixture (80 kes).

## 10. Risiko & Mitigasi

| Risiko | Kesan | Mitigasi |
|---|---|---|
| Berat produk tak diisi oleh admin | Harga terlalu rendah | Default weight + amaran admin notice senarai produk tanpa berat |
| Senarai postcode Klang Valley tak tepat | Pelanggan salah zon | Sahkan dengan list rasmi J&T; dokumentasikan dalam README |
| Kurier ubah kadar | Table lapuk | Preset bertarikh + import/export JSON untuk update pantas |
| Plugin shipping lain bertembung | Rate berganda | Dokumen: buang/disable plugin table rate lama |
| Tiada update automatik dari WordPress.org | Pengguna terlepas bug fix | Self-hosted updater (FR-51) dari laman Penxel Studio |
| Nama "J&T" dalam nama plugin (trademark) | Disalah anggap produk rasmi | Notis "bukan produk rasmi" (FR-53); tiada logo J&T; nama dagangan hanya merujuk kadar |
| Laman Penxel Studio down | Update / download gagal | Updater gagal secara senyap (tiada ralat di admin); zip turut disimpan sebagai GitHub Release |

## 11. Soalan Terbuka

| # | Soalan | Andaian semasa |
|---|---|---|
| Q1 | Pembundaran excess: ceil atau pro-rata? | **Ceil** (standard J&T) |
| Q2 | Perlukan volumetric weight? | Tangguh ke v1.2 |
| ~~Q3~~ | ~~Untuk site sendiri sahaja, atau nak diagih?~~ | **Diputuskan:** percuma, muat turun dari laman Penxel Studio, tidak dihantar ke WordPress.org |
| Q4 | Senarai postcode Klang Valley rasmi dari J&T? | Guna range umum, sahkan kemudian |
| Q5 | Labuan masuk zon Sabah? | Ya, perlu disahkan |

## 12. Release Plan

| Versi | Kandungan |
|---|---|
| **v0.1 (MVP)** | FR-01→FR-17, FR-30, FR-31, FR-34, FR-35: kiraan tepat + table asas |
| **v1.0** | + FR-20→FR-22, FR-32, FR-33, FR-36, FR-42, FR-50→FR-53: UX penuh, updater, release awam percuma di laman Penxel Studio |
| **v1.1** | + FR-40, FR-41: free shipping, handling fee |
| **v1.2** | + FR-23, FR-37: volumetric, import/export, E2E automasi |

Lihat [ROADMAP.md](ROADMAP.md) untuk pecahan tugasan setiap fasa.
