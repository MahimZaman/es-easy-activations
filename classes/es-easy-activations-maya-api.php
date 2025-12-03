<?php if (!defined('ABSPATH')) die();

class ES_Easy_Activations_Maya_API {

    private $token = '';

    public function __construct()
    {
        $maya_api = get_option('es_easy_activations_maya_api');
        $encryptor = new ES_Easy_Activations_Encryptor();
        $maya_api_key = $encryptor->decrypt($maya_api['key']);
        $maya_api_secret = $encryptor->decrypt($maya_api['secret']);

        $this->token = base64_encode($maya_api_key . ':' . $maya_api_secret);
    }

    public function createESIM($data){

        $args = array(
            'body' => json_encode($data),
            'headers' => array(
                'Accept: application/json',
                'Authorization' => 'Basic '. $this->token,
                'Content-Type'  => 'application/json',
            ),
        );

        $response = wp_remote_post(ES_EASY_ACTIVATIONS_MAYA_API_URL, $args);

        if (is_wp_error($response)) {
            return ['error' => $response->get_error_message()];
        }
        else {
            $response_body = wp_remote_retrieve_body($response);
            $obj = json_decode($response_body);

            if($obj->status === 201){
                return ['success' => $obj->esim];
            }
            else if(property_exists($obj, 'message')) {
                return ['error' => $obj];
            }
            else {
                return ['error' => 'Network error, Unable to communicate with the API server'];
            }
        }
    }
}