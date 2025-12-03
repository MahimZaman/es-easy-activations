<?php if (!defined('ABSPATH')) die();

class ES_Easy_Activations_Email{

    public function send($data){

        $datajson = json_encode($data);

        error_log('Sending eSIM email');
        error_log('logging data');
        error_log($datajson);

        $url = trailingslashit(get_option('es_easy_activations_email_server')) . 'wp-json/easy-activations/v1/send-email';

        if($url){
            $args = array(
                'body' => $datajson,  // Data to send
                'timeout' => 60,  // Timeout for the request
                'headers' => array(
                    'Content-Type' => 'application/json',
                ),
            );

            $response = wp_remote_post($url, $args);
            

            if (is_wp_error($response)) {
                
                $error_message = $response->get_error_message();
                return ['error' => $error_message];

            } else {

                $body = wp_remote_retrieve_body($response);
                $respnse = json_decode($body, true);
                
                if(isset($respnse['success'])){
                    return ['success' => $respnse['success']];
                }
                else if(isset($respnse['error'])) {
                    return ['error' => $respnse['error']];
                }
                else {
                    return ['error' => 'Unable to send the email'];
                }
                
            }
        }
        else {
            return ['error' => 'Email server not available'];
        }
    }

    public function sendAdminEmail($order_id){
        $admin_email = get_option('admin_email');

        $subject = 'eSIM Creation Failed for Order #' . $order_id;

        $message = '<h2>eSIM creation failed, please check the admin dashboard for more details</h2>';

        $headers = array('Content-Type: text/html; charset=UTF-8');

        // Send the email
        wp_mail($admin_email, $subject, $message, $headers);
    }
}