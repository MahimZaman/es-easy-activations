<?php if (!defined('ABSPATH')) die();

require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

if(!class_exists('ES_Easy_Activations_DB')){
    class ES_Easy_Activations_DB{

        private $table = '';
        private $cusTable = '' ;

        public function __construct()
        {
            global $wpdb;
            $this->table = $wpdb->prefix . 'es_easy_activations_esim_data';
            $this->cusTable = $wpdb->prefix . 'es_easy_activations_customer_data';
        }

        public function createTable(){
            global $wpdb;

            $charset_collate = $wpdb->get_charset_collate();

            $sql = "CREATE TABLE $this->table (
                `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
                `order_id` bigint(20) NOT NULL,
                `provider` varchar(15) NOT NULL,
                `sim_data` text NOT NULL,
                `status` varchar(15) NOT NULL,
                `created_at` datetime NOT NULL,
                `updated_at` datetime NOT NULL,
                `is_read` tinyint(1) NOT NULL DEFAULT '0',
                PRIMARY KEY (id)
            ) $charset_collate;";

            // Create table
            dbDelta($sql);
        }

        public function insert($data){
            global $wpdb;

            return $wpdb->insert(
                $this->table,
                $data,
                array('%s', '%s', '%s', '%s', '%s', '%s')
            );
        }

        public function getResults(){
            global $wpdb;
            
            $sql = "SELECT * FROM ". $this->table. " ORDER BY id DESC LIMIT 100";
            $result = $wpdb->get_results($sql);

            return $result;
        }

        public function removeTable(){
            global $wpdb;
            $sql = "DROP TABLE IF EXISTS $this->table";
            $wpdb->query($sql);
        }
    }
}