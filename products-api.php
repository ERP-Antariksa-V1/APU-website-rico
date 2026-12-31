<?php

const RICO_PRODUCTS_API = 'https://antariksapu.com/api/products?brand=1';

function fetch_rico_products(): array
{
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
        return [];
    }

    $decoded = json_decode($json, true);
    if (!is_array($decoded) || empty($decoded['success']) || empty($decoded['data'])) {
        return [];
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
        $anchor = 'product' . (int) $product['id'];
        $name = htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8');
        $html .= '<li><a href="#' . $anchor . '"><i class="fas fa-arrow-right"></i> ' . $name . '</a></li>';
    }
    return $html;
}