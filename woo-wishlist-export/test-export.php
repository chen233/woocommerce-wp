<?php
/**
 * Test Export Functionality
 * Access: http://localhost:8080/wp-content/plugins/woo-wishlist-export/test-export.php?key=XHUPNB
 */

// Simulate WordPress environment
define('ABSPATH', '../../../');
require_once ABSPATH . 'wp-config.php';

// Check if key parameter is provided
if (!isset($_GET['key'])) {
    die('Please provide wishlist key parameter, example: ?key=XHUPNB');
}

$key = sanitize_text_field($_GET['key']);

// Check if WPC Smart Wishlist is available
if (!class_exists('WPCleverWoosw')) {
    die('WPC Smart Wishlist plugin not activated');
}

// Get wishlist products
$products = WPCleverWoosw::get_ids($key);

if (empty($products)) {
    die('Wishlist is empty or key is invalid');
}

echo '<h2>Wishlist Product Information (Key: ' . esc_html($key) . ')</h2>';
echo '<p>Found ' . count($products) . ' products</p>';

echo '<table border="1" cellpadding="5" cellspacing="0" style="border-collapse: collapse; width: 100%;">';
echo '<tr style="background-color: #f0f0f0;">';
echo '<th>Product ID</th><th>Product Code</th><th>Brand Name</th><th>Product Name</th><th>Price</th><th>Note</th><th>Inquiry Quantity (Ctns)</th>';
echo '</tr>';

foreach ($products as $product_id => $product_data) {
    $product = wc_get_product($product_id);
    
    if (!$product) {
        continue;
    }
    
    $sku = $product->get_sku() ?: 'ID-' . $product_id;
    $name = $product->get_name();
    
    // Get brand name
    $brand_name = '';
    $brand_attribute = $product->get_attribute('brand');
    if (!empty($brand_attribute)) {
        $brand_name = $brand_attribute;
    } else {
        $brand_terms = wp_get_post_terms($product_id, 'product_brand', array('fields' => 'names'));
        if (!empty($brand_terms) && !is_wp_error($brand_terms)) {
            $brand_name = implode(', ', $brand_terms);
        } else {
            $brand_meta = get_post_meta($product_id, '_brand', true);
            if (!empty($brand_meta)) {
                $brand_name = $brand_meta;
            } else {
                $brand_meta = get_post_meta($product_id, 'brand', true);
                if (!empty($brand_meta)) {
                    $brand_name = $brand_meta;
                }
            }
        }
    }
    
    echo '<tr>';
    echo '<td>' . $product_id . '</td>';
    echo '<td>' . esc_html($sku) . '</td>';
    echo '<td>' . esc_html($brand_name) . '</td>';
    echo '<td>' . esc_html($name) . '</td>';
    echo '<td></td>'; // Price - empty
    echo '<td></td>'; // Note - empty
    echo '<td></td>'; // Inquiry Quantity (Ctns) - empty
    echo '</tr>';
}

echo '</table>';

echo '<br><p><strong>Test Export Links:</strong></p>';
echo '<p><a href="' . admin_url('admin-ajax.php') . '?action=export_wishlist&key=' . $key . '&format=csv&nonce=' . wp_create_nonce('wishlist_export_nonce') . '" target="_blank">Export CSV</a></p>';
echo '<p><a href="' . admin_url('admin-ajax.php') . '?action=export_wishlist&key=' . $key . '&format=excel&nonce=' . wp_create_nonce('wishlist_export_nonce') . '" target="_blank">Export Excel</a></p>';
?>