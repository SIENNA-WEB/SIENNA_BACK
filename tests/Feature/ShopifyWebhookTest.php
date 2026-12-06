
<?php

use App\Models\ShopifyWebhook;

beforeEach(function () {
    config([
        'services.shopify.shop' => 'checkout-test.myshopify.com',
        'services.shopify.webhook_secret' => 'test-webhook-secret',
    ]);
});

function webhookTestPayload(): array
{
    return [
        'id' => 9001,
        'financial_status' => 'paid',
        'currency' => 'MXN',
        'total_price' => '398.00',
    ];
}

function webhookTestHeaders(): array
{
    return [
        'X-Shopify-Shop-Domain' => 'checkout-test.myshopify.com',
        'X-Shopify-Topic' => 'orders/paid',
        'X-Shopify-Webhook-Id' => 'test-webhook-001',
        'X-Shopify-Event-Id' => 'test-event-001',
    ];
}

function webhookTestSignature(string $body): string
{
    return base64_encode(
        hash_hmac(
            'sha256',
            $body,
            'test-webhook-secret',
            true
        )
    );
}

test('rechaza un webhook sin firma HMAC', function () {
    $this->postJson(
        '/api/webhooks/shopify/orders',
        webhookTestPayload(),
        webhookTestHeaders()
    )->assertUnauthorized();

    $this->assertDatabaseCount('shopify_webhooks', 0);
});

test('rechaza un webhook con firma HMAC incorrecta', function () {
    $headers = webhookTestHeaders();

    $headers['X-Shopify-Hmac-Sha256'] = 'firma-invalida';

    $this->postJson(
        '/api/webhooks/shopify/orders',
        webhookTestPayload(),
        $headers
    )->assertUnauthorized();

    $this->assertDatabaseCount('shopify_webhooks', 0);
});

test('rechaza un webhook cuyo contenido fue modificado', function () {
    $payload = webhookTestPayload();
    $headers = webhookTestHeaders();

    $headers['X-Shopify-Hmac-Sha256'] =
        webhookTestSignature(json_encode($payload));

    $payload['total_price'] = '1.00';

    $this->postJson(
        '/api/webhooks/shopify/orders',
        $payload,
        $headers
    )->assertUnauthorized();

    $this->assertDatabaseCount('shopify_webhooks', 0);
});

test('rechaza un webhook de una tienda no autorizada', function () {
    $payload = webhookTestPayload();
    $headers = webhookTestHeaders();

    $headers['X-Shopify-Shop-Domain'] = 'otra-tienda.myshopify.com';

    $headers['X-Shopify-Hmac-Sha256'] =
        webhookTestSignature(json_encode($payload));

    $this->postJson(
        '/api/webhooks/shopify/orders',
        $payload,
        $headers
    )->assertForbidden();

    $this->assertDatabaseCount('shopify_webhooks', 0);
});

test('rechaza un tipo de evento no admitido', function () {
    $payload = webhookTestPayload();
    $headers = webhookTestHeaders();

    $headers['X-Shopify-Topic'] = 'products/create';

    $headers['X-Shopify-Hmac-Sha256'] =
        webhookTestSignature(json_encode($payload));

    $this->postJson(
        '/api/webhooks/shopify/orders',
        $payload,
        $headers
    )->assertStatus(400);

    $this->assertDatabaseCount('shopify_webhooks', 0);
});

test('acepta y registra un webhook con firma valida', function () {
    $payload = webhookTestPayload();
    $headers = webhookTestHeaders();

    $headers['X-Shopify-Hmac-Sha256'] =
        webhookTestSignature(json_encode($payload));

    $this->postJson(
        '/api/webhooks/shopify/orders',
        $payload,
        $headers
    )->assertOk();

    $this->assertDatabaseHas('shopify_webhooks', [
        'webhook_id' => 'test-webhook-001',
        'event_id' => 'test-event-001',
        'topic' => 'orders/paid',
        'status' => 'pending',
    ]);
});

test('un webhook duplicado no genera otro registro', function () {
    $payload = webhookTestPayload();
    $headers = webhookTestHeaders();

    $headers['X-Shopify-Hmac-Sha256'] =
        webhookTestSignature(json_encode($payload));

    $this->postJson(
        '/api/webhooks/shopify/orders',
        $payload,
        $headers
    )->assertOk();

    $this->postJson(
        '/api/webhooks/shopify/orders',
        $payload,
        $headers
    )->assertOk();

    $this->assertDatabaseCount('shopify_webhooks', 1);
});
