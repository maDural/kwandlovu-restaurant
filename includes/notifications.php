<?php
require_once __DIR__ . '/../config/database.php';

function send_order_status_email(PDO $pdo, array $order, string $newStatus): void
{
    $email = trim((string)($order['email'] ?? ''));
    $labels = [
        'pending' => 'Order received', 'confirmed' => 'Order confirmed',
        'preparing' => 'Your meal is being prepared', 'ready' => 'Your order is ready',
        'out_for_delivery' => 'Your order is on its way',
        'completed' => 'Your order has been delivered', 'cancelled' => 'Your order was cancelled'
    ];
    $subject = 'KwaNdlovu Restaurant – Order #' . (int)$order['id'] . ' update';
    $message = "Hello " . ($order['customer_name'] ?? 'Customer') . ",\n\n" .
        ($labels[$newStatus] ?? 'Your order status has changed') . ".\n" .
        "Order number: #" . (int)$order['id'] . "\n" .
        "Order total: R" . number_format((float)$order['total'], 2) . "\n" .
        "Payment: Cash on Delivery (please pay cash when your order arrives).\n\n" .
        "Thank you for choosing KwaNdlovu Restaurant.";
    $cfg = require __DIR__ . '/../config/email.php';
    $status = 'skipped'; $error = null;
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) && !empty($cfg['enabled'])) {
        $headers = 'From: ' . ($cfg['from_name'] ?? 'KwaNdlovu Restaurant') . ' <' . ($cfg['from_email'] ?? '') . ">\r\n" .
                   "Content-Type: text/plain; charset=UTF-8\r\n";
        $status = @mail($email, $subject, $message, $headers) ? 'sent' : 'failed';
        if ($status === 'failed') $error = 'PHP mail() could not send the message. Configure mail on the server.';
    } elseif ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'No valid customer email address was supplied.';
    } else {
        $error = 'Email notifications are disabled in config/email.php.';
    }
    $log = $pdo->prepare('INSERT INTO order_notifications(order_id,recipient,subject,message,delivery_status,error_message) VALUES(?,?,?,?,?,?)');
    $log->execute([(int)$order['id'], $email ?: '(no email)', $subject, $message, $status, $error]);
}
