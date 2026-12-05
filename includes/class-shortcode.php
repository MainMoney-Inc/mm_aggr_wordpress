<?php

declare(strict_types=1);

use MainMoney\WordPressPlugin\CheckoutSession;

final class Mm_Aggr_Shortcode
{
    public static function register(): void
    {
        add_shortcode('mm_aggr_checkout', [self::class, 'render']);
    }

    /**
     * @param array<string, string>|string $atts
     */
    public static function render(array|string $atts): string
    {
        $parsed = shortcode_atts([
            'amount' => '',
            'currency' => '',
            'reference' => '',
            'mode' => 'widget',
            'title' => '',
            'label' => '',
        ], is_array($atts) ? $atts : []);
        $amount = is_string($parsed['amount']) ? $parsed['amount'] : '';
        $lockAmount = $amount !== '';
        $session = CheckoutSession::create(
            amount: $amount !== '' ? $amount : null,
            currency: is_string($parsed['currency']) && $parsed['currency'] !== '' ? $parsed['currency'] : null,
            reference: is_string($parsed['reference']) && $parsed['reference'] !== '' ? $parsed['reference'] : null,
            lockAmount: $lockAmount,
        );
        (new Mm_Aggr_Session_Store())->save($session);
        if ($parsed['mode'] === 'link') {
            return self::renderPaymentLink($session, (string) $parsed['title'], (string) $parsed['label']);
        }
        $targetId = 'mm-aggr-checkout-'.wp_unique_id();
        Mm_Aggr_Assets::enqueue($targetId, $session);

        return '<div class="mm-aggr-checkout" id="'.esc_attr($targetId).'"></div>';
    }

    /**
     * Payment link mode: a button (and an amount field when the amount is not fixed) that opens the hosted page.
     */
    private static function renderPaymentLink(CheckoutSession $session, string $title, string $label): string
    {
        wp_enqueue_script('mm-aggr-payment-link', MM_AGGR_URL.'assets/js/payment-link.js', [], MM_AGGR_VERSION, true);
        $id = 'mm-aggr-pay-'.wp_unique_id();
        $config = [
            'endpoint' => rest_url('mm-aggr/v1/payment-link'),
            'token' => $session->token,
            'currency' => $session->currency,
            'title' => $title,
            'nonce' => wp_create_nonce('wp_rest'),
        ];
        $amountField = $session->lockAmount
            ? ''
            : '<input type="text" inputmode="decimal" class="mm-aggr-pay-amount" placeholder="'.esc_attr__('Amount', 'mm-aggr').'" aria-label="'.esc_attr__('Amount', 'mm-aggr').'"> ';
        $text = $label !== '' ? $label : __('Pay with MainMoney', 'mm-aggr');

        return '<div class="mm-aggr-pay-link" id="'.esc_attr($id).'" data-config="'.esc_attr((string) wp_json_encode($config)).'">'
            .$amountField
            .'<button type="button" class="mm-aggr-pay-button">'.esc_html($text).'</button>'
            .'<p class="mm-aggr-pay-error" role="alert" hidden></p></div>';
    }
}
