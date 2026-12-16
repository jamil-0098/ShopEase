<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/cart-functions.php';
$user = requireLogin();

$errors  = [];
$name    = $user['name'];
$phone   = (string) $user['phone'];
$address = (string) $user['address'];

if (isPost()) {
    checkCsrf();
    $name = input('name');
    $phone = input('phone');
    $address = input('address');

    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Enter the recipient name.';
    if (!preg_match('/^[0-9+() -]{6,30}$/', $phone)) $errors[] = 'Enter a valid phone number.';
    if (mb_strlen($address) < 8 || mb_strlen($address) > 255) $errors[] = 'Enter a full delivery address.';

    if (!$errors) {
        $pdo = db();
        // A transaction means everything below succeeds together, or nothing does
        $pdo->beginTransaction();
        try {
            $items = getCartItems($user['id'], true);   // locked until commit
            if (!$items) {
                throw new RuntimeException('Your cart is empty.');
            }
            foreach ($items as $item) {
                if (itemProblem($item)) {
                    throw new RuntimeException($item['name'] . ': ' . itemProblem($item));
                }
            }

            // Prices come from the database, never from the browser
            $pdo->prepare('INSERT INTO orders (user_id, total, shipping_name, shipping_phone, shipping_address) VALUES (?, ?, ?, ?, ?)')
                ->execute([$user['id'], cartTotal($items), $name, $phone, $address]);
            $orderId = (int) $pdo->lastInsertId();

            $addItem   = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)');
            $takeStock = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
            foreach ($items as $item) {
                $addItem->execute([$orderId, $item['product_id'], $item['name'], $item['price'], $item['quantity']]);
                $takeStock->execute([$item['quantity'], $item['product_id']]);
            }

            $pdo->prepare('DELETE FROM cart WHERE user_id = ?')->execute([$user['id']]);
            $pdo->commit();

            flash('Thank you! Your order has been placed.');
            redirect('order-confirmation.php?id=' . $orderId);
        } catch (RuntimeException $e) {
            $pdo->rollBack();
            if ($e instanceof PDOException) throw $e;   // real database error
            flash($e->getMessage(), 'danger');
            redirect('cart.php');
        }
    }
}

$items = getCartItems($user['id']);
if (!$items || array_filter($items, 'itemProblem')) {
    redirect('cart.php');
}

$pageTitle = 'Checkout';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <h1>Checkout</h1>
    <?php foreach ($errors as $error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endforeach; ?>
    <form method="post" class="row g-4">
        <?= csrfField() ?>
        <div class="col-lg-7">
            <div class="panel">
                <h2 class="h5">Delivery details</h2>
                <label class="form-label" for="name">Full name</label>
                <input class="form-control mb-3" id="name" name="name" value="<?= e($name) ?>" maxlength="100" required>
                <label class="form-label" for="phone">Phone</label>
                <input class="form-control mb-3" id="phone" name="phone" value="<?= e($phone) ?>" maxlength="30" required>
                <label class="form-label" for="address">Delivery address</label>
                <textarea class="form-control mb-3" id="address" name="address" rows="3" minlength="8" maxlength="255" required><?= e($address) ?></textarea>
                <h2 class="h5">Payment</h2>
                <p class="mb-0"><i class="fa-solid fa-money-bill-wave me-2"></i>Cash on Delivery: pay when your order arrives.</p>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="panel">
                <h2 class="h5">Your order</h2>
                <?php foreach ($items as $item): ?>
                    <p class="d-flex justify-content-between gap-3"><span><?= e($item['name']) ?> × <?= (int) $item['quantity'] ?></span><span><?= price(cartTotal([$item])) ?></span></p>
                <?php endforeach; ?>
                <hr>
                <p class="d-flex justify-content-between fs-4 fw-bold"><span>Total</span><span><?= price(cartTotal($items)) ?></span></p>
                <button class="btn btn-brand w-100 btn-lg">Place order</button>
                <a class="btn btn-link w-100" href="<?= url('cart.php') ?>">Back to cart</a>
            </div>
        </div>
    </form>
</section>
<?php require __DIR__ . '/includes/footer.php';
