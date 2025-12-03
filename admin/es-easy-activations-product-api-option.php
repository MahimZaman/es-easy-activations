<?php if (!defined('ABSPATH')) die();

class ES_Easy_Activations_Product_Option
{
    public function __construct()
    {
        /** Add API tab */
        add_filter('woocommerce_product_data_tabs', array($this, 'add_api_tab'));

        /** Load HTML content for the tab */
        add_action('woocommerce_product_data_panels', array($this, 'add_api_tab_content'));

        /** Save API option */
        add_action('woocommerce_process_product_meta', array($this, 'save_api_option'));

    } 

    public function add_api_tab($tabs){
        $tabs['api_tab'] = array(
            'label'    => __('API Settings', 'woocommerce'), // The label of the tab
            'target'   => 'es_easy_activations_api_options', // Target ID for the tab content
            'class'    => array('show_if_product'), // Tab visibility (can restrict to product types)
            'priority' => 1, // Position of the tab
        );
        return $tabs;
    }

    public function add_api_tab_content(){
        global $post ;
        ?>
    <div id="es_easy_activations_api_options" class="panel woocommerce_options_panel">
        <div class="options_group">
            <?php 
                woocommerce_wp_select(array(
                    'id'          => '_es_easy_activations_api_option', // Custom field id
                    'label'       => __('API', 'woocommerce'), // Label displayed in the admin panel
                    'description' => __('Select whether to use the Maya or Dealer API for this product.', 'woocommerce'),
                    'options'     => array(
                        'none' => 'None',
                        'maya'   => __('Maya API', 'woocommerce'),
                        'dealer' => __('Dealer API', 'woocommerce'),
                    ),
                    'desc_tip'    => true, // Enable a tooltip for the description
                ));
            ?>
        </div>
        <?php
            woocommerce_wp_text_input(
                array(
                    'id' => '_es_easy_activations_region',
                    'value' => get_post_meta( $post->ID, '_es_easy_activations_region', true ),
                    'label' => __('Region'),
                    'type' => 'text'
                )
            );
            woocommerce_wp_text_input(
                array(
                    'id' => '_es_easy_activations_sku',
                    'value' => get_post_meta( $post->ID, '_es_easy_activations_sku', true ),
                    'label' => __('Global SKU'),
                    'type' => 'text'
                )
            );
            
        ?>
    </div>
        <?php 
    }

    public function save_api_option($post_id){
        $api_option = isset($_POST['_es_easy_activations_api_option']) ? sanitize_text_field($_POST['_es_easy_activations_api_option']) : '';
        update_post_meta($post_id, '_es_easy_activations_api_option', $api_option);

        if(isset($_POST['_es_easy_activations_region'])){
            update_post_meta($post_id, '_es_easy_activations_region', sanitize_text_field( $_POST['_es_easy_activations_region'] ));
        }

        if(isset($_POST['_es_easy_activations_sku'])){
            update_post_meta($post_id, '_es_easy_activations_sku', sanitize_text_field( $_POST['_es_easy_activations_sku'] ));
        }
    }
}

new ES_Easy_Activations_Product_Option();
