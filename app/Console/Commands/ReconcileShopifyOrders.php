<?php

namespace App\Console\Commands;

use App\Services\ShopifyReconciliationService;
use Illuminate\Console\Command;

class ReconcileShopifyOrders extends Command
{
    protected $signature = 'shopify:reconcile-orders
                            {--ref= : Referencia de un pedido}
                            {--days=7 : Dias a consultar}';

    protected $description = 'Concilia los pedidos locales con Shopify';

    public function handle(
        ShopifyReconciliationService $service
    ): int {
        $days = filter_var(
            $this->option('days'),
            FILTER_VALIDATE_INT
        );

        if ($days === false || $days < 1 || $days > 90) {
            $this->error('El periodo debe ser de 1 a 90 dias.');

            return self::FAILURE;
        }

        $this->info('Iniciando conciliacion con Shopify...');

        try {
            $results = $service->reconcile(
                $this->option('ref'),
                $days
            );
        } catch (\Throwable $exception) {
            report($exception);

            $this->error('No fue posible completar la conciliacion.');

            return self::FAILURE;
        }

        if (empty($results)) {
            $this->warn('No se encontraron pedidos para conciliar.');

            return self::SUCCESS;
        }

        $this->table([
            'Referencia',
            'Estado local',
            'Estado Shopify',
            'Resultado',
        ], $results);

        $this->info('Conciliacion finalizada.');

        return self::SUCCESS;
    }
}
