<?php

namespace App\Http\Controllers;

use App\Services\ShopifyWebhookService;
use Illuminate\Http\Request;

class ShopifyWebhookController extends Controller
{
    public function handle(
        Request $request,
        ShopifyWebhookService $webhooks
    ) {
        return response()->json(
            $webhooks->receive($request),
            200
        );
    }
}