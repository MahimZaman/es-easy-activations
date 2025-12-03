<?php if (!defined('ABSPATH')) exit;

include_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'classes/es-easy-activations-order.php';

class ES_Easy_Activations_Order_Complete
{

    public function __construct()
    {
        error_log('Processing constructor runing: ');
        /** Disable order email */
        // add_filter('woocommerce_email_enabled_customer_processing_order', array($this, 'disable_order_email'), 10, 2);

        /** Handle Order */
        add_action('woocommerce_checkout_order_processed', array($this, 'process_order'), 10, 1);
        //add_action('woocommerce_order_status_completed', array($this, 'process_order'), 10, 1);
    }

    public function disable_order_email($enabled, $order)
    {
        error_log('Disabling email');

        if ($order->get_status() == 'processing') {
            return false; // Disable the default processing order email
        }
        return $enabled;
    }

    public function process_order($order_id){
        $order = new ES_Easy_Activations_Order();
        $order->processOrder($order_id);
    }
}

new ES_Easy_Activations_Order_Complete();



// test
// add_action('init', 'my_custom_function');

// function my_custom_function() {
//     $order_id = 2793;
//     $order = wc_get_order($order_id);

//     if ( $order ) {
//         // Proceed with your code
//         foreach ($order->get_items() as $item_id => $item) {
//             if($item->get_variation_id()){
//                 $variation_id = $item->get_variation_id();
//                 $variation = wc_get_product($variation_id);
//                 $attributes = $variation->get_attributes();
        
//                 foreach ($attributes as $attribute_name => $attribute_value) {
//                     echo $attribute_name . ': ' . $attribute_value . '<br>';
//                 }
//             }
//         }
//     } else {
//         echo 'Order not found or invalid.';
//     }

//     die();
// }


