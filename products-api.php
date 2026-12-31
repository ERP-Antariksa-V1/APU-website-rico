<?php

const RICO_PRODUCTS_API = 'https://antariksapu.com/api/products?brand=1';
const RICO_PRODUCTS_CACHE_FILE = __DIR__ . '/cache/products.json';
const RICO_PRODUCTS_CACHE_TTL = 900;

function load_cached_rico_products(bool $allowStale = false): array
{
    if (! is_readable(RICO_PRODUCTS_CACHE_FILE)) {
        return [];
    }

    $age = time() - (int) filemtime(RICO_PRODUCTS_CACHE_FILE);
    if (! $allowStale && $age > RICO_PRODUCTS_CACHE_TTL) {
        return [];
    }

    $decoded = json_decode((string) file_get_contents(RICO_PRODUCTS_CACHE_FILE), true);

    return is_array($decoded) ? $decoded : [];
}

function save_rico_products_cache(array $products): void
{
    if ($products === []) {
        return;
    }

    $dir = dirname(RICO_PRODUCTS_CACHE_FILE);
    if (! is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }

    @file_put_contents(RICO_PRODUCTS_CACHE_FILE, json_encode($products));
}

function fetch_rico_products(): array
{
    $cached = load_cached_rico_products();
    if ($cached !== []) {
        return $cached;
    }

    $json = false;
    if (function_exists('curl_init')) {
        $ch = curl_init(RICO_PRODUCTS_API);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_FOLLOWLOCATION => true,
        ]);
        $json = curl_exec($ch);
        curl_close($ch);
    }
    if ($json === false || $json === '') {
        $ctx = stream_context_create(['http' => ['timeout' => 15]]);
        $json = @file_get_contents(RICO_PRODUCTS_API, false, $ctx);
    }
    if ($json === false || $json === '') {
        return load_cached_rico_products(true);
    }

    $decoded = json_decode($json, true);
    if (! is_array($decoded) || empty($decoded['success']) || empty($decoded['data'])) {
        return load_cached_rico_products(true);
    }

    $products = [];
    foreach ($decoded['data'] as $row) {
        if (!is_array($row)) {
            continue;
        }
        $products[] = [
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'price' => (float) ($row['price'] ?? 0),
            'unit' => (string) ($row['primary_unit']['name'] ?? ''),
            'image' => (string) ($row['image_url'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
        ];
    }

    usort($products, static fn ($a, $b) => $a['id'] <=> $b['id']);

    save_rico_products_cache($products);

    return $products;
}

function create_product_tabs(array $products): string
{
    $tabs = '';
    foreach ($products as $index => $product) {
        $active_class = $index === 0 ? 'active' : '';
        $aria_expanded = $index === 0 ? 'true' : 'false';
        $product_id = 'product' . $product['id'];
        $name = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8');
        $tabs .= "
                <li class=\"$active_class\">
                    <a data-toggle=\"tab\" href=\"#$product_id\" aria-expanded=\"$aria_expanded\">
                        {$name}
                    </a>
                </li>
            ";
    }
    return $tabs;
}

function create_product_contents(array $products): string
{
    $contents = '';
    foreach ($products as $index => $product) {
        $active_class = $index === 0 ? 'active in' : 'fade';
        $product_id = 'product' . $product['id'];
        $price = number_format($product['price'], 0, ',', '.');
        $name = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8');
        $description = htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8');
        $image = htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8');
        $unit = htmlspecialchars($product['unit'], ENT_QUOTES, 'UTF-8');
        $id = (int) $product['id'];
        $price_raw = $product['price'];
        $contents .= "
                <div id=\"$product_id\" class=\"tab-pane $active_class\">
                    <div class=\"row\">
                        <div class=\"info title\">
                            <div class=\"thumb col-md-6\">
                                <img src=\"{$image}\" alt=\"{$name}\">
                            </div>
                            <div class=\"col-md-6\">
                                <h3 style=\"margin-bottom: 5px !important;\">{$name}</h3>
                                <b style=\"color: #004080;\">Rp.$price</b>
                                <p style=\"margin-top: 12px;\">
                                    {$description}
                                </p>
                                <a class=\"btn btn-theme border btn-md add-to-cart\" href=\"#\" data-unit=\"{$unit}\" data-id=\"{$id}\" data-name=\"{$name}\" data-price=\"{$price_raw}\" data-image=\"{$image}\"><i class=\"fa fa-cart-plus\" style=\"margin-right: 10px;\"></i>Add to cart</a>
                            </div>
                        </div>
                    </div>
                </div>
            ";
    }
    return $contents;
}

function create_footer_product_links(array $products): string
{
    $html = '';
    foreach ($products as $product) {
        $name = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8');
        $html .= '<li><a class="smooth-menu" href="#produk"><i class="fas fa-arrow-right"></i> ' . $name . '</a></li>';
    }
    return $html;
}