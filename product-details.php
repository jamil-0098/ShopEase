<?php
require_once __DIR__ . '/includes/functions.php';

$stmt = db()->prepare(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? AND p.is_active = 1'
);
$stmt->execute([(int) input('id', $_GET)]);
$item = $stmt->fetch();

$related = [];
if ($item) {
    $stmt = db()->prepare(
        'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id
         WHERE p.category_id = ? AND p.id <> ? AND p.is_active = 1 LIMIT 4'
    );
    $stmt->execute([$item['category_id'], $item['id']]);
    $related = $stmt->fetchAll();
} else {
    http_response_code(404);
}

$pageTitle = $item['name'] ?? 'Product not found';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
<?php if (!$item): ?>
    <div class="panel text-center">
        <h1>Product not found</h1>
        <a class="btn btn-brand" href="<?= url('products.php') ?>">Back to the shop</a>
    </div>
<?php else: ?>
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url('products.php') ?>">Shop</a></li>
            <li class="breadcrumb-item"><a href="<?= url('products.php?category=' . urlencode($item['category_slug'])) ?>"><?= e($item['category_name']) ?></a></li>
            <li class="breadcrumb-item active"><?= e($item['name']) ?></li>
        </ol>
    </nav>

    <div class="row g-4">
        <div class="col-md-5"><img class="detail-image" src="<?= e(productImage($item['image'])) ?>" alt="<?= e($item['name']) ?>"></div>
        <div class="col-md-7">
            <span class="product-category"><?= e($item['category_name']) ?></span>
            <h1><?= e($item['name']) ?></h1>
            <p class="product-price fs-2"><?= price($item['price']) ?></p>
            <p><?= nl2br(e($item['description'])) ?></p>

            <?php if ($item['stock'] > 0): ?>
                <p class="text-success"><i class="fa-solid fa-circle-check me-1"></i><?= (int) $item['stock'] ?> in stock</p>
                <form method="post" action="<?= url('cart.php') ?>" class="d-flex gap-2">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                    <input type="number" class="form-control qty" name="quantity" value="1" min="1" max="<?= (int) $item['stock'] ?>" aria-label="Quantity" required>
                    <button class="btn btn-brand btn-lg"><i class="fa-solid fa-cart-plus me-2"></i>Add to cart</button>
                </form>
            <?php else: ?>
                <p><span class="badge text-bg-secondary">Sold out</span></p>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($related): ?>
        <h2 class="h4 mt-5 mb-3">You may also like</h2>
        <div class="row g-3">
            <?php foreach ($related as $product): ?>
                <div class="col-6 col-md-3"><?php include __DIR__ . '/includes/product-card.php'; ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php';
