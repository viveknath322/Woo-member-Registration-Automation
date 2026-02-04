<?php
defined('ABSPATH') || exit;

/**
 * Save cropped image and form data to cart
 */
add_filter('woocommerce_add_cart_item_data', function ($data, $product_id) {
    if (!has_term('ssc-member-registration', 'product_cat', $product_id)) {
        return $data;
    }

    foreach ($_POST as $key => $value) {
        if ($value && $key !== 'cropped_image_data') {
            $data[$key] = sanitize_text_field($value);
        }
    }

    // Process the cropped Base64 image
    if (!empty($_POST['cropped_image_data'])) {
        $attachment_id = mr_upload_base64_image($_POST['cropped_image_data'], "registration-temp-" . time() . ".png");
        if ($attachment_id) {
            $data['profile_picture'] = $attachment_id;
        }
    }

    return $data;
}, 10, 2);

/**
 * Ensure Trusted Partner plan is added alongside registration product.
 */
add_action('woocommerce_add_to_cart', function ($cart_item_key, $product_id) {
    if (!has_term('ssc-member-registration', 'product_cat', $product_id)) {
        return;
    }

    $plan_product_id = mr_get_trusted_partner_plan_id();
    if (!$plan_product_id || !function_exists('WC') || !WC()->cart) {
        return;
    }

    $plan_cart_id = WC()->cart->generate_cart_id($plan_product_id);
    if (!WC()->cart->find_product_in_cart($plan_cart_id)) {
        WC()->cart->add_to_cart($plan_product_id);
    }

    mr_set_trusted_partner_plan_id(0);
}, 10, 2);

/**
 * Save cart data to order item metadata
 */
add_action('woocommerce_checkout_create_order_line_item', function ($item, $key, $values) {
    foreach ($values as $k => $v) {
        $item->add_meta_data($k, $v);
    }
}, 10, 3);

/**
 * Auto-fill checkout fields from cart data
 */
add_filter('woocommerce_checkout_get_value', function ($value, $input) {
    if (!WC()->cart) return $value;
    foreach (WC()->cart->get_cart() as $cart_item) {
        if (isset($cart_item[$input])) return $cart_item[$input];
    }
    return $value;
}, 10, 2);

add_filter('woocommerce_checkout_fields', function ($fields) {
    if (!WC()->cart) return $fields;
    foreach (WC()->cart->get_cart() as $cart_item) {
        if (!isset($cart_item['first_name'])) continue;
        $fields['billing']['billing_first_name']['default'] = $cart_item['first_name'] ?? '';
        $fields['billing']['billing_last_name']['default']  = $cart_item['last_name'] ?? '';
        $fields['billing']['billing_email']['default']      = $cart_item['email'] ?? '';
        $fields['billing']['billing_phone']['default']      = $cart_item['phone_number'] ?? '';
        break;
    }
    return $fields;
});
