<?php if (!defined('ABSPATH')) die();

use Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController;

if (!class_exists('ES_Easy_Activations_Settings_Page')) {

    class ES_Easy_Activations_Settings_Page
    {

        private $message = '';
        public function __construct()
        {
            add_action('admin_menu', array($this, 'add_page'));
            add_action('add_meta_boxes', array($this, 'order_meta_box'));
            add_action('admin_enqueue_scripts', array($this, 'order_css'));
        }

        function order_css()
        {
            wp_enqueue_style('ES_Easy_Activations_orderCSS', trailingslashit(ES_EASY_ACTIVATIONS_PLUGIN_URL) . 'assets/order.css', array(), null, 'all');
        }

        public function order_meta_box()
        {

            $screen = class_exists('\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController') && wc_get_container()->get(CustomOrdersTableController::class)->custom_orders_table_usage_is_enabled()
                ? wc_get_page_screen_id('shop-order')
                : 'shop_order';
            add_meta_box(
                'esim_data_box',
                'eSIM Details',
                'esim_data_box_render',
                $screen,
                'normal',
                'core'
            );

            function esim_data_box_render($post)
            {
                $order = wc_get_order($post->ID);
                $order_id = $order->get_id();
                global $wpdb;
                $esim_table = $wpdb->prefix . 'es_easy_activations_esim_data';
                $maya_sql = "SELECT sim_data 
				FROM $esim_table 
				WHERE order_id = '$order_id' 
				AND provider = 'maya' 
				AND (status = 'created' OR status = 'email-sent')";
                $maya_results = $wpdb->get_results($maya_sql);
                $dealer_sql = "SELECT sim_data 
                FROM $esim_table 
                WHERE order_id = '$order_id' 
                AND provider = 'dealer' 
                AND (status = 'created' OR status = 'email-sent')";
                $maya_results = $wpdb->get_results($maya_sql);
                $dealer_results = $wpdb->get_results($dealer_sql);
                echo '<pre>';
                print_r(json_decode($dealer_results[0]->sim_data));
                //print_r($dealer_results);
                echo '</pre>';
                echo '<pre>';
                print_r(json_decode($maya_results[0]->sim_data));
                echo '</pre>';
?>
                <div class="metabox-wrap">
                    <?php if (!empty($maya_results)): ?>
                        <table class="esim-data">
                            <tr>
                                <th>
                                    <?php echo 'Provider'; ?>
                                </th>
                                <td>
                                    <?php echo 'Maya'; ?>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <hr>
                                </td>
                            </tr>
                            <?php foreach ($maya_results as $esim): $esim_body = json_decode($esim->sim_data)->maya->success; ?>
                                <tr>
                                    <th>
                                        <?php echo 'ICCID:'; ?>
                                    </th>
                                    <td>
                                        <?php echo $esim_body->iccid; ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        <?php echo 'Service Status:'; ?>
                                    </th>
                                    <td>
                                        <?php echo ucwords($esim_body->service_status); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <th>
                                        <?php echo 'Date Assigned:'; ?>
                                    </th>
                                    <td>
                                        <?php echo date('F j ,Y', strtotime($esim_body->date_assigned)); ?>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan="2">
                                        <hr>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                    <?php if (count($dealer_results) > 0): ?>
                        <table class="esim-data">
                            <tr>
                                <th>
                                    <?php echo 'Provider'; ?>
                                </th>
                                <td>
                                    <?php echo 'Dealer'; ?>
                                </td>
                            </tr>
                            <tr>
                                <td colspan="2">
                                    <hr>
                                </td>
                            </tr>
                            <?php foreach ($dealer_results as $esim): $esim_body = json_decode($esim->sim_data)->dealer->success; ?>
                                <?php foreach ($esim_body as $sim): ?>
                                    <tr>
                                        <th>
                                            <?php echo 'ICCID:'; ?>
                                        </th>
                                        <td>
                                            <?php echo $sim->iccid; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>
                                            <?php echo 'Order ID:'; ?>
                                        </th>
                                        <td>
                                            <?php echo $sim->reference_Id; ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>
                                            <?php echo 'Service Status:'; ?>
                                        </th>
                                        <td>
                                            <?php echo ucwords($sim->esim_status);
                                            ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>
                                            <?php echo 'IMEI Number:'; ?>
                                        </th>
                                        <td>
                                            <?php echo $sim->imei_number;
                                            ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>
                                            <?php echo 'Start Date:'; ?>
                                        </th>
                                        <td>
                                            <?php echo date('F j ,Y', strtotime($sim->start_date));
                                            ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>
                                            <?php echo 'End Date:'; ?>
                                        </th>
                                        <td>
                                            <?php echo date('F j ,Y', strtotime($sim->end_date));
                                            ?>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td colspan="2">
                                            <hr>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        </table>
                    <?php endif; ?>
                </div>
            <?php
            }
        }

        public function loadAssets()
        {
            wp_enqueue_style('settingsStyle', ES_EASY_ACTIVATIONS_PLUGIN_URL . 'assets/admin.css', array(), '1.0');
        }

        public function add_page()
        {
            add_menu_page(
                'Easy Activations',
                'Easy Activations',
                'manage_options',
                'easy-activations',
                array($this, 'render_page'),
                'dashicons-admin-site',
                79
            );

            $settingsHook = add_submenu_page(
                'easy-activations',
                'Easy Activations Settings',
                'Settings',
                'manage_options',
                'easy-activations',
                array($this, 'render_page')
            );

            add_action("load-{$settingsHook}", array($this, 'loadAssets'));
        }

        // Render Page
        public function render_page()
        {
            if (isset($_POST['isformsubmited'])) $this->handleFormSubmit();

            ?>
            <div class="wrap">
                <div class="bs-container bs-pt-10">
                    <h1>Easy Activations Settings</h1>

                    <?php echo $this->message ?>

                    <div class="bs-mt-20 bs-area bs-border">

                        <?php

                        $encryptor = new ES_Easy_Activations_Encryptor();
                        $maya_api = get_option('es_easy_activations_maya_api');
                        $maya_key = $maya_secret = '';
                        if ($maya_api['key']) {
                            $maya_key = $encryptor->decrypt($maya_api['key']);
                            $maya_secret = $encryptor->decrypt($maya_api['secret']);
                        }


                        $dealer_api = get_option('es_easy_activations_dealer_api');
                        $dealer_username = $dealer_password = '';
                        if ($dealer_api['username']) {
                            $dealer_username = $encryptor->decrypt($dealer_api['username']);
                            $dealer_password = $encryptor->decrypt($dealer_api['password']);
                        }

                        $email_server = get_option('es_easy_activations_email_server', '');
                        ?>

                        <form method="post">
                            <div class="bs-row settings-api-area">
                                <div class="bs-col-12">
                                    <h2 class="text-center">Maya API</h2>
                                </div>
                                <div class="bs-col-8 bs-offset-2">
                                    Key: <input type="text" class="bs-input" name="maya_key" placeholder="Maya API Key" value="<?php echo $maya_key ?>" /> <br><br>
                                    Secret: <input type="text" class="bs-input" name="maya_secret" placeholder="Maya API Secret" value="<?php echo $maya_secret ?>" /> <br><br>
                                </div>
                            </div>

                            <div class="bs-row settings-api-area bs-mt-15">
                                <div class="bs-col-12">
                                    <h2 class="text-center">Dealer API</h2>
                                </div>
                                <div class="bs-col-8 bs-offset-2">
                                    Username: <input type="text" class="bs-input" name="dealer_username" placeholder="Dealer API Username" value="<?php echo $dealer_username ?>" /> <br><br>
                                    Password: <input type="text" class="bs-input" name="dealer_password" placeholder="Dealer API Password" value="<?php echo $dealer_password ?>" />
                                </div>
                            </div>

                            <div class="bs-row settings-api-area bs-mt-15">
                                <div class="bs-col-12">
                                    <h2 class="text-center">Email Server</h2>
                                </div>
                                <div class="bs-col-8 bs-offset-2">
                                    <input type="text" class="bs-input" name="email_server" placeholder="Email Server URL" value="<?php echo $email_server ?>" />
                                </div>
                            </div>

                            <div class="bs-row bs-mt-20">
                                <div class="bs-col-12 text-center">
                                    <input type="submit" class="bs-button-secondary bs-button" value="Save Settings" />
                                </div>
                            </div>

                            <input type="hidden" name="isformsubmited" value="yes" />
                            <?php wp_nonce_field('esActivations', 'bsx_nonce'); ?>
                        </form>
                    </div>

                </div>
            </div>
<?php
        }

        private function handleFormSubmit()
        {
            if (wp_verify_nonce(sanitize_text_field($_POST['bsx_nonce']), 'esActivations') && current_user_can('manage_options')) {


                $encryptor = new ES_Easy_Activations_Encryptor();

                /** Update settings */

                $maya_key =  $_POST['maya_key'] ? $encryptor->encrypt(sanitize_text_field($_POST['maya_key'])) : '';
                $maya_secret =  $_POST['maya_secret'] ? $encryptor->encrypt(sanitize_text_field($_POST['maya_secret'])) : '';
                $dealer_username =  $_POST['dealer_username'] ? $encryptor->encrypt(sanitize_text_field($_POST['dealer_username'])) : '';
                $dealer_password =  $_POST['dealer_password'] ? $encryptor->encrypt(sanitize_text_field($_POST['dealer_password'])) : '';

                $email_server = $_POST['email_server'] ? $_POST['email_server'] : '';

                update_option('es_easy_activations_maya_api', ['key' => $maya_key, 'secret' => $maya_secret]);
                update_option('es_easy_activations_dealer_api', ['username' => $dealer_username, 'password' => $dealer_password]);
                update_option('es_easy_activations_email_server', $email_server);

                $this->message = "<div class='bs-alert bs-alert-success' style='padding: 17px;font-size: 16px;margin-top: 17px;'>Settings Updated</div>";
            } else {
                $this->message = "<div class='bs-alert bs-alert-danger' style='padding: 17px;font-size: 16px;margin-top: 17px;'>Unauthorized request!</div>";
            }
        }
    }
}

new ES_Easy_Activations_Settings_Page();
