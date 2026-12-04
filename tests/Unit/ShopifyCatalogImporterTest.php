<?php

use App\Services\ShopifyCatalogImporter;

function shopifyImporterProductFixture(): array
{
    return [
        'variants' => [
            'nodes' => [[
                'id' => 'gid://shopify/ProductVariant/201',
                'sku' => 'SIENNA-1-V1',
                'selectedOptions' => [
                    ['name' => 'Size', 'value' => 'CH'],
                    ['name' => 'Color', 'value' => 'Beige'],
                ],
            ]],
        ],
        'images' => [
            'nodes' => [],
        ],
    ];
}

it('associates Shopify images with their color variants', function () {
    $product = shopifyImporterProductFixture();
    $product['variants']['nodes'][] = [
        'id' => 'gid://shopify/ProductVariant/202',
        'sku' => 'SIENNA-1-V2',
        'selectedOptions' => [
            ['name' => 'Size', 'value' => 'CH'],
            ['name' => 'Color', 'value' => 'Negro'],
        ],
    ];
    $product['images']['nodes'] = [
        [
            'url' => 'https://cdn.shopify.com/s/files/1/files/01-frontal-beige.jpg',
            'altText' => 'Frontal beige',
            'width' => 1200,
            'height' => 1600,
        ],
        [
            'url' => 'https://cdn.shopify.com/s/files/1/files/02-frontal-negro.webp',
            'altText' => 'Frontal negro',
            'width' => 1200,
            'height' => 1600,
        ],
    ];

    $plan = (new ShopifyCatalogImporter())->planImages($product);

    expect($plan['issues'])->toBe([])
        ->and($plan['images'])->toHaveCount(2)
        ->and($plan['images'][0]['variant_gid'])->toBe('gid://shopify/ProductVariant/201')
        ->and($plan['images'][1]['variant_gid'])->toBe('gid://shopify/ProductVariant/202')
        ->and($plan['images'][1]['sort_order'])->toBe(1);
});

it('blocks ambiguous multi-color image associations', function () {
    $product = shopifyImporterProductFixture();
    $product['variants']['nodes'][] = [
        'id' => 'gid://shopify/ProductVariant/202',
        'sku' => 'SIENNA-1-V2',
        'selectedOptions' => [
            ['name' => 'Size', 'value' => 'CH'],
            ['name' => 'Color', 'value' => 'Negro'],
        ],
    ];
    $product['images']['nodes'] = [[
        'url' => 'https://cdn.shopify.com/s/files/1/files/product-front.jpg',
        'altText' => 'Frontal',
        'width' => 1200,
        'height' => 1600,
    ]];

    $plan = (new ShopifyCatalogImporter())->planImages($product);

    expect($plan['images'])->toBe([])
        ->and($plan['issues'])->toContain(
            'No se pudo asociar de forma inequívoca la imagen 1 con un color.',
            'No hay imágenes asociables para importar.'
        );
});

it('does not match color names embedded in unrelated words', function () {
    $product = shopifyImporterProductFixture();
    $product['variants']['nodes'][0]['selectedOptions'][1]['value'] = 'Red';
    $product['variants']['nodes'][] = [
        'id' => 'gid://shopify/ProductVariant/202',
        'sku' => 'SIENNA-1-V2',
        'selectedOptions' => [
            ['name' => 'Size', 'value' => 'CH'],
            ['name' => 'Color', 'value' => 'Blue'],
        ],
    ];
    $product['images']['nodes'] = [[
        'url' => 'https://cdn.shopify.com/s/files/1/files/product-front.jpg',
        'altText' => 'Featured image',
        'width' => 1200,
        'height' => 1600,
    ]];

    $plan = (new ShopifyCatalogImporter())->planImages($product);

    expect($plan['images'])->toBe([])
        ->and($plan['issues'])->toContain(
            'No se pudo asociar de forma inequívoca la imagen 1 con un color.'
        );
});

it('blocks image URLs outside Shopify CDN and invalid dimensions', function () {
    $product = shopifyImporterProductFixture();
    $product['images']['nodes'] = [
        [
            'url' => 'https://example.com/image.jpg',
            'altText' => 'Vestido beige',
            'width' => 1200,
            'height' => 1600,
        ],
        [
            'url' => 'https://cdn.shopify.com/s/files/1/files/beige.jpg',
            'altText' => 'Vestido beige',
            'width' => 5000,
            'height' => 1600,
        ],
    ];

    $plan = (new ShopifyCatalogImporter())->planImages($product);

    expect($plan['images'])->toBe([])
        ->and($plan['issues'])->toContain(
            'Imagen 1 no usa un URL HTTPS de cdn.shopify.com.',
            'Imagen 2 tiene dimensiones ausentes o excede 4096x4096.'
        );
});

it('maps an unlabelled image when the product has a single color', function () {
    $product = shopifyImporterProductFixture();
    $product['images']['nodes'] = [[
        'url' => 'https://cdn.shopify.com/s/files/1/files/01-front.jpg',
        'altText' => 'Vestido',
        'width' => 1200,
        'height' => 1600,
    ]];

    $plan = (new ShopifyCatalogImporter())->planImages($product);

    expect($plan['issues'])->toBe([])
        ->and($plan['images'][0]['variant_gid'])->toBe('gid://shopify/ProductVariant/201');
});
