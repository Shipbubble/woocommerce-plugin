<?php
/**
 * Run with: php tests/php/package-items-sku-test.php
 *
 * Check that the fetch_rates package items carry each product's SKU.
 */
define('ABSPATH', __DIR__ . '/');
define('WC_SHIPBUBBLE_ID', 'woocommerce_shipbubble_shipping_services_settings');
define('SHIPBUBBLE_BASE_URL', 'https://api.example.test/v1/shipping');
define('SHIPBUBBLE_EP_REQUEST_TIMEOUT', 30);

$sent = array();

function get_option($name, $default = false) { return array(); }
function shipbubble_wc_options_default() { return array(); }
function esc_url_raw($url) { return $url; }
function shipbubble_get_token() { return 'token'; }
function shipbubble_get_address_code() { return 'sender-code'; }
function shipbubble_get_store_category() { return 'category'; }
function shipbubble_get_currency_code() { return 'NGN'; }
function shipbubble_set_package_dimensions($weight) { return array('length' => 1, 'width' => 1, 'height' => 1); }
function shipbubble_base_response($status = 'failed', $message = '') { return json_encode(array('status' => $status)); }
function is_wp_error($thing) { return false; }
function wp_safe_remote_post($url, $args)
{
	$GLOBALS['sent'] = $args['body'];
	return array('body' => '{"status":"success"}', 'code' => 200);
}
function wp_remote_retrieve_body($response) { return $response['body']; }
function wp_remote_retrieve_response_code($response) { return $response['code']; }
function expect_same($expected, $actual, $message)
{
	if ($expected !== $actual) {
		throw new RuntimeException($message . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
	}
}

require dirname(__DIR__, 2) . '/includes/endpoints.php';

$item = array('name' => 'Shirt', 'description' => 'Cotton', 'weight' => 1, 'price' => 100, 'quantity' => 2);
shipbubble_get_shipping_rates('receiver-code', array('data' => array(
	$item + array('sku' => ' SHIRT-RED-M '),
	$item + array('sku' => ''),
	$item,
)));

$packages = $sent['package_items'];
expect_same('SHIRT-RED-M', $packages[0]['sku'], 'A product SKU must be sent, trimmed');
expect_same(false, array_key_exists('sku', $packages[1]), 'An empty SKU must be left out');
expect_same(false, array_key_exists('sku', $packages[2]), 'A missing SKU must be left out');
expect_same('2', $packages[0]['quantity'], 'Existing package fields must be unchanged');

echo "Package item SKU checks passed.\n";
