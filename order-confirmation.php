<?php
require_once __DIR__ . '/includes/functions.php';
$user = requireLogin();

// "AND user_id = ?" stops customers from reading other people's orders
$stmt = db()->prepare('SELECT * FROM orders WHERE id = ? AND user_id = ?');
$stmt->execute([(int) input('id', $_GET), $user['id']]);
$order = $stmt->fetch();
if (!$order) {
    http_response_code(404);
}

$pageTitle = $order ? 'Order #' . $order['id'] : 'Order not found';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
<?php if (!$order): ?>
    <div class="panel text-center">
        <h1>Order not found</h1>
        <a class="btn btn-brand" href="<?= url('profile.php') ?>">My orders</a>
    </div>
<?php else: ?>
    <div class="panel">
        <h1>Order #<?= (int) $order['id'] ?> <?= statusBadge($order['status']) ?></h1>
        <p>Placed <?= e(date('M j, Y g:i A', strtotime($order['created_at']))) ?> · Cash on Delivery</p>
        <p><strong><?= e($order['shipping_name']) ?></strong><br><?= e($order['shipping_phone']) ?><br><?= nl2br(e($order['shipping_address'])) ?></p>
        <div class="table-responsive">
            <table class="table">
                <thead><tr><th>Product</th><th>Price</th><th>Qty</th><th class="text-end">Subtotal</th></tr></thead>
                <tbody>
                <?php foreach (getOrderItems($order['id']) as $item): ?>
                    <tr><td><?= e($item['product_name']) ?></td><td><?= price($item['price']) ?></td><td><?= (int) $item['quantity'] ?></td><td class="text-end"><?= price($item['price'] * $item['quantity']) ?></td></tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot><tr><th colspan="3">Total</th><th class="text-end"><?= price($order['total']) ?></th></tr></tfoot>
            </table>
        </div>
        <a class="btn btn-brand" href="<?= url('products.php') ?>">Continue shopping</a>
        <a class="btn btn-outline-brand" href="<?= url('profile.php') ?>">My orders</a>
    </div>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php';
