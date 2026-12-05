<?php

declare(strict_types=1);

namespace MainMoney\WordPressPlugin\Tests;

use MainMoney\Aggregator\Http\HttpResponse;
use MainMoney\WordPressPlugin\CheckoutSession;
use MainMoney\WordPressPlugin\ClientFactory;
use MainMoney\WordPressPlugin\PaymentLinkCheckout;
use MainMoney\WordPressPlugin\Settings;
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

    /** The same flow against the real PHP SDK resource (0.3.0), with its HTTP layer mocked. */
    public function testWorksAgainstTheRealSdkResource(): void
    {
        $mock = new MockHttpClient();
        $token = new HttpResponse(200, json_encode([
            'access_token' => 'tok_1',
            'token_type' => 'Bearer',
            'expires_in' => 3600,
            'expires_at' => (new \DateTimeImmutable('+1 hour'))->format(\DateTimeInterface::ATOM),
        ], JSON_THROW_ON_ERROR));
        $mock->enqueue(
            $token,
            new HttpResponse(200, json_encode(['id' => 'generic-1', 'merchant_reference' => 'WP-GENERIC-USD'], JSON_THROW_ON_ERROR)),
            new HttpResponse(201, json_encode(['url' => 'https://pay.example/l/abc?s=signed'], JSON_THROW_ON_ERROR)),
        );
        $client = ClientFactory::fromSettings(new Settings('cid', 'secret', true, 'https://example.test/api/v1/', 'whsec'), $mock);
        $session = CheckoutSession::create(amount: '25.00', currency: 'USD', reference: 'WP-ORDER-1', lockAmount: true);

        $url = (new PaymentLinkCheckout())->open($client->paymentLinks, $session, null, null, 'Ticket');

        self::assertSame('https://pay.example/l/abc?s=signed', $url);
        self::assertStringEndsWith('/payment-links/get-or-create/', $mock->history[1]['uri']);
        self::assertSame('WP-GENERIC-USD', $mock->history[1]['options']['json']['merchant_reference']);
        self::assertStringEndsWith('/payment-links/generic-1/sessions/', $mock->history[2]['uri']);
        self::assertSame('WP-ORDER-1', $mock->history[2]['options']['json']['merchant_reference']);
        self::assertSame('25.00', $mock->history[2]['options']['json']['amount']);
    }
}
