<?php if (!defined('ABSPATH')) die();

class ES_Easy_Activations_Encryptor {

    private $key;

    public function __construct()
    {
        $this->key = get_option('es_easy_activations_ency', '45ead9433987e9cc3142d3b8929e620e83fa8031ac856051790945a787b7444a');
    }

    public function encrypt($data){
        $encryption_key = hex2bin($this->key);
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length('aes-256-cbc'));
        $encrypted = openssl_encrypt($data, 'aes-256-cbc', $encryption_key, 0, $iv);
        return base64_encode($encrypted . '::' . $iv);
    }

    public function decrypt($data) {
        $encryption_key = hex2bin($this->key);
        
        if(!empty($data)){
            list($encrypted_data, $iv) = explode('::', base64_decode($data), 2);
            return openssl_decrypt($encrypted_data, 'aes-256-cbc', $encryption_key, 0, $iv);
        }

        return '';
    }
}