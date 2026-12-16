<?php
$pageTitle = 'Home';
require __DIR__ . '/includes/header.php';   // also loads functions + database

$categories = $navCategories;               // already fetched by the header
$featured   = getFeaturedProducts(8);
?>

<!-- Hero -->
<section class="hero">
    <div class="container">
        <div class="row align-items-center g-4 gx-lg-5">
            <div class="col-lg-6">
                <span class="hero-tag">New season, new finds</span>
                <h1>Everyday shopping, made <em>easy</em>.</h1>
                <p>Quality gadgets, fashion and home goods at fair prices. Pay with cash when your order arrives.</p>
                <a class="btn btn-brand btn-lg me-2 mb-2" href="<?= url('products.php') ?>">Shop now <i class="fa-solid fa-arrow-right ms-1"></i></a>
                <a class="btn btn-outline-brand btn-lg mb-2" href="#categories">Browse categories</a>
            </div>
            <div class="col-lg-6">
                <div class="hero-grid">
                    <?php foreach (array_slice($featured, 0, 4) as $item): ?>
                        <a href="<?= url('product-details.php?id=' . (int) $item['id']) ?>">
                            <img src="<?= e(productImage($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Benefits -->
<section class="container">
    <div class="benefits row g-0">
        <div class="col-md-4"><i class="fa-solid fa-money-bill-wave"></i><div><strong>Cash on Delivery</strong><span>Pay when it arrives</span></div></div>
        <div class="col-md-4"><i class="fa-solid fa-box-open"></i><div><strong>Order history</strong><span>Follow every order</span></div></div>
        <div class="col-md-4"><i class="fa-solid fa-lock"></i><div><strong>Secure accounts</strong><span>Protected passwords</span></div></div>
    </div>
</section>

<!-- Categories -->
<section class="container section" id="categories">
    <h2>Shop by category</h2>
    <div class="row g-3">
        <?php foreach ($categories as $cat): ?>
            <div class="col-6 col-lg-3">
                <a class="category-card" href="<?= url('products.php?category=' . urlencode($cat['slug'])) ?>">
                    <i class="fa-solid <?= e($cat['icon']) ?>"></i>
                    <strong><?= e($cat['name']) ?></strong>
                    <span><?= (int) $cat['product_count'] ?> products</span>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<!-- Featured products -->
<section class="container section" id="featured">
    <div class="d-flex justify-content-between align-items-end mb-4">
        <h2 class="mb-0">Featured products</h2>
        <a class="see-all" href="<?= url('products.php') ?>">View all <i class="fa-solid fa-arrow-right"></i></a>
    </div>

    <?php if (!$featured): ?>
        <p class="text-muted">No featured products yet.</p>
    <?php endif; ?>

    <div class="row g-3 g-md-4">
        <?php foreach ($featured as $product): ?>
            <div class="col-6 col-md-4 col-lg-3">
                <?php include __DIR__ . '/includes/product-card.php'; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php';
