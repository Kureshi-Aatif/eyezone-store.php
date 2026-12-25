<?php
require_once __DIR__ . '/../config/db.php';
requireUser();
$uid = intval($_SESSION['user_id']);
$oid = intval($_GET['id'] ?? 0);

$stmt = $conn->prepare("SELECT * FROM orders WHERE id=? AND user_id=? AND status IN ('pending','confirmed') LIMIT 1");
$stmt->bind_param('ii', $oid, $uid);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($order) {
    $conn->query("UPDATE orders SET status='cancelled', updated_at=NOW() WHERE id=$oid");
    // Restore stock
    $items = $conn->query("SELECT product_id, quantity FROM order_items WHERE order_id=$oid");
    while($item = $items->fetch_assoc()) {
        $conn->query("UPDATE products SET stock=stock+{$item['quantity']} WHERE id={$item['product_id']}");
    }
    $conn->query("INSERT INTO order_tracking (order_id, status, message, location) VALUES ($oid, 'Cancelled', 'Order has been cancelled by customer.', 'EyeZone System')");
    setFlash('success', 'Order cancelled successfully.');
} else {
    setFlash('error', 'Order cannot be cancelled.');
}
redirect(BASE_URL . '/user/orders.php');
