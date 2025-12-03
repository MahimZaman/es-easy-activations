<?php

$es_order_data = [
    "status" => $order->get_status(),
    "currency" => $order->get_currency(),
    "payment_method" => $order->get_payment_method(),
    "payment_method_title" => $order->get_payment_method_title(),
    "set_paid" => $order->is_paid(),

    "billing" => [
        "first_name" => $order->get_billing_first_name(),
        "last_name" => $order->get_billing_last_name(),
        "company" => $order->get_billing_company(),
        "address_1" => $order->get_billing_address_1(),
        "address_2" => $order->get_billing_address_2(),
        "city" => $order->get_billing_city(),
        "state" => $order->get_billing_state(),
        "postcode" => $order->get_billing_postcode(),
        "country" => $order->get_billing_country(),
        "email" => $order->get_billing_email(),
        "phone" => $order->get_billing_phone()
    ],

    "shipping" => [
        "first_name" => $order->get_shipping_first_name(),
        "last_name" => $order->get_shipping_last_name(),
        "company" => $order->get_shipping_company(),
        "address_1" => $order->get_shipping_address_1(),
        "address_2" => $order->get_shipping_address_2(),
        "city" => $order->get_shipping_city(),
        "state" => $order->get_shipping_state(),
        "postcode" => $order->get_shipping_postcode(),
        "country" => $order->get_shipping_country(),
        "phone" => '' // WooCommerce doesn't store phone for shipping by default
    ],

    "line_items" => array_map(function ($item) {
        return [
            "product_id" => $item->get_product_id(),
            "product_name" => $item->get_name(),
            "quantity" => $item->get_quantity(),
            "subtotal" => wc_format_decimal($item->get_subtotal(), 2),
            "subtotal_tax" => wc_format_decimal($item->get_subtotal_tax(), 2),
            "total" => wc_format_decimal($item->get_total(), 2),
            "total_tax" => wc_format_decimal($item->get_total_tax(), 2),
            "taxes" => $item->get_taxes(),
            "meta_data" => $item->get_meta_data()
        ];
    }, $order->get_items()),

    "shipping_lines" => array_map(function ($shipping_item) {
        return [
            "method_id" => $shipping_item->get_method_id(),
            "method_title" => $shipping_item->get_method_title(),
            "total" => wc_format_decimal($shipping_item->get_total(), 2)
        ];
    }, $order->get_shipping_methods()),

    "fee_lines" => array_map(function ($fee_item) {
        return [
            "name" => $fee_item->get_name(),
            "total" => wc_format_decimal($fee_item->get_total(), 2)
        ];
    }, $order->get_fees()),

    "coupon_lines" => array_map(function ($coupon_item) {
        return [
            "code" => $coupon_item->get_code(),
            "discount" => wc_format_decimal($coupon_item->get_discount(), 2)
        ];
    }, $order->get_items('coupon')),

    "refunds" => array_map(function ($refund) {
        return [
            "id" => $refund->get_id(),
            "reason" => $refund->get_reason(),
            "amount" => wc_format_decimal($refund->get_amount(), 2)
        ];
    }, $order->get_refunds())
];
