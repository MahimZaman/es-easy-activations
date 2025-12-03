<?php if (!defined('ABSPATH')) die();

if (!class_exists('ES_Easy_Activations_Home_Page')) {

    class ES_Easy_Activations_Home_Page
    {

        private $message = '';
        public function __construct()
        {
            add_action('admin_menu', array($this, 'add_page'));
        }

        public function add_page()
        {
            add_submenu_page(
                'easy-activations',
                'Easy Activations Orders', 
                'Orders',
                'manage_options',
                'easy-activations-orders',
                array($this, 'render_page'),
            );

        }

        // Render Page
        public function render_page()
        {
            if (isset($_POST['isformsubmited'])) $this->handleFormSubmit();

?>
            <div class="wrap">
                <style>
                    #order-error {
                        border: 1px solid #353535;
                        width: 100%;
                        background-color: #fff;
                    }

                    #order-error td {
                        padding: 15px;
                        font-size: 15px;
                        border-right: 1px solid #353535;
                        border-bottom: 1px solid #353535;
                    }

                    #order-error th{
                        border-bottom: 1px solid #353535;
                        border-right: 1px solid #353535;
                        font-size: 16px;
                    }
                </style>
                <div class="bs-container bs-pt-10">

                    <?php if (isset($_POST['isformsubmited'])) $this->handleFormSubmit(); ?>
                    <?php echo $this->message ?>

                    <?php
                        $db = new ES_Easy_Activations_DB();
                        $results = $db->getResults();
                    ?>

                    <div class="bs-mt-20 bs-area bs-border">

                        <table id="order-error">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>eSIM Provider</th>
                                    <th>Order Status</th>
                                    <th>Provider Data</th>
                                    <td>Created Date</td>
                                    <td>Updated Date</td>
                                    <td>Action</td>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(!empty($results)):?>
                                    <?php foreach($results as $row):?>
                                        <?php
                                            $status_color = 'orange';
                                            if($row->status === 'failed') {
                                                $status_color = 'darkred';
                                            }
                                            else if($row->status === 'email-sent'){
                                                $status_color = 'green';
                                            }
                                        ?>
                                <tr>
                                    <td><?php echo $row->order_id?></td>
                                    <td><?php echo $row->provider?></td>
                                    <td style="background-color: <?php echo $status_color?>; color: #fff"><?php echo $row->status?></td>
                                    <td>
                                        <?php echo $row->status === 'failed' ? $row->sim_data : 'Order Successfully Completed.';?>
                                    </td>
                                    <td><?php echo $row->created_at ?></td>
                                    <td><?php echo $row->updated_at ?></td>
                                    <td>
                                        <?php if($row->status === 'failed') : ?>
                                        <form method="post">
                                        <input type="hidden" name="order_id" value="<?php echo $row->order_id?>" />
                                        <input type="hidden" name="isformsubmited" value="yes" />
                                        <?php wp_nonce_field('esActivations', 'bsx_nonce'); ?>

                                        <input type="submit" class="button" value="Retry" />
                                        </form>
                                        <?php endif;?>
                                    </td>
                                </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <td colspan="4">Nothing found</td>
                                <?php endif;?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
<?php
        }

        public function handleFormSubmit(){

            if (wp_verify_nonce(sanitize_text_field($_POST['bsx_nonce']), 'esActivations') && current_user_can('manage_options') && isset($_POST['order_id'])) {
                include_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'classes/es-easy-activations-order.php';

                $order_id = sanitize_text_field($_POST['order_id']);
                $order = new ES_Easy_Activations_Order();
                $order->processOrder($order_id);
            }
            
        }
    }
}

new ES_Easy_Activations_Home_Page();
