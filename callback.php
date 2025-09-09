<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// Обработка входящих данных от API
$data = json_decode(file_get_contents('php://input'), true);

// Здесь вы можете добавить логику для обработки данных, полученных от API
// Например, обновление статуса заказа в WooCommerce

// Пример: если платеж успешен
if ( isset($data['status']) && $data['status'] === 'success' ) {
    $order_id = $data['order_number']; // Предполагается, что order_number передается в ответе
    $order = wc_get_order( $order_id );
    if ( $order ) {
        $order->payment_complete();
        // Дополнительные действия, если необходимо
    }
}