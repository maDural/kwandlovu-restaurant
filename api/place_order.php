<?php
header('Content-Type: application/json');
if(session_status()===PHP_SESSION_NONE)session_start();
require_once __DIR__.'/../config/database.php';
if(!$pdo){http_response_code(503);echo json_encode(['message'=>'Database connection failed. In XAMPP, start MySQL and confirm config/database.php uses the correct database name, username and password.']);exit;}
$in=json_decode(file_get_contents('php://input'),true);
if(!$in||empty($in['customer_name'])||empty($in['phone'])||empty($in['items'])||!is_array($in['items'])){http_response_code(422);echo json_encode(['message'=>'Please provide your name, phone and at least one meal.']);exit;}
if(empty($in['address'])){http_response_code(422);echo json_encode(['message'=>'Please enter your delivery address.']);exit;}
try{
 $pdo->beginTransaction();$total=0;$lines=[];$find=$pdo->prepare('SELECT id,name,price FROM menu_items WHERE id=? AND is_available=1');
 foreach($in['items'] as $it){$qty=max(1,min(50,(int)($it['qty']??1)));$find->execute([(int)($it['id']??0)]);$m=$find->fetch();if(!$m)throw new RuntimeException('A selected meal is unavailable.');$total+=(float)$m['price']*$qty;$lines[]=[$m['id'],$m['name'],$m['price'],$qty];}
 $userId=$_SESSION['user']['id']??$_SESSION['user_id']??null;$payStatus='pay_on_delivery';
 $q=$pdo->prepare('INSERT INTO orders(user_id,customer_name,phone,email,order_type,address,notes,total,status,payment_method,payment_status) VALUES(?,?,?,?,?,?,?,?,?,?,?)');
 $q->execute([$userId,trim($in['customer_name']),trim($in['phone']),trim($in['email']??''),'delivery',trim($in['address']??''),trim($in['notes']??''),$total,'pending','cash',$payStatus]);
 $oid=(int)$pdo->lastInsertId();$li=$pdo->prepare('INSERT INTO order_items(order_id,menu_item_id,item_name,unit_price,quantity) VALUES(?,?,?,?,?)');foreach($lines as $l)$li->execute([$oid,...$l]);$pdo->commit();
 echo json_encode(['success'=>true,'order_id'=>$oid,'message'=>'Order received. Please pay cash when your order is delivered.']);
}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();http_response_code(400);$message=$e instanceof RuntimeException?$e->getMessage():'Could not save your order. Check that the Phase 2 and Phase 3 database migrations have been imported and that the orders, order_items and menu_items tables exist.';error_log('KwaNdlovu order error: '.$e->getMessage());echo json_encode(['message'=>$message]);}
