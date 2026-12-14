# MainMoney for WordPress

[![Packagist](https://img.shields.io/packagist/v/mainmoney/mm-aggr-wordpress)](https://packagist.org/packages/mainmoney/mm-aggr-wordpress) [![License: GPL v2+](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE)

Accept MainMoney aggregator payments on WordPress. This plugin uses the
official [PHP SDK](https://github.com/MainMoney-Inc/mm_aggr_php_sdk) on the
server and the [JS/TS frontend SDK](https://github.com/MainMoney-Inc/mm_aggr_js_sdk)
in the browser.

For WooCommerce checkouts, install [MainMoney for WooCommerce](https://github.com/MainMoney-Inc/mm_aggr_woocommerce) instead.

## Requirements

- WordPress 6.7 or later
- PHP 8.2 or later
- Composer
- A merchant application on MM Aggregator

## Install

1. Install the plugin, either:
   - with Composer: `composer require mainmoney/mm-aggr-wordpress` (for Composer-managed sites such as Bedrock, which install `wordpress-plugin` packages into `wp-content/plugins`), or
   - from the zip attached to each [GitHub release](https://github.com/MainMoney-Inc/mm_aggr_wordpress/releases) (upload via Plugins → Add New → Upload; dependencies are bundled).
2. When working from a git checkout, run `composer install` in the plugin directory; the PHP SDK
   ([`mainmoney/mm-aggr-php-sdk`](https://packagist.org/packages/mainmoney/mm-aggr-php-sdk)) comes from Packagist.
3. Activate **MainMoney** in WP Admin → Plugins.
4. Settings → MainMoney: Client ID, API secret, Test mode, webhook secret.
   Leave Base URI empty unless you override the SDK hosts.
5. In the aggregator admin, set the merchant webhook URL to
   `https://your-site.example/wp-json/mm-aggr/v1/webhooks`.

Do not put API keys in theme JavaScript.

## Checkout

Shortcode (omit `amount` for an open amount; set it to lock the total):

```
[mm_aggr_checkout amount="25.00" currency="USD" reference="ORDER-123"]
```

Payment link mode (mobile money **and card** on the MainMoney hosted page, no wizard on your page):

```
[mm_aggr_checkout mode="link" amount="25.00" currency="USD" title="Ticket" label="Pay now"]
```

The visitor presses the button and is sent to the hosted page. Omit `amount` to let the visitor enter it (donations).
The plugin keeps one reusable link per currency and opens each payment on it, so no link is created per visitor.
Your webhook handler (`mm_aggr_webhook_received`) receives `payment_link.merchant_reference` (`WP-GENERIC-USD`) and the
payment's own `merchant_reference` (the shortcode `reference`, or a generated `WP-...`). Requires the PHP SDK 0.3.0.

Or insert the **MainMoney Checkout** block. The wizard talks only to this
site’s REST proxy (`/wp-json/mm-aggr/v1/...`), which calls the PHP SDK.

## Returning after payment

This integration uses one reusable payment link per currency and does not set a per-visitor `redirect_url`, so after paying the customer stays on the hosted page. Outcomes reach your site through the signed webhook (`mm_aggr_webhook_received`). If you set a `redirect_url` on the link in the MainMoney portal, its host must be in **SDK preferences > Allowed redirect hosts** (when that list is not empty), and the `status`/`reference`/`attempt_id` the page appends to it must never be trusted: confirm the payment through the API or the webhook.

## Examples

A local WordPress site with this plugin is in [examples/wordpress-site](examples/wordpress-site).

## License

Copyright (c) 2026 MainMoney SARL. Licensed under the GNU General Public License, version 2 or (at your option) any later version (GPL-2.0-or-later). See [LICENSE](LICENSE).

Want to contribute? See [CONTRIBUTING.md](CONTRIBUTING.md).
