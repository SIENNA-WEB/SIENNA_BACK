<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\Tag;
use App\Models\Variant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ShopifyCatalogImporter
{
    private const MAX_IMAGE_BYTES = 5242880;

    public function productGidColumnExists(): bool
    {
        return Schema::hasColumn('products', 'shopify_product_gid');
    }

    public function variantGidColumnExists(): bool
    {
        return Schema::hasColumn('variants', 'shopify_variant_gid');
    }

    public function isImported(string $productGid): bool
    {
        return $this->productGidColumnExists()
            && Product::query()->where('shopify_product_gid', $productGid)->exists();
    }

    public function localConflicts(array $product): array
    {
        $variantNodes = $product['variants']['nodes'] ?? [];
        $skus = [];
        $variantGids = [];

        foreach ($variantNodes as $variant) {
            $sku = trim((string) ($variant['sku'] ?? ''));
            $gid = trim((string) ($variant['id'] ?? ''));

            if ($sku !== '') {
                $skus[strtolower($sku)] = $sku;
            }

            if ($gid !== '') {
                $variantGids[] = $gid;
            }
        }

        $variantGidColumnExists = $this->variantGidColumnExists();
        if (!$variantGidColumnExists) {
            $variantGids = [];
        }

        if ($skus === [] && $variantGids === []) {
            return [];
        }

        $columns = ['id', 'sku'];
        if ($variantGidColumnExists) {
            $columns[] = 'shopify_variant_gid';
        }

        $localVariants = Variant::query()
            ->where(function ($query) use ($skus, $variantGids) {
                if ($skus !== []) {
                    $query->whereIn('sku', array_values($skus));
                }

                if ($variantGids !== []) {
                    if ($skus !== []) {
                        $query->orWhereIn('shopify_variant_gid', $variantGids);
                    } else {
                        $query->whereIn('shopify_variant_gid', $variantGids);
                    }
                }
            })
            ->get($columns);

        $conflicts = [];
        foreach ($localVariants as $localVariant) {
            $conflicts[] = sprintf(
                'Variante local #%d ya usa SKU %s o GID %s.',
                $localVariant->id,
                $localVariant->sku,
                $localVariant->shopify_variant_gid ?? '(sin GID)'
            );
        }

        return $conflicts;
    }

    public function categoryIssues(string $categoryName): array
    {
        if (!in_array($categoryName, ['Mujer', 'Hombre', 'Infantil'], true)) {
            return ['Categoría de producto no reconocida.'];
        }

        if (
            Category::query()
                ->where('name', $categoryName)
                ->where('active', false)
                ->exists()
        ) {
            return ["La categoría {$categoryName} existe pero está inactiva."];
        }

        return [];
    }

    public function planImages(array $product): array
    {
        $variantByColor = [];
        $issues = [];

        foreach ($product['variants']['nodes'] ?? [] as $variant) {
            $color = $this->optionValue(
                $variant['selectedOptions'] ?? [],
                ['color', 'colour', 'color principal']
            );
            $gid = trim((string) ($variant['id'] ?? ''));
            $colorKey = $this->normalizeToken($color);

            if ($colorKey !== '' && $gid !== '') {
                $colorPhrase = $this->normalizeWords($color);
                if (
                    isset($variantByColor[$colorKey]) &&
                    $variantByColor[$colorKey]['phrase'] !== $colorPhrase
                ) {
                    $issues[] = 'Dos colores no se pueden distinguir tras normalizar sus nombres.';
                    continue;
                }

                $variantByColor[$colorKey] ??= [
                    'phrase' => $colorPhrase,
                    'gid' => $gid,
                ];
            }
        }

        $images = [];
        $colorKeys = array_keys($variantByColor);

        foreach ($product['images']['nodes'] ?? [] as $index => $image) {
            $url = trim((string) ($image['url'] ?? ''));
            $parts = parse_url($url);

            if (
                !is_array($parts) ||
                strtolower((string) ($parts['scheme'] ?? '')) !== 'https' ||
                strtolower((string) ($parts['host'] ?? '')) !== 'cdn.shopify.com' ||
                (isset($parts['port']) && $parts['port'] !== 443) ||
                isset($parts['user']) ||
                isset($parts['pass'])
            ) {
                $issues[] = sprintf('Imagen %d no usa un URL HTTPS de cdn.shopify.com.', $index + 1);
                continue;
            }

            $width = $image['width'] ?? null;
            $height = $image['height'] ?? null;
            if (
                !is_int($width) ||
                !is_int($height) ||
                $width < 1 ||
                $height < 1 ||
                $width > 4096 ||
                $height > 4096
            ) {
                $issues[] = sprintf('Imagen %d tiene dimensiones ausentes o excede 4096x4096.', $index + 1);
                continue;
            }

            $alt = trim((string) ($image['altText'] ?? ''));
            if (mb_strlen($alt) > 255) {
                $issues[] = sprintf('El texto alternativo de la imagen %d supera 255 caracteres.', $index + 1);
                continue;
            }

            $searchText = $this->normalizeWords(
                basename((string) ($parts['path'] ?? '')) . ' ' .
                $alt
            );
            $matches = array_values(array_filter(
                $colorKeys,
                fn (string $colorKey) => str_contains(
                    ' ' . $searchText . ' ',
                    ' ' . $variantByColor[$colorKey]['phrase'] . ' '
                )
            ));

            if (count($matches) > 1) {
                $longestLength = max(array_map('strlen', $matches));
                $matches = array_values(array_filter(
                    $matches,
                    fn (string $match) => strlen($match) === $longestLength
                ));
            }

            if (count($matches) === 1) {
                $colorKey = $matches[0];
            } elseif ($matches === [] && count($colorKeys) === 1) {
                $colorKey = $colorKeys[0];
            } else {
                $issues[] = sprintf(
                    'No se pudo asociar de forma inequívoca la imagen %d con un color.',
                    $index + 1
                );
                continue;
            }

            $images[] = [
                'url' => $url,
                'alt' => $alt,
                'sort_order' => $index,
                'variant_gid' => $variantByColor[$colorKey]['gid'],
            ];
        }

        if ($images === []) {
            $issues[] = 'No hay imágenes asociables para importar.';
        }

        return [
            'images' => $images,
            'issues' => array_values(array_unique($issues)),
        ];
    }

    public function importProduct(array $product, array $report, array $imagePlan): void
    {
        if (!$this->productGidColumnExists() || !$this->variantGidColumnExists()) {
            throw new RuntimeException(
                'Falta una migración de GID de Shopify; aplícala después de respaldar la base.'
            );
        }

        $productGid = trim((string) ($product['id'] ?? ''));
        if (!preg_match('#^gid://shopify/Product/\d+$#', $productGid)) {
            throw new RuntimeException('Shopify devolvió un GID de producto inválido.');
        }

        if ($this->isImported($productGid)) {
            return;
        }

        $blockers = $report['issues'] ?? [];
        if ($blockers !== []) {
            throw new RuntimeException('El producto tiene observaciones de compatibilidad sin resolver.');
        }

        if (($imagePlan['issues'] ?? []) !== [] || ($imagePlan['images'] ?? []) === []) {
            throw new RuntimeException('El producto tiene imágenes no aptas para importar.');
        }

        $variantNodes = $product['variants']['nodes'] ?? [];
        $variantGids = [];
        $skuKeys = [];

        foreach ($variantNodes as $variant) {
            $gid = trim((string) ($variant['id'] ?? ''));
            $sku = trim((string) ($variant['sku'] ?? ''));

            if (!preg_match('#^gid://shopify/ProductVariant/\d+$#', $gid)) {
                throw new RuntimeException('Shopify devolvió un GID de variante inválido.');
            }

            if (isset($variantGids[$gid]) || isset($skuKeys[strtolower($sku)])) {
                throw new RuntimeException('El producto contiene GID o SKU de variante duplicados.');
            }

            $variantGids[$gid] = true;
            $skuKeys[strtolower($sku)] = true;
        }

        $conflicts = $this->localConflicts($product);
        if ($conflicts !== []) {
            throw new RuntimeException(implode(' ', $conflicts));
        }

        $downloads = $this->downloadImages($imagePlan['images']);
        $createdPaths = [];

        try {
            DB::transaction(function () use (
                $product,
                $report,
                $productGid,
                $variantNodes,
                $downloads,
                &$createdPaths
            ): void {
                $existing = Product::query()
                    ->where('shopify_product_gid', $productGid)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    return;
                }

                $categoryName = $report['front_category'] ?? '';
                if (!in_array($categoryName, ['Mujer', 'Hombre', 'Infantil'], true)) {
                    throw new RuntimeException('Categoría de producto no reconocida.');
                }

                $category = Category::firstOrCreate(
                    ['name' => $categoryName],
                    ['active' => true]
                );

                if (!$category->active) {
                    throw new RuntimeException(
                        "La categoría {$categoryName} existe pero está inactiva."
                    );
                }

                $description = trim(strip_tags(
                    html_entity_decode(
                        (string) ($product['descriptionHtml'] ?? ''),
                        ENT_QUOTES | ENT_HTML5,
                        'UTF-8'
                    )
                ));

                $localProduct = Product::create([
                    'shopify_product_gid' => $productGid,
                    'category_id' => $category->id,
                    'name' => trim((string) $product['title']),
                    'description' => $description,
                    'brand' => trim((string) $product['vendor']),
                    'active' => true,
                ]);

                $subcategories = $report['front_subcategories'] ?? [];
                if (count($subcategories) !== 1) {
                    throw new RuntimeException('Debe existir exactamente una subcategoría compatible.');
                }

                $tagNames = array_map(
                    fn (string $tag) => trim($tag),
                    array_filter($product['tags'] ?? [], 'is_string')
                );
                $tagNames[] = strtolower($categoryName);
                $tagNames[] = 'subcategoria:' . strtolower($subcategories[0]);
                $tagNames[] = 'catalogo-sienna-v62';
                $tagNames = array_values(array_unique(array_filter(
                    $tagNames,
                    fn (string $tag) => $tag !== ''
                )));

                $tagIds = [];
                foreach ($tagNames as $tagName) {
                    if (mb_strlen($tagName) > 50) {
                        throw new RuntimeException('Un tag supera el máximo local de 50 caracteres.');
                    }

                    $tagIds[] = Tag::firstOrCreate(['name' => $tagName])->id;
                }
                $localProduct->tags()->sync($tagIds);

                $variantsByGid = [];
                foreach ($variantNodes as $remoteVariant) {
                    $options = $remoteVariant['selectedOptions'] ?? [];
                    $size = $this->optionValue(
                        $options,
                        ['size', 'size name', 'talla', 'tallas', 'tamaño']
                    );
                    $color = $this->optionValue(
                        $options,
                        ['color', 'colour', 'color principal']
                    );
                    $localVariant = $localProduct->variants()->create([
                        'size' => $size,
                        'color' => $color,
                        'gender' => $categoryName,
                        'price' => $remoteVariant['price'],
                        'sku' => trim((string) $remoteVariant['sku']),
                        'shopify_variant_gid' => $remoteVariant['id'],
                        'active' => true,
                    ]);

                    Inventory::create([
                        'variant_id' => $localVariant->id,
                        'stock' => (int) $remoteVariant['inventoryQuantity'],
                        'reserved' => 0,
                    ]);

                    $variantsByGid[$remoteVariant['id']] = $localVariant->id;
                }

                foreach ($downloads as $image) {
                    $variantId = $variantsByGid[$image['variant_gid']] ?? null;
                    if ($variantId === null) {
                        throw new RuntimeException('Una imagen apunta a una variante no importada.');
                    }

                    $path = sprintf(
                        'products/%d/shopify/%s.%s',
                        $localProduct->id,
                        substr(hash('sha256', $image['url']), 0, 40),
                        $image['extension']
                    );

                    if (!Storage::disk('public')->exists($path)) {
                        if (!Storage::disk('public')->put($path, $image['contents'])) {
                            throw new RuntimeException('No se pudo guardar una imagen en el disco público.');
                        }
                        $createdPaths[] = $path;
                    }

                    ProductImage::create([
                        'product_id' => $localProduct->id,
                        'variant_id' => $variantId,
                        'path' => $path,
                        'sort_order' => $image['sort_order'],
                        'alt' => $image['alt'] !== '' ? $image['alt'] : null,
                        'is_primary' => $image['sort_order'] === 0,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            foreach ($createdPaths as $path) {
                if (!Storage::disk('public')->delete($path)) {
                    Log::error('No se pudo limpiar una imagen de importación Shopify fallida.', [
                        'path' => $path,
                    ]);
                }
            }

            throw $exception;
        }
    }

    private function downloadImages(array $images): array
    {
        $downloadsByUrl = [];
        $downloads = [];

        foreach ($images as $image) {
            $url = $image['url'];
            if (isset($downloadsByUrl[$url])) {
                $downloads[] = array_merge(
                    $image,
                    $downloadsByUrl[$url]
                );
                continue;
            }

            $response = Http::connectTimeout(5)
                ->timeout(20)
                ->withOptions(['allow_redirects' => false])
                ->get($url);

            if (!$response->successful()) {
                throw new RuntimeException(
                    'No se pudo descargar una imagen desde cdn.shopify.com (HTTP ' .
                    $response->status() . ').'
                );
            }

            $contents = $response->body();
            if (strlen($contents) > self::MAX_IMAGE_BYTES) {
                throw new RuntimeException('Una imagen supera el límite local de 5 MB.');
            }

            $mime = strtolower(trim(explode(';', (string) $response->header('Content-Type'))[0]));
            $extension = match ($mime) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => null,
            };

            if (
                $extension === null ||
                !$this->imageSignatureMatches($contents, $mime)
            ) {
                throw new RuntimeException('Shopify devolvió una imagen con formato no permitido o inválido.');
            }

            $download = [
                'contents' => $contents,
                'extension' => $extension,
            ];
            $downloadsByUrl[$url] = $download;
            $downloads[] = array_merge($image, $download);
        }

        return $downloads;
    }

    private function imageSignatureMatches(string $contents, string $mime): bool
    {
        return match ($mime) {
            'image/jpeg' => str_starts_with($contents, "\xFF\xD8\xFF"),
            'image/png' => str_starts_with($contents, "\x89PNG\r\n\x1A\n"),
            'image/webp' => substr($contents, 0, 4) === 'RIFF'
                && substr($contents, 8, 4) === 'WEBP',
            default => false,
        };
    }

    private function optionValue(array $options, array $acceptedNames): string
    {
        foreach ($options as $option) {
            if (!is_array($option)) {
                continue;
            }

            $name = strtolower(trim((string) ($option['name'] ?? '')));
            if (in_array($name, $acceptedNames, true)) {
                return trim((string) ($option['value'] ?? ''));
            }
        }

        return '';
    }

    private function normalizeToken(string $value): string
    {
        return str_replace(' ', '', $this->normalizeWords($value));
    }

    private function normalizeWords(string $value): string
    {
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
        $normalized = strtolower($ascii === false ? $value : $ascii);

        return trim(preg_replace('/[^a-z0-9]+/', ' ', $normalized) ?? '');
    }
}
