# J&T Weight Shipping for WooCommerce

Charge shipping by cart weight from a courier rate table, plus one simple rule for anything heavier, such as "above 10kg, add RM2 per kg". The plugin comes with J&T Express Malaysia presets.

> **Not an official J&T Express product.** This is an independent plugin by Penxel Studio. "J&T Express" is a trademark of its owner and is used here only to describe the rates the plugin can be set up with.

- **Free**, GPL-2.0-or-later. Download it from [penxelstudio.com](https://penxelstudio.com/solutions/jt-weight-shipping). Updates arrive in WP Admin like any other plugin, read from this repo's GitHub Releases.
- **Requires:** WordPress 6.5+, WooCommerce 9.0+, PHP 8.1+.
- Works with the Cart and Checkout blocks and with the classic shortcode checkout. HPOS compatible.

## Why

Most "table rate" plugins need a separate rule for every weight band. To charge for 37kg you would need rows for 11kg, 12kg, 13kg and so on, and there is always a gap somewhere. This plugin stores the courier sheet the way it is written: the rows, then one rule for everything above the last one. With a table that ends at 10kg for RM30, plus RM2 per kg above it:

```
12.3kg = RM30 (10kg row) + ceil(2.3 / 1kg) × RM2 = RM36
```

## Setup (about 5 minutes)

1. Install and activate the plugin (Plugins → Add New → Upload Plugin, then choose the zip).
2. Go to **WooCommerce → Settings → Shipping** and create zones in this order. More specific zones must sit above the general ones:

   | Order | Zone | Region | Preset |
   |---|---|---|---|
   | 1 | Klang Valley | Malaysia + postcodes below | Klang Valley |
   | 2 | Langkawi & Pangkor | Malaysia + postcodes `07000...07999` and `32300` | Langkawi & Pangkor |
   | 3 | East Malaysia | Malaysia — Sabah, Sarawak and Labuan | Sabah, Sarawak & Labuan |
   | 4 | Malaysia | Malaysia (everything else) | Semenanjung Malaysia |

3. In each zone, click **Add shipping method → J&T Weight Shipping**, then **Edit**.
4. Choose the matching **preset** and click **Load preset**. You can also click **Paste from spreadsheet** and paste the weight column plus price columns straight from Google Sheets.
5. Type a weight in **Try a weight** to check the price, then **Save changes**.

### About the J&T presets

The presets follow the J&T Express parcel price list **251008**, effective 8 October 2025, for parcels sent **from Selangor**.

- **Prices include SST.** If your store charges tax on shipping, set the method's **Tax status** to **None** so tax is not added twice.
- **The list ends at 30kg.** Above that the presets carry on the list's last step: RM1.06 per kg, or RM10.60 per kg for Sabah, Sarawak and Labuan. This is an estimate, not a J&T rate. Confirm it with J&T, then change it under **Charge for weight above the table**, or turn it off to hide the method above 30kg.
- **J&T charges actual or volumetric weight, whichever is higher.** This plugin uses actual weight only.
- **Updating the plugin does not change saved tables.** To move to new rates, open each zone's method, load the preset again and save.

### Klang Valley postcodes

Enter these in the zone's "Limit to specific ZIP/postcodes" box, one per line:

```
40000...48300
50000...60000
62000...62988
63000...64000
68000...68100
```

These ranges cover Kuala Lumpur, Putrajaya, Cyberjaya and the Klang Valley parts of Selangor. Check them against your courier's own coverage list, because courier zones do not always follow postcode boundaries.

## Settings

| Setting | What it does |
|---|---|
| Title | Name shown at checkout. |
| Rate table | Rows of "up to X kg costs RM Y". A weight goes to the first row it fits under. |
| Charge for weight above the table | Above the last row: add RM X for every Y kg. Partial steps are charged in full by default, like couriers do. You can also round to the nearest step or charge pro-rata. Without this rule, heavier packages are not offered this method. |
| Default item weight | Used for products with no weight. If left empty, those products count as 0kg. |
| Packaging weight | Added once per package. |
| Maximum weight | Hides the method above this weight. |

If any physical product has no weight, a notice on the shipping screens shows how many, with a link to the list.

## For developers

```php
// Add a RM1.50 handling fee.
add_filter( 'jnt_weight_shipping_cost', fn ( $cost ) => $cost + 1.5 );

// Adjust the weight (grams) before pricing.
add_filter( 'jnt_weight_shipping_package_grams', fn ( $grams, $package ) => $grams, 10, 2 );

// Add or change presets in the editor.
add_filter( 'jnt_weight_shipping_presets', function ( $presets ) { return $presets; } );

// Point updates at a staging feed, or return '' to turn them off.
add_filter( 'jnt_weight_shipping_update_url', fn () => '' );
```

### Working on the plugin

```bash
composer install
composer qa          # PHPCS + PHPStan + Pest
npm test             # JS preview calculator parity tests
composer build       # build/jnt-weight-shipping-<version>.zip
```

Integration tests run inside a real WordPress site with WooCommerce (the local `wptester` bench):

```bash
cd ~/Herd/wptester
wp eval-file "<plugin>/bin/dev-setup.php"        # zones, test products, kg unit
wp eval-file "<plugin>/tests/Integration/run.php"
```

### Releasing

1. Bump `Version` in `jnt-weight-shipping.php` and `JNT_WEIGHT_SHIPPING_VERSION`, then add a `CHANGELOG.md` entry.
2. Run `composer build`.
3. Commit, tag `v<version>` and push the tag.
4. Publish a GitHub release for the tag with `build/jnt-weight-shipping-<version>.zip` attached. The release notes become the changelog shown in WP Admin.
5. Set the version in the Penxel Studio CMS so the download page serves the new zip.

Sites check the latest GitHub release twice a day and install only the attached zip (GitHub's source archive has no `vendor/` folder). Local sites (`WP_ENVIRONMENT_TYPE=local`) skip the check.
