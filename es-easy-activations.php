<?php
/*
Plugin Name: Easy Activations -  eSIM
Description: Easy Activations -  eSIM
Version: 1.0
Author: Mahim Zaman
Author URI: https://www.mahimzaman.com
Plugin URI: https://easyactivations.com/
Author URI: https://easyactivations.com/
*/

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

/** Constant variables */
define('ES_EASY_ACTIVATIONS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('ES_EASY_ACTIVATIONS_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('ES_EASY_ACTIVATIONS_MAYA_API_URL', 'https://api.maya.net/connectivity/v1/esim');
define('ES_EASY_ACTIVATIONS_DEALER_API_URL', 'https://easyactivations.com/v2/api/place_order');

/** Loading DB class */
require_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'classes/es-easy-activations-db.php';

/** Activation hook to set default options */
register_activation_hook(__FILE__, 'es_easy_activations_activate');
function es_easy_activations_activate()
{

    $es_key = bin2hex(random_bytes(32));

    add_option('es_easy_activations_maya_api', ['key' => '', 'secret' => '']);
    add_option('es_easy_activations_dealer_api', ['username' => '', 'password' => '']);
    add_option('es_easy_activations_ency', $es_key);
    add_option('es_easy_activations_email_server', '');

    $db = new ES_Easy_Activations_DB();
    $db->createTable();
}

/** Deactivation hook to clean up */
register_deactivation_hook(__FILE__, 'es_easy_activations_deactivate');
function es_easy_activations_deactivate()
{
    //delete_option('es_easy_activations_maya_api');
    //delete_option('es_easy_activations_dealer_api');
    //delete_option('es_easy_activations_ency');
    //delete_option('es_easy_activations_email_server');

    //$db = new ES_Easy_Activations_DB();
    //$db->removeTable();
}


register_uninstall_hook( __FILE__, 'es_easy_activations_uninstall' );

function es_easy_activations_uninstall(){
    delete_option('es_easy_activations_maya_api');
    delete_option('es_easy_activations_dealer_api');
    delete_option('es_easy_activations_ency');
    delete_option('es_easy_activations_email_server');

    $db = new ES_Easy_Activations_DB();
    $db->removeTable();
}

/** Load files */

require_once "es-easy-activations-loader.php";

// Add custom field for collecting IMEI and Start Date

function es_custom_product_options_fields()
{
    global $product;

    if (get_post_meta($product->get_id(), '_es_easy_activations_api_option', true) == 'dealer') {
        echo '<div class="es-product-custom-options">';

        // First custom field
        woocommerce_form_field('es_imei_number', array(
            'type'        => 'text',
            'class'       => array('es-product-option form-row-wide'),
            'label'       => __('IMEI Number'),
            'placeholder' => __('Enter value for IMEI number'),
            'required'    => true,
        ));

        // Second custom field
        woocommerce_form_field('es_start_date', array(
            'type'        => 'date',
            'class'       => array('es-product-option form-row-wide'),
            'label'       => __('Start Date'),
            'placeholder' => __('Enter value for start date'),
            'required'    => true,
        ));

        echo '</div>';
    }
}
add_action('woocommerce_before_variations_form', 'es_custom_product_options_fields');

// Validate the custom fields before adding to cart
function es_validate_custom_product_fields($passed, $product_id) {
    //global $product ;
    $passed = true ;
    if(get_post_meta($product_id, '_es_easy_activations_api_option', true) == 'dealer'){
        if ( empty( $_POST['es_imei_number'] ) ) {
            wc_add_notice( __( 'Please enter a value for IMEI Number' ), 'error' );
            $passed = false ;
        }
        if ( empty( $_POST['es_start_date'] ) ) {
            wc_add_notice( __( 'Please enter a value for Start Date' ), 'error' );
            $passed = false ;
        }
    }
    return $passed;
}
add_action( 'woocommerce_add_to_cart_validation', 'es_validate_custom_product_fields', 10, 3 );

// Save custom fields to cart meta
function es_save_custom_product_fields_to_cart( $cart_item_data, $product_id, $variation_id ) {
    if ( isset( $_POST['es_imei_number'] ) ) {
        $cart_item_data['es_imei_number'] = sanitize_text_field( $_POST['es_imei_number'] );
    }
    if ( isset( $_POST['es_start_date'] ) ) {
        $cart_item_data['es_start_date'] = sanitize_text_field( $_POST['es_start_date'] );
    }
    return $cart_item_data;
}
add_filter( 'woocommerce_add_cart_item_data', 'es_save_custom_product_fields_to_cart', 10, 3 );

// Display custom fields in the cart
function es_display_custom_fields_in_cart( $item_data, $cart_item ) {
    if ( isset( $cart_item['es_imei_number'] ) ) {
        $item_data[] = array(
            'name'  => __( 'IMEI Number' ),
            'value' => wc_clean( $cart_item['es_imei_number'] ),
        );
    }
    if ( isset( $cart_item['es_start_date'] ) ) {
        $item_data[] = array(
            'name'  => __( 'Start Date' ),
            'value' => wc_clean( $cart_item['es_start_date'] ),
        );
    }
    return $item_data;
}
add_filter( 'woocommerce_get_item_data', 'es_display_custom_fields_in_cart', 10, 2 );

// Save custom fields to order meta
function es_save_custom_fields_to_order_meta( $item, $cart_item_key, $values, $order ) {
    if ( isset( $values['es_imei_number'] ) ) {
        $item->add_meta_data( __( 'IMEI Number' ), $values['es_imei_number'], true );
    }
    if ( isset( $values['es_start_date'] ) ) {
        $item->add_meta_data( __( 'Start Date' ), $values['es_start_date'], true );
    }
}
add_action( 'woocommerce_checkout_create_order_line_item', 'es_save_custom_fields_to_order_meta', 10, 4 );

add_action('wp_enqueue_scripts', 'es_frontend');

function es_frontend(){
    wp_enqueue_style('esStyle', trailingslashit( ES_EASY_ACTIVATIONS_PLUGIN_URL ) . 'assets/frontend.css', array(), time(), 'all');
}

add_action('woocommerce_thankyou', function ($order_id) {
    $order = wc_get_order($order_id);
    foreach ($order->get_items() as $item_id => $item) {
        if ($item->get_variation_id()) {

            $variation_id = $item->get_variation_id();
            $variation = new WC_Product_Variation($variation_id);

            if ($variation->get_sku()) {
                $product_sku = $variation->get_sku(); // rewrite the sku
            }

            $attributes = $variation->get_attributes();
            $service_days = 7;
            echo '<pre>';
            //print_r($variation->get_variation_attributes());
            echo $product_sku ;
            echo '</pre>';
            foreach ($attributes as $attribute_name => $attribute_value) {

                if ($attribute_name === 'activation-days' || $attribute_name === 'pa_activation-days') {
                    if ($attribute_value >= 1 && $attribute_value <= 5) {
                        $service_days = 5;
                    } elseif ($attribute_value >= 6 && $attribute_value <= 7) {
                        $service_days = 7;
                    } elseif ($attribute_value >= 8 && $attribute_value <= 10) {
                        $service_days = 10;
                    } elseif ($attribute_value >= 11 && $attribute_value <= 14) {
                        $service_days = 14;
                    } elseif ($attribute_value == 15) {
                        $service_days = 15;
                    } elseif ($attribute_value >= 16 && $attribute_value <= 20) {
                        $service_days = 20;
                    } elseif ($attribute_value >= 21 && $attribute_value <= 25) {
                        $service_days = 25;
                    } elseif ($attribute_value >= 26 && $attribute_value <= 30) {
                        $service_days = 30;
                    } elseif ($attribute_value >= 31 && $attribute_value <= 45) {
                        $service_days = 45;
                    } elseif ($attribute_value >= 46 && $attribute_value <= 60) {
                        $service_days = 60;
                    }
                }

                echo $service_days;
            }
        }
    }
});