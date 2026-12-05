<?php

declare(strict_types=1);

namespace MainMoney\WordPressPlugin;

/**
 * Payment link mode of the checkout shortcode: one reusable free-amount link per currency, opened for each payment
 * with that payment's amount, reference and title. Nothing is created per visitor.
 *
 * Pure (no WordPress calls) so it can be unit tested. `$paymentLinks` is the PHP SDK `paymentLinks` resource
 * (`getOrCreate`, `createSession`).
 */
final class PaymentLinkCheckout
{
    public static function genericReference(string $currency): string
    {
        return 'WP-GENERIC-'.strtoupper($currency);
    }

    /**
     * The URL to send the visitor to.
     *
     * @param object $paymentLinks SDK resource
     *
     * @throws \InvalidArgumentException when the amount or currency is not acceptable
     */
    public function open(object $paymentLinks, CheckoutSession $session, ?string $requestedAmount, ?string $requestedCurrency, string $title = ''): string
    {
        $amount = $session->lockAmount ? ($session->amount ?? '') : trim((string) $requestedAmount);
        if (!preg_match('/^\d{1,12}(\.\d{1,2})?$/', $amount) || (float) $amount <= 0) {
            throw new \InvalidArgumentException('A positive amount is required.');
        }
        $currency = strtoupper($session->currency ?? trim((string) $requestedCurrency));
        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new \InvalidArgumentException('A three-letter currency is required.');
        }
        $generic = $paymentLinks->getOrCreate([ // @phpstan-ignore method.notFound (SDK >= 0.3.0 resource)
            'merchant_reference' => self::genericReference($currency),
            'amount_mode' => 'free',
            'currency' => $currency,
            'single_use' => false,
            'title' => $title !== '' ? $title : 'Payment',
        ]);
        $opened = $paymentLinks->createSession($generic['id'], [ // @phpstan-ignore method.notFound (SDK >= 0.3.0 resource)
            'amount' => $amount,
            'merchant_reference' => $session->reference,
            'title' => $title,
        ]);
        $url = (string) ($opened['url'] ?? '');
        if (!str_starts_with($url, 'https://')) {
            throw new \RuntimeException('MainMoney did not return an https payment url.');
        }

        return $url;
    }
}
