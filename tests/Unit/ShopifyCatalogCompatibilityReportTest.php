<?php

use App\Services\ShopifyCatalogCompatibilityReport;

function shopifyCatalogProductFixture(array $overrides = []): array
{
    return array_replace([
        'id' => 'gid://shopify/Product/101',
        'title' => 'Vestido midi',
        'descriptionHtml' => '<p>Vestido de prueba</p>',
        'vendor' => 'Sienna',
        'productType' => 'vestidos',
        'status' => 'ACTIVE',
        'tags' => ['catalogo-sienna-v62', 'mujer', 'vestidos'],
        'variants' => [
            'nodes' => [
                [
                    'id' => 'gid://shopify/ProductVariant/201',
                    'sku' => 'SIENNA-1-V1',
                    'price' => '1299.00',
                    'inventoryQuantity' => 3,
                    'selectedOptions' => [
                        ['name' => 'Size', 'value' => 'CH'],
                        ['name' => 'Color', 'value' => 'Beige'],
                    ],
                ],
            ],
            'pageInfo' => ['hasNextPage' => false],
        ],
        'images' => [
            'nodes' => [['altText' => 'Vestido beige']],
            'pageInfo' => ['hasNextPage' => false],
        ],
    ], $overrides);
}

it('reports a Shopify product compatible with the current front contract', function () {
    $result = (new ShopifyCatalogCompatibilityReport())
        ->inspect(shopifyCatalogProductFixture());

    expect($result['front_sku_compatible'])->toBeTrue()
        ->and($result['front_category_compatible'])->toBeTrue()
        ->and($result['front_category'])->toBe('Mujer')
        ->and($result['front_subcategories'])->toBe(['vestidos'])
        ->and($result['front_subcategory_source'])->toBe('tags')
        ->and($result['front_marker_present'])->toBeTrue()
        ->and($result['variants'][0]['size'])->toBe('CH')
        ->and($result['variants'][0]['color'])->toBe('Beige')
        ->and($result['issues'])->toBe([]);
});

it('reports incompatible category, subcategory, duplicate SKU and invalid variant values', function () {
    $product = shopifyCatalogProductFixture([
        'productType' => 'Vestidos',
        'tags' => [],
        'variants' => [
            'nodes' => [
                [
                    'id' => 'gid://shopify/ProductVariant/201',
                    'sku' => 'VESTIDO-CH',
                    'price' => 'invalid',
                    'inventoryQuantity' => -1,
                    'selectedOptions' => [
                        ['name' => 'Size', 'value' => 'ExtraLarge'],
                        ['name' => 'Color', 'value' => str_repeat('a', 31)],
                    ],
                ],
            ],
            'pageInfo' => ['hasNextPage' => false],
        ],
    ]);

    $result = (new ShopifyCatalogCompatibilityReport())
        ->inspect($product, ['vestido-ch' => true]);

    expect($result['front_sku_compatible'])->toBeFalse()
        ->and($result['front_category_compatible'])->toBeFalse()
        ->and($result['front_category'])->toBe('(sin categoría)')
        ->and($result['front_subcategories'])->toBe([])
        ->and($result['variants'][0]['issues'])->toContain(
            'SKU duplicado en Shopify.',
            'SKU no sigue SIENNA-<id>-V<número>, esperado por el Front actual.',
            'La talla supera el máximo local de 3 caracteres.',
            'El color supera el máximo local de 30 caracteres.',
            'Precio no es positivo o no cabe en el campo local decimal(10,2).',
            'Inventario Shopify ausente o fuera del rango local; requiere revisión.'
        );
});

it('blocks tags longer than the local database limit', function () {
    $result = (new ShopifyCatalogCompatibilityReport())
        ->inspect(shopifyCatalogProductFixture([
            'tags' => [
                'catalogo-sienna-v62',
                'mujer',
                'vestidos',
                str_repeat('x', 51),
            ],
        ]));

    expect($result['issues'])->toContain(
        'Un tag supera el máximo local de 50 caracteres.'
    );
});
