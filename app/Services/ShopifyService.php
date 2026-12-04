<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class ShopifyService
{
    private function getAdminToken(): string
    {
        $shop = config('services.shopify.shop');
        $clientId = config('services.shopify.client_id');
        $clientSecret = config('services.shopify.client_secret');

        if (
            !$shop || !$clientId || !$clientSecret ||
            !preg_match('/^[a-z0-9-]+\.myshopify\.com$/i', $shop)
        ) {
            throw new RuntimeException(
                'Configuración de Admin API inválida.'
            );
        }

        $key = 'shopify_admin_token_' . hash(
            'sha256',
            $shop . ':' . $clientId
        );

        if ($token = Cache::get($key)) {
            return $token;
        }

        $response = Http::asForm()
            ->acceptJson()
            ->connectTimeout(5)
            ->timeout(15)
            ->post(
                "https://{$shop}/admin/oauth/access_token",
                [
                    'grant_type' => 'client_credentials',
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                ]
            );

        if (!$response->successful()) {
            throw new RuntimeException(
                'No se pudo autenticar la aplicación de Shopify.'
            );
        }

        $token = $response->json('access_token');
        $expiresIn = (int) $response->json('expires_in');

        if (!$token || $expiresIn <= 0) {
            throw new RuntimeException(
                'Shopify no devolvió un token válido.'
            );
        }

        Cache::put(
            $key,
            $token,
            now()->addSeconds(max(1, $expiresIn - 300))
        );

        return $token;
    }


    public function admin(
        string $query,
        array $variables = []
    ): array {
        return $this->graphql(
            'admin/api',
            'X-Shopify-Access-Token',
            $this->getAdminToken(),
            $query,
            $variables
        );
    }

    public function storefront(
        string $query,
        array $variables = []
    ): array {
        return $this->graphql(
            'api',
            'X-Shopify-Storefront-Access-Token',
            config('services.shopify.storefront_token'),
            $query,
            $variables
        );
    }

    private function graphql(
        string $path,
        string $header,
        ?string $token,
        string $query,
        array $variables
    ): array {
        $shop = config('services.shopify.shop');
        $version = config('services.shopify.api_version');

        if (!$shop || !$version || !$token) {
            throw new RuntimeException(
                'Configuración de Shopify incompleta.'
            );
        }

        if (!preg_match(
            '/^[a-z0-9-]+\.myshopify\.com$/i',
            $shop
        )) {
            throw new RuntimeException(
                'Dominio de Shopify inválido.'
            );
        }

        $response = Http::acceptJson()
            ->withHeaders([$header => $token])
            ->connectTimeout(5)
            ->timeout(15)
            ->post(
                "https://{$shop}/{$path}/{$version}/graphql.json",
                [
                    'query' => $query,
                    'variables' => (object) $variables,
                ]
            );

        $response->throw();

        $body = $response->json();

        if (!empty($body['errors']) || !isset($body['data'])) {
            throw new RuntimeException(
                'Error en la consulta GraphQL de Shopify.'
            );
        }

        return $body['data'];
    }
}
