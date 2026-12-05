<?php

declare(strict_types=1);

namespace MainMoney\WordPressPlugin\Tests;

use MainMoney\WordPressPlugin\CheckoutSession;
use MainMoney\WordPressPlugin\PaymentLinkCheckout;
use PHPUnit\Framework\TestCase;

final class PaymentLinkCheckoutTest extends TestCase
{
    private function resource(string $url = 'https://pay.example/l/abc?s=signed'): object
    {
        return new class($url) {
            /** @var list<array{string, array<string, mixed>}> */
            public array $calls = [];

            public function __construct(private string $url)
            {
            }

            public function getOrCreate(array $payload): array
            {
                $this->calls[] = ['getOrCreate', $payload];

                return ['id' => 'generic-1'];
            }

            public function createSession(string $id, array $overrides): array
            {
                $this->calls[] = ['createSession:'.$id, $overrides];

                return ['url' => $this->url];
            }
        };
    }

    public function testOpensOnePaymentOnTheGenericLinkWithTheLockedAmount(): void
    {
        $resource = $this->resource();
        $session = CheckoutSession::create(amount: '25.00', currency: 'usd', reference: 'WP-ORDER-1', lockAmount: true);

        $url = (new PaymentLinkCheckout())->open($resource, $session, '1.00', 'EUR', 'Ticket');

        self::assertSame('https://pay.example/l/abc?s=signed', $url);
        self::assertSame('WP-GENERIC-USD', $resource->calls[0][1]['merchant_reference']);
        self::assertSame('free', $resource->calls[0][1]['amount_mode']);
        self::assertFalse($resource->calls[0][1]['single_use']);
        self::assertSame('createSession:generic-1', $resource->calls[1][0]);
        self::assertSame(['amount' => '25.00', 'merchant_reference' => 'WP-ORDER-1', 'title' => 'Ticket'], $resource->calls[1][1]);
    }

    public function testAnOpenAmountComesFromTheVisitorAndIsValidated(): void
    {
        $resource = $this->resource();
        $session = CheckoutSession::create(currency: 'USD');
        (new PaymentLinkCheckout())->open($resource, $session, '12.5', null);
        self::assertSame('12.5', $resource->calls[1][1]['amount']);

        foreach (['', '0', '-5', '1e3', 'abc', '1.234'] as $bad) {
            try {
                (new PaymentLinkCheckout())->open($this->resource(), $session, $bad, null);
                self::fail('accepted '.$bad);
            } catch (\InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }

    public function testACurrencyIsRequiredAndTheReturnedUrlMustBeHttps(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new PaymentLinkCheckout())->open($this->resource(), CheckoutSession::create(), '5.00', 'x');
    }

    public function testRefusesANonHttpsUrl(): void
    {
        $this->expectException(\RuntimeException::class);
        (new PaymentLinkCheckout())->open($this->resource('javascript:alert(1)'), CheckoutSession::create(currency: 'USD'), '5.00', null);
    }
}
