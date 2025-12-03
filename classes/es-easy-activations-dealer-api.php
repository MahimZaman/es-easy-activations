<?php if (!defined('ABSPATH')) die();

class ES_Easy_Activations_Dealer_API{
    private $token = '';

    public function __construct()
    {
        $encryptor = new ES_Easy_Activations_Encryptor();
        $dealer_api = get_option('es_easy_activations_dealer_api');
        $dealer_api_key = $encryptor->decrypt($dealer_api['username']);
        $dealer_api_secret = $encryptor->decrypt($dealer_api['password']);
        $this->token = base64_encode($dealer_api_key . ':' . $dealer_api_secret);
    }

    public function createESIM($data){
        $args = array(
            'body' => $data,
            'headers' => array(
                'Authorization' => "Basic " . $this->token,
                'Content-Type'  => 'application/json',
            ),
        );

        $response = wp_remote_post(ES_EASY_ACTIVATIONS_DEALER_API_URL, $args);

        if (is_wp_error($response)) {
            return ['error' => $response->get_error_message()];
        }
        else {
            $response_body = wp_remote_retrieve_body($response);
            $obj = json_decode($response_body);

            if(property_exists($obj, 'message')){
                if($obj->status === 1){
                    
                    return ['success' => $obj->order_response];
                }
                else {
                    return ['error' => $obj->order_response];
                }
            }
            else {
                return ['error' => 'Network error, Unable to communicate with the API server'];
            }

        }
    }
}