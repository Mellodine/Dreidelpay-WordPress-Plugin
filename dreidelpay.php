<?php
/**
 * Plugin Name: WooCommerce DreidelPay Payment Gateway
 * Description: Плагин для интеграции с DreidelPay.
 * Version: 1.0
 * Author: Ivan Ermolaev
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Защита от прямого доступа
}

add_action( 'plugins_loaded', 'init_dreidelpay_gateway' );

function init_dreidelpay_gateway() {
    if ( ! class_exists( 'WC_Payment_Gateway' ) ) return;

    class Logger {
        private $log_file;

        public function __construct($log_file = 'dreidelpay_log.txt') {
            // Указываем путь к файлу лога в директории плагина
            $this->log_file = plugin_dir_path(__FILE__) . $log_file;
        }

        public function log($message) {
            $timestamp = date('Y-m-d H:i:s');
            $log_entry = "[$timestamp] $message" . PHP_EOL;
            file_put_contents($this->log_file, $log_entry, FILE_APPEND);
        }
    }

    class WC_Gateway_DreidelPay extends WC_Payment_Gateway {
        public function __construct() {
            $this->id = 'dreidelpay';
            $this->icon = plugins_url('dr-icon.svg', __FILE__);
            $this->has_fields = false;
            $this->method_title = __( 'DreidelPay', 'woocommerce' );
            $this->method_description = __( 'Оплата через DreidelPay.', 'woocommerce' );

            // Настройки
            $this->init_form_fields();
            $this->init_settings();

            // Действия
            add_action( 'woocommerce_api_' . strtolower( get_class( $this ) ), array( $this, 'check_ipn_response' ) );
            add_action( 'woocommerce_thankyou_' . $this->id, array( $this, 'thankyou_page' ) );
        }

        public function init_form_fields() {
            $this->form_fields = array(
                'enabled' => array(
                    'title'   => __( 'Включить/Выключить', 'woocommerce' ),
                    'type'    => 'checkbox',
                    'label'   => __( 'Включить DreidelPay', 'woocommerce' ),
                    'default' => 'yes'
                ),
                'secret_key' => array(
                    'title'       => __( 'Секретный ключ', 'woocommerce' ),
                    'type'        => 'text',
                    'description' => __( 'Введите ваш секретный ключ от DreidelPay.', 'woocommerce' ),
                    'default'     => '',
                    'desc_tip'    => true,
                ),
            );
        }

        public function process_payment( $order_id ) {
    $logger = new Logger(); // Создаем экземпляр Logger

    $order = wc_get_order( $order_id );
    $amount = (float) $order->get_total() * 100; // Преобразуем в числовой формат
    $currency = get_woocommerce_currency();
    $callback_url = $this->get_return_url( $order );

    // Получаем строку с информацией о товарах
    $products = array();
    foreach ( $order->get_items() as $item_id => $item ) {
        $products[] = $item->get_name() . ' (x' . $item->get_quantity() . '): ' . (float) $item->get_total();
    }
    $product_string = implode(', ', $products); // Объединяем в строку

    $data = array(
        "product" => $product_string, // Строка с информацией о товарах
        "amount" => $amount, // Числовой формат
        "currency" => $currency,
        "redirectSuccessUrl" => $callback_url,
        "redirectFailUrl" => $callback_url,
        "callbackUrl" => $callback_url,
        "orderNumber" => $order_id,
        "locale" => "ru",
        "customer" => array(
            "country" => "RU",
            "email" => $order->get_billing_email()
        )
    );

    $logger->log("Отправка данных на DreidelPay: " . json_encode($data)); // Логируем данные

    $response = $this->send_request( $data );

    if ( isset( $response['processingUrl'] ) ) {
        return array(
            'result'   => 'success',
            'redirect' => $response['processingUrl']
        );
    } else {
        $logger->log("Ошибка при обработке платежа: " . json_encode($response)); // Логируем ошибку
        wc_add_notice( __( 'Ошибка при обработке платежа.', 'woocommerce' ), 'error' );
        return;
    }
}

private function send_request( $data ) {
            // Здесь должен быть код для отправки запроса на DreidelPay
            // Например, использование cURL для отправки данных
            $url = 'https://business.dreidelpay.com/api/v1/payments'; // Пример URL
            $args = array(
                'body' => json_encode($data),
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $this->get_option('secret_key')
                ),
                'timeout' => 45,
                'data_format' => 'body',
            );

            $response = wp_remote_post( $url, $args );

            if ( is_wp_error( $response ) ) {
                return array('error' => $response->get_error_message());
            }

            return json_decode( wp_remote_retrieve_body( $response ), true );
        }

        public function thankyou_page( $order_id ) {
            // Здесь можно добавить код для отображения страницы благодарности
        }

        public function check_ipn_response() {
            // Здесь должен быть код для обработки IPN (Instant Payment Notification) от DreidelPay
        }
    }

    function add_dreidelpay_gateway( $methods ) {
        $methods[] = 'WC_Gateway_DreidelPay';
        return $methods;
    }

    add_filter( 'woocommerce_payment_gateways', 'add_dreidelpay_gateway' );
}