<?php if (!defined('ABSPATH')) exit;

class ES_Easy_Activations_Order
{

    public function processOrder($order_id)
    {
        $order = wc_get_order($order_id);

        error_log('Processing order: ' . $order_id);

        $order = wc_get_order($order_id);

        $db = new ES_Easy_Activations_DB();
        $maya = new ES_Easy_Activations_Maya_API();
        $dealer = new ES_Easy_Activations_Dealer_API();
        $email_obj = new ES_Easy_Activations_Email();
        $status = 'failed';

        include_once ES_EASY_ACTIVATIONS_PLUGIN_PATH . 'includes/es-easy-activations-emailer-array.php'; // will include $es_order_data

        $dataForEmail = [];
        $dataForDB = [];

        if ($order) {
            $first_name = $order->get_billing_first_name();
            $last_name = $order->get_billing_last_name();
            $email = $order->get_billing_email();
            $contact_number = $order->get_billing_phone();
            $dealerData = [
                "user" => [
                    "first_name" => $first_name,
                    "last_name" =>  $last_name,
                    "email" =>  $email,
                    "contact_number" =>  $contact_number
                ]
            ];
            foreach ($order->get_items() as $item_id => $item) {
                $product_id = $item->get_product_id();
                $product_qty = $item->get_quantity();

                $product = wc_get_product($product_id);

                if ($product) {
                    // Get the SKU
                    $product_sku = get_post_meta($product_id, '_es_easy_activations_sku', true);
                    $esim_region = get_post_meta($product_id, '_es_easy_activations_region', true);

                    $api_option = get_post_meta($product_id, '_es_easy_activations_api_option', true);
                    $status = 'failed';
                    $api_option = $api_option ? $api_option  : 'maya';

                    $dataToSend = [];

                    $service_days = 7;

                    $start_date = wc_get_order_item_meta($item_id, 'Start Date', true);
                    $imei_number = wc_get_order_item_meta($item_id, 'IMEI Number', true);

                    $response = '';
                    if ($item->get_variation_id()) {

                        $variation_id = $item->get_variation_id();
                        $variation = wc_get_product($variation_id);

                        if ($variation->get_sku()) {
                            $product_sku = $variation->get_sku();
                        }

                        $attributes = $variation->get_attributes();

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
                        }
                    }

                    if ($api_option === 'dealer') {
                        $dealerData['products'][] = array(
                            "sku" => $product_sku,
                            "service_days" => $service_days,
                            "product_qty" => $product_qty,
                            "start_date" => $start_date,
                            "imei_number" => $imei_number,
                        );
                    } else if ($api_option === 'maya') {
                        // Save customer data to the database 
                        $dataToSend = [
                            "plan_type_id" => $product_sku,
                            "tag" => "",
                            "region" => $esim_region
                        ];

                        $response = $maya->createESIM($dataToSend);
                        $dataForDB = ['maya' => $response];
                        if (isset($response['success'])) {
                            $status = 'created';
                            $esim = $response['success'];
                            $dataForEmail = [];
                            $dataForEmail['provider'] = 'maya';
                            $dataForEmail['order_id'] = $order_id;
                            $dataForEmail['iccid'] = $esim->iccid;
                            $dataForEmail['qr_image'] = 'https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=' . $esim->activation_code;
                            $dataForEmail['qr_code'] = $esim->activation_code;

                            $dataForEmail['smdp_address'] = $esim->smdp_address;
                            $dataForEmail['activation_code'] = $esim->manual_code;

                            $dataForEmail['start_date'] = $esim->date_assigned;
                            $dataForEmail['end_date'] = 'none';
                            $dataForEmail['phone_number'] = '';
                            $dataForEmail['esim_status'] = $esim->service_status;
                            $dataForEmail['order_data'] = $es_order_data;
                        }

                        /** Sending email */
                        if ($status === 'created') {
                            $result = $email_obj->send($dataForEmail);
                            if (isset($result['success'])) {
                                $status = 'email-sent';
                            }
                        }

                        /** Update the db */
                        $dataInsert = [
                            'order_id' => $order_id,
                            'provider' => $api_option,
                            'sim_data' => json_encode($dataForDB),
                            'status' => $status,
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s')
                        ];


                        $db->insert($dataInsert);

                        if ($status === 'failed') {
                            $email_obj->sendAdminEmail($order_id); // need to develop
                        }
                    }
                }
            }

            if (!empty($dealerData['products'])) {
                $dealer_response = $dealer->createESIM(json_encode($dealerData, JSON_PRETTY_PRINT));
                if (isset($dealer_response['success'])) {
                    $status = 'created';
                    $esim = $dealer_response['success'];

                    foreach ($esim as $item) {
                        $dataForEmail = [];
                        $dataForEmail['provider'] = 'dealer';
                        $dataForEmail['order_id'] = $order_id;
                        $dataForEmail['iccid'] = $item->iccid;
                        $dataForEmail['qr_image'] = $item->qr_image;
                        $dataForEmail['qr_code'] = $item->qr_code;

                        $smdp = explode('$', $item->qr_code);
                        if (sizeof($smdp) > 2) {
                            $dataForEmail['smdp_address'] = $smdp[1];
                            $dataForEmail['activation_code'] = $smdp[2];
                        }
                        $dataForEmail['start_date'] = $item->start_date;
                        $dataForEmail['end_date'] = $item->end_date;
                        $dataForEmail['imei_number'] = $item->imei_number;
                        $dataForEmail['phone_number'] = $item->phone_number;
                        $dataForEmail['esim_status'] = $item->esim_status;
                        $dataForEmail['reference_id'] = $item->reference_Id;
                        $dataForEmail['order_data'] = $es_order_data;
                        /** Sending email */
                        if ($status === 'created') {
                            $result = $email_obj->send($dataForEmail);
                            if (isset($result['success'])) {
                                $status = 'email-sent';
                            }
                        } else {
                            if ($status === 'failed') {
                                $email_obj->sendAdminEmail($order_id); // need to develop
                            }
                        }
                    }
                }

                $dealerDataforDB = ['dealer' => $dealer_response];
                $db->insert(array(
                    'order_id' => $order_id,
                    'provider' => 'dealer',
                    'sim_data' => json_encode($dealerDataforDB),
                    'status' => $status,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
            }
        }
    }
}
