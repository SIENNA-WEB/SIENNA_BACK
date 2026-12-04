<?php

namespace App\Services;

class ShopifyCatalogCompatibilityReport
{
    private const SIZE_OPTIONS = ['size', 'size name', 'talla', 'tallas', 'tamaño'];

    private const COLOR_OPTIONS = ['color', 'colour', 'color principal'];

    private const FRONT_CATEGORIES = [
        'mujer' => 'Mujer',
        'hombre' => 'Hombre',
        'infantil' => 'Infantil',
    ];

    private const FRONT_SUBCATEGORIES = [
        'Mujer' => [
            'vestidos',
            'blusas',
            'pantalones',
            'faldas',
            'camisas',
            'tops',
            'punto',
            'shorts',
        ],
        'Hombre' => [
            'camisas',
            'pantalones',
            'playeras',
            'sobrecamisas',
            'polos',
            'sudaderas',
            'bermudas',
        ],
        'Infantil' => [
            'conjuntos',
            'vestidos',
            'sudaderas',
            'pantalones',
            'playeras',
        ],
    ];

    public function inspect(array $product, array $duplicateSkus = []): array
    {
        $issues = [];
        $title = trim((string) ($product['title'] ?? ''));
        $vendor = trim((string) ($product['vendor'] ?? ''));
        $productType = trim((string) ($product['productType'] ?? ''));
        $status = trim((string) ($product['status'] ?? 'UNKNOWN'));
        $tags = array_values(array_filter(
            $product['tags'] ?? [],
            'is_string'
        ));
        $variants = $product['variants']['nodes'] ?? [];
        $images = $product['images']['nodes'] ?? [];

        if (!preg_match('#^gid://shopify/Product/\d+$#', (string) ($product['id'] ?? ''))) {
            $issues[] = 'GID de producto Shopify inválido.';
        }

        if ($title === '' || mb_strlen($title) > 150) {
            $issues[] = 'Título vacío o supera 150 caracteres.';
        }

        if ($vendor === '' || mb_strlen($vendor) > 50) {
            $issues[] = 'Marca vacía o supera 50 caracteres.';
        }

        if ($status !== 'ACTIVE') {
            $issues[] = "Estado Shopify {$status}; solo se importa ACTIVE.";
        }

        foreach ($tags as $tag) {
            if (mb_strlen(trim($tag)) > 50) {
                $issues[] = 'Un tag supera el máximo local de 50 caracteres.';
                break;
            }
        }

        $description = trim(strip_tags(
            html_entity_decode(
                (string) ($product['descriptionHtml'] ?? ''),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            )
        ));

        if (mb_strlen($description) > 10000) {
            $issues[] = 'Descripción supera 10000 caracteres.';
        }

        if (count($variants) === 0) {
            $issues[] = 'Producto sin variantes.';
        }

        if (($product['variants']['pageInfo']['hasNextPage'] ?? false) === true) {
            $issues[] = 'Shopify tiene más de 100 variantes; el reporte está incompleto.';
        }

        if (($product['images']['pageInfo']['hasNextPage'] ?? false) === true) {
            $issues[] = 'Shopify tiene más de 50 imágenes; el reporte está incompleto.';
        }

        if (count($images) === 0) {
            $issues[] = 'Producto sin imágenes.';
        }

        $normalizedTags = array_values(array_unique(array_map(
            fn (string $tag) => strtolower(trim($tag)),
            $tags
        )));
        $genderTags = array_values(array_intersect(
            $normalizedTags,
            array_keys(self::FRONT_CATEGORIES)
        ));
        $frontCategory = count($genderTags) === 1
            ? self::FRONT_CATEGORIES[$genderTags[0]]
            : null;
        $frontCategoryCompatible = $frontCategory !== null;

        if (!$frontCategoryCompatible) {
            $issues[] = 'Falta un único tag de categoría: mujer, hombre o infantil.';
        }

        $allowedSubcategories = $frontCategory !== null
            ? self::FRONT_SUBCATEGORIES[$frontCategory]
            : [];
        $explicitSubcategoryTags = [];
        $plainSubcategoryTags = [];

        foreach ($normalizedTags as $tag) {
            if (preg_match('/^subcategoria:(.+)$/', $tag, $matches)) {
                $explicitSubcategoryTags[] = $matches[1];
            } elseif (in_array($tag, $allowedSubcategories, true)) {
                $plainSubcategoryTags[] = $tag;
            }
        }

        $validSubcategoryTags = array_values(array_unique(array_merge(
            array_intersect($explicitSubcategoryTags, $allowedSubcategories),
            array_intersect($plainSubcategoryTags, $allowedSubcategories)
        )));
        $subcategorySource = $validSubcategoryTags !== []
            ? 'tags'
            : '';
        $normalizedProductType = strtolower($productType);

        if (
            $validSubcategoryTags === [] &&
            in_array($normalizedProductType, $allowedSubcategories, true)
        ) {
            $validSubcategoryTags = [$normalizedProductType];
            $subcategorySource = 'productType';
        }

        if ($validSubcategoryTags === []) {
            $issues[] = 'No se encontró una subcategoría reconocida para la categoría del producto.';
        } elseif (count($validSubcategoryTags) > 1) {
            $issues[] = 'Shopify indica más de una subcategoría compatible.';
        }

        if (
            $validSubcategoryTags !== [] &&
            in_array($normalizedProductType, $allowedSubcategories, true) &&
            !in_array($normalizedProductType, $validSubcategoryTags, true)
        ) {
            $issues[] = 'productType y los tags indican subcategorías diferentes.';
        }

        $skuBaseId = null;
        $skuSuffixes = [];
        $variantGids = [];
        $frontSkuCompatible = count($variants) > 0;
        $variantReports = [];

        foreach ($variants as $variant) {
            $variantIssues = [];
            $variantGid = trim((string) ($variant['id'] ?? ''));
            $sku = trim((string) ($variant['sku'] ?? ''));
            $price = $variant['price'] ?? null;
            $stock = $variant['inventoryQuantity'] ?? null;
            $selectedOptions = $variant['selectedOptions'] ?? [];
            $optionsByName = [];

            foreach ($selectedOptions as $option) {
                if (!is_array($option)) {
                    continue;
                }

                $name = strtolower(trim((string) ($option['name'] ?? '')));
                $value = trim((string) ($option['value'] ?? ''));
                if ($name !== '') {
                    $optionsByName[$name] = $value;
                }
            }

            $size = $this->optionValue($optionsByName, self::SIZE_OPTIONS);
            $color = $this->optionValue($optionsByName, self::COLOR_OPTIONS);

            if (!preg_match('#^gid://shopify/ProductVariant/\d+$#', $variantGid)) {
                $variantIssues[] = 'GID de variante Shopify inválido.';
            } elseif (isset($variantGids[$variantGid])) {
                $variantIssues[] = 'GID de variante duplicado en Shopify.';
            } else {
                $variantGids[$variantGid] = true;
            }

            if ($sku === '' || mb_strlen($sku) > 50) {
                $variantIssues[] = 'SKU vacío o supera 50 caracteres.';
            } elseif (isset($duplicateSkus[strtolower($sku)])) {
                $variantIssues[] = 'SKU duplicado en Shopify.';
            }

            if (!preg_match('/^SIENNA-(\d+)-V(\d+)$/i', $sku, $matches)) {
                $frontSkuCompatible = false;
                $variantIssues[] = 'SKU no sigue SIENNA-<id>-V<número>, esperado por el Front actual.';
            } else {
                $base = (int) $matches[1];
                $suffix = (int) $matches[2];

                if ($skuBaseId !== null && $skuBaseId !== $base) {
                    $frontSkuCompatible = false;
                    $variantIssues[] = 'Las variantes del producto usan IDs editoriales distintos.';
                }

                if (isset($skuSuffixes[$suffix])) {
                    $frontSkuCompatible = false;
                    $variantIssues[] = 'Sufijo de SKU repetido dentro del producto.';
                }

                $skuBaseId = $base;
                $skuSuffixes[$suffix] = true;
            }

            if ($size === '') {
                $variantIssues[] = 'No se encontró una opción de talla reconocida.';
            } elseif (mb_strlen($size) > 3) {
                $variantIssues[] = 'La talla supera el máximo local de 3 caracteres.';
            }

            if ($color === '') {
                $variantIssues[] = 'No se encontró una opción de color reconocida.';
            } elseif (mb_strlen($color) > 30) {
                $variantIssues[] = 'El color supera el máximo local de 30 caracteres.';
            }

            if (!is_numeric($price) || (float) $price <= 0 || (float) $price > 99999999.99) {
                $variantIssues[] = 'Precio no es positivo o no cabe en el campo local decimal(10,2).';
            }

            if (!is_int($stock) || $stock < 0 || $stock > 2147483647) {
                $variantIssues[] = 'Inventario Shopify ausente o fuera del rango local; requiere revisión.';
            }

            if ($variantIssues !== []) {
                $issues = [...$issues, ...$variantIssues];
            }

            $variantReports[] = [
                'sku' => $sku !== '' ? $sku : '(vacío)',
                'size' => $size !== '' ? $size : '(no detectada)',
                'color' => $color !== '' ? $color : '(no detectado)',
                'price' => is_scalar($price) ? (string) $price : '(no informado)',
                'stock' => is_int($stock) ? (string) $stock : '(no informado)',
                'issues' => $variantIssues,
            ];
        }

        if (!$frontSkuCompatible) {
            $issues[] = 'El producto no cumple la convención de SKU del Front actual.';
        }

        $internalMarkerPresent = in_array('catalogo-sienna-v62', $tags, true);
        $imageReports = array_map(
            fn (array $image) => [
                'url' => (string) ($image['url'] ?? ''),
                'alt_text' => (string) ($image['altText'] ?? ''),
            ],
            array_filter($images, 'is_array')
        );

        return [
            'title' => $title !== '' ? $title : '(sin título)',
            'status' => $status,
            'product_type' => $productType !== '' ? $productType : '(vacío)',
            'vendor' => $vendor !== '' ? $vendor : '(vacío)',
            'shopify_id' => (string) ($product['id'] ?? '(sin ID)'),
            'variant_count' => count($variants),
            'image_count' => count($images),
            'front_sku_compatible' => $frontSkuCompatible,
            'front_sku_base_id' => $skuBaseId,
            'front_category' => $frontCategory ?? '(sin categoría)',
            'front_category_compatible' => $frontCategoryCompatible,
            'front_subcategories' => $validSubcategoryTags,
            'front_subcategory_source' => $subcategorySource,
            'front_marker_present' => $internalMarkerPresent,
            'variants' => $variantReports,
            'images' => $imageReports,
            'issues' => array_values(array_unique($issues)),
        ];
    }

    private function optionValue(array $optionsByName, array $acceptedNames): string
    {
        foreach ($acceptedNames as $name) {
            if (($optionsByName[$name] ?? '') !== '') {
                return $optionsByName[$name];
            }
        }

        return '';
    }
}
