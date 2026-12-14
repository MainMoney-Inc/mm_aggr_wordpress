# Changelog

## Unreleased

- Docs: payment link `redirect_url` guide: https only, allowed redirect hosts (`payment_link_redirect_hosts`), the `status`/`reference`/`attempt_id` parameters the hosted page appends, the new **Return to merchant** button on stalled or failed payments, and the rule to never trust the redirect status (confirm through the API or the webhook).

## 0.2.0

- feat: **payment link mode** for the shortcode: `[mm_aggr_checkout mode="link" amount="25.00" currency="USD" title="Ticket" label="Pay now"]`. A button (and an amount field when no `amount` is given) sends the visitor to the MainMoney hosted page, which takes mobile money and card. The plugin keeps one reusable free-amount link per currency (`WP-GENERIC-<CUR>`) and opens each payment on it with that payment's amount, reference and title, so no link is created per visitor.
- Webhooks for those payments carry `payment_link.merchant_reference` (`WP-GENERIC-<CUR>`) and the payment's own `merchant_reference` (the checkout session reference); the `mm_aggr_webhook_received` action receives them.
- Requires the MainMoney PHP SDK `^0.3.0` (`getOrCreate`, `createSession`).

## 0.1.2

- Workflows declare least-privilege `permissions: contents: read` (CodeQL).
- fix: the Idempotency-Key follows the checkout session instead of the reference; a failed payment shows only the error and a Retry button that resubmits with a new reference suffix (`<reference>-r<N>`)
- feat: countries, providers, limits and checkout preferences are cached (24h) and renewed when settings are saved or from the new "Clear cache" button
- feat: the receipt email is pre-filled for logged-in users and can be changed

## 0.1.0

- Licensed under GPL-2.0-or-later.
- First release (Packagist `mainmoney/mm-aggr-wordpress`, zip on GitHub Releases).
