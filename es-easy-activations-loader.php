<?php if (!defined('ABSPATH')) die();

/** Load All Required Files */

/** Loading Database */
include_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'classes/es-easy-activations-db.php';

/** Loading Encryptor */
include_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'classes/es-easy-activations-encryptor.php';

/** Load Maya API Class */
include_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'classes/es-easy-activations-maya-api.php';

/** Load Leader API Class */
include_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'classes/es-easy-activations-dealer-api.php';

/** Load Email Class */
include_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'classes/es-easy-activations-email.php';

include_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'includes/es-easy-activations-order-complete.php';

if(is_admin()){

    function bs_easy_activations_enqueue_custom_admin_styles() {
        wp_enqueue_style('bs-easy-activations-custom-admin-style', ES_EASY_ACTIVATIONS_PLUGIN_URL . 'assets/api.css');
    }
    add_action('admin_enqueue_scripts', 'bs_easy_activations_enqueue_custom_admin_styles');

    /** Add API option to product edit page */
    include_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'admin/es-easy-activations-product-api-option.php';

    //include_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'admin/es-easy-activations-order-box.php';

    /** Settings Page */
    include_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'admin/es-easy-activations-settings-page.php';

    /** Home Page */
    include_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'admin/es-easy-activations-home-page.php';
}