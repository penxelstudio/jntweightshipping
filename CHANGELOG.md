# Changelog

All notable changes to J&T Weight Shipping. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [Semantic Versioning](https://semver.org/).

## [1.0.1] - 2026-12-13

### Changed
- Updates now come from the plugin's GitHub Releases, the same place the penxelstudio.com download serves the zip from. Only the attached build zip is installed, never GitHub's source archive.
- The `jnt_weight_shipping_update_url` filter now takes a GitHub repository URL instead of an `update.json` URL.

### Fixed
- 1.0.0 pointed at an `update.json` address that was never published, so it could not find updates. Sites on 1.0.0 need to install 1.0.1 once by hand; later versions arrive in WP Admin.

## [1.0.0] - 2026-12-13

### Added
- Shipping method for WooCommerce shipping zones that prices by total cart weight.
- Two-column rate table ("up to kg", price) with no gaps between rows.
- Excess rule for weight above the table, e.g. RM2 per kg or RM6 per 0.5kg, charging a full, rounded or pro-rata step.
- J&T Express Malaysia presets (Klang Valley, Peninsular, Sarawak, Sabah), December 2026 rates.
- Paste from Google Sheets or Excel, with a choice of price column.
- Live price preview with a row and excess breakdown.
- Default weight for products without one, packaging weight, and maximum weight.
- Notice on the shipping screens listing products that have no weight.
- Filters `jnt_weight_shipping_package_grams`, `jnt_weight_shipping_cost`, `jnt_weight_shipping_presets` and `jnt_weight_shipping_update_url`.
- Malay (ms_MY) translation.
- Compatible with Cart and Checkout blocks and HPOS.
