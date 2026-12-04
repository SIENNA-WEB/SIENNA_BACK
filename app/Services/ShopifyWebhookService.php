<?php

namespace App\Services;

use App\Models\ShopifyWebhook;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ShopifyWebhookService
{
    public function receive(Request $request): array
    {
        $secret = config('services.shopify.webhook_secret');

        abort_if(!$secret, 503);

        $signature = $request->header('X-Shopify-Hmac-Sha256');

        abort_if(!$signature, 401);

        $rawBody = $request->getContent();

        $expectedSignature = base64_encode(
            hash_hmac(
                'sha256',
                $rawBody,
                $secret,
                true
            )
        );

        abort_unless(
            hash_equals($expectedSignature, $signature),
            401
        );

        $shop = $request->header('X-Shopify-Shop-Domain');
        $topic = $request->header('X-Shopify-Topic');
        $webhookId = $request->header('X-Shopify-Webhook-Id');
        $eventId = $request->header('X-Shopify-Event-Id');

        abort_unless(
            $shop &&
            strtolower($shop) === strtolower(
                config('services.shopify.shop')
            ),
            403
        );

        abort_unless(
            in_array($topic, [
                'orders/paid',
                'orders/cancelled',
            ], true),
            400
        );

        abort_if(
            !$webhookId ||
            strlen($webhookId) > 100 ||
            ($eventId && strlen($eventId) > 100),
            400
        );

        $payload = json_decode(
            $rawBody,
            true,
            512,
            JSON_BIGINT_AS_STRING
        );

        abort_unless(is_array($payload), 400);

        $shopifyOrderId =
            $payload['admin_graphql_api_id']
            ?? (
                isset($payload['id'])
                ? 'gid://shopify/Order/' . $payload['id']
                : null
            );

        abort_if(!$shopifyOrderId, 400);

        $orderRef = null;

        foreach ($payload['note_attributes'] ?? [] as $attribute) {
            if (($attribute['name'] ?? null) === 'order_ref') {
                $orderRef = $attribute['value'] ?? null;
                break;
            }
        }

        if (!is_string($orderRef) || !Str::isUuid($orderRef)) {
            $orderRef = null;
        }

        $existing = ShopifyWebhook::where(
            'webhook_id',
            $webhookId
        );

        if ($eventId) {
            $existing->orWhere('event_id', $eventId);
        }

        if ($existing->exists()) {
            return [
                'received' => true,
                'duplicate' => true,
            ];
        }

        try {
            ShopifyWebhook::create([
                'webhook_id' => $webhookId,
                'event_id' => $eventId,
                'shop' => $shop,
                'topic' => $topic,
                'shopify_order_id' => $shopifyOrderId,
                'order_ref' => $orderRef,
                'payload' => $payload,
                'status' => 'pending',
            ]);

        } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {

            return [
                'received' => true,
                'duplicate' => true,
            ];
        }

        return [
            'received' => true,
            'duplicate' => false,
        ];
    }
}