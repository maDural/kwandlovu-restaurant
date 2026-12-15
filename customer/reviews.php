<?php
require_once __DIR__ . '/../config/auth.php';
$u = require_login();
$success = $error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf(); $orderId=(int)($_POST['order_id']??0); $rating=(int)($_POST['rating']??0); $body=trim($_POST['review_text']??'');
    $check=$pdo->prepare("SELECT id FROM orders WHERE id=? AND user_id=? AND status='completed'"); $check->execute([$orderId,$u['id']]);
    if (!$check->fetch()) $error='You can review only your own completed orders.';
    elseif ($rating<1 || $rating>5) $error='Please choose a rating from 1 to 5.';
    else { $ins=$pdo->prepare('INSERT INTO reviews(order_id,user_id,rating,review_text) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE rating=VALUES(rating),review_text=VALUES(review_text),status="pending"'); $ins->execute([$orderId,$u['id'],$rating,$body]); $success='Thank you. Your review has been submitted for approval.'; }
}
$q=$pdo->prepare("SELECT o.id,o.created_at,o.total,r.rating,r.review_text,r.status FROM orders o LEFT JOIN reviews r ON r.order_id=o.id WHERE o.user_id=? AND o.status='completed' ORDER BY o.created_at DESC");$q->execute([$u['id']]);$rows=$q->fetchAll();
