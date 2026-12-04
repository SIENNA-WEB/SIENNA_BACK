<?php

namespace App\Console\Commands;

use App\Models\ShopifyWebhook;
use App\Services\OrderPaymentService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use DomainException;
use Throwable;

class ProcessShopifyWebhooks extends Command
{
    protected $signature = 'shopify:process-webhooks';

    protected $description = 'Procesar webhooks pendientes de Shopify';

    public function handle(OrderPaymentService $service): int
    {
        $ids = ShopifyWebhook::where('status', 'pending')
            ->orderBy('id')
            ->limit(100)
            ->pluck('id');

        foreach ($ids as $id) {
            try {
                $service->process($id);

            } catch (DomainException $e) {

                ShopifyWebhook::whereKey($id)
                    ->where('status', 'pending')
                    ->update([
                        'status' => 'review',
                        'error' => $e->getMessage(),
                    ]);

                Log::warning('shopify_webhook_review', [
                    'webhook_id' => $id,
                ]);

            } catch (Throwable $e) {

                Log::error('shopify_webhook_failed', [
                    'webhook_id' => $id,
                    'exception' => get_class($e),
                ]);
            }
        }

        $this->info('Eventos revisados: ' . $ids->count());

        return self::SUCCESS;
    }
}