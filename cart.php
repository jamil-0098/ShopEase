<?php
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/cart-functions.php';
$user = requireLogin();

// All cart changes arrive here by POST
if (isPost()) {
    checkCsrf();
    $productId = (int) input('product_id');
    $quantity  = input('quantity') === '' ? 1 : (int) input('quantity');

    switch (input('action')) {
        case 'add':
            saveCartItem($user['id'], $productId, $quantity, true)
                ? flash('Added to your cart (up to the stock available).')
                : flash('Sorry, that product is not available.', 'danger');
            break;
        case 'update':
            saveCartItem($user['id'], $productId, $quantity, false)
                ? flash('Cart updated.')
                : flash('Enter a quantity of 1 or more.', 'danger');
            break;
        case 'remove':
            removeCartItem($user['id'], $productId);
            flash('Item removed.');
            break;
    }
    redirect('cart.php');   // redirect so refreshing does not repeat the action
}

$items = getCartItems($user['id']);
$blocked = (bool) array_filter($items, 'itemProblem');

$pageTitle = 'Shopping Cart';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <h1>Shopping cart</h1>

    <?php if (!$items): ?>
        <div class="panel text-center">
            <p>Your cart is empty.</p>
            <a class="btn btn-brand" href="<?= url('products.php') ?>">Browse products</a>
        </div>
    <?php else: ?>
        <div class="row g-4">
            <div class="col-lg-8">
                <?php foreach ($items as $item): ?>
                    <div class="panel d-flex flex-wrap align-items-center gap-3 mb-3">
                        <img class="thumb" src="<?= e(productImage($item['image'])) ?>" alt="">
                        <div class="flex-grow-1">
                            <strong><?= e($item['name']) ?></strong><br>
                            <span class="text-muted"><?= price($item['price']) ?> each</span>
                            <?php if (itemProblem($item)): ?><div class="text-danger small"><?= e(itemProblem($item)) ?></div><?php endif; ?>
                        </div>
                        <form method="post" class="d-flex gap-2">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                            <input type="number" class="form-control qty" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1" max="<?= max(1, (int) $item['stock']) ?>" aria-label="Quantity" required>
                            <button class="btn btn-outline-brand">Update</button>
                        </form>
                        <strong><?= price(cartTotal([$item])) ?></strong>
                        <form method="post">
                            <?= csrfField() ?>
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                            <button class="btn btn-sm btn-outline-danger" aria-label="Remove <?= e($item['name']) ?>"><i class="fa-solid fa-trash"></i></button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="col-lg-4">
                <div class="panel">
                    <h2 class="h5">Order summary</h2>
                    <p class="d-flex justify-content-between fs-4 fw-bold"><span>Total</span><span><?= price(cartTotal($items)) ?></span></p>
                    <?php if ($blocked): ?>
                        <p class="text-danger">Fix the items marked in red to continue.</p>
                    <?php else: ?>
                        <a class="btn btn-brand w-100" href="<?= url('checkout.php') ?>">Proceed to checkout</a>
                    <?php endif; ?>
                    <a class="btn btn-link w-100" href="<?= url('products.php') ?>">Continue shopping</a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php';
