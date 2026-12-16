<?php
require_once __DIR__ . '/includes/functions.php';

$search   = mb_substr(input('search', $_GET), 0, 100);
$category = input('category', $_GET);
$sort     = input('sort', $_GET);
$page     = max(1, (int) input('page', $_GET));
$perPage  = 8;

// ORDER BY cannot use a placeholder, so we only allow these fixed values
$sorts = ['newest' => 'p.id DESC', 'price_low' => 'p.price ASC', 'price_high' => 'p.price DESC', 'name' => 'p.name ASC'];
if (!isset($sorts[$sort])) {
    $sort = 'newest';
}

// Build the WHERE clause from fixed text; user values go in $params
$where  = ['p.is_active = 1'];
$params = [];
if ($search !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ?)';
    $like = '%' . addcslashes($search, '%_\\') . '%';   // treat % and _ as normal letters
    array_push($params, $like, $like);
}
if ($category !== '') {
    $where[] = 'c.slug = ?';
    $params[] = $category;
}
$from = 'FROM products p JOIN categories c ON c.id = p.category_id WHERE ' . implode(' AND ', $where);

$stmt = db()->prepare("SELECT COUNT(*) $from");
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();
$pages = max(1, (int) ceil($total / $perPage));
$page  = min($page, $pages);
$offset = ($page - 1) * $perPage;

// $perPage and $offset are integers we calculated, so they are safe here
$stmt = db()->prepare("SELECT p.*, c.name AS category_name $from ORDER BY {$sorts[$sort]} LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$products = $stmt->fetchAll();

/** Keep the current filters when building a link. */
function filterUrl(array $changes): string
{
    global $search, $category, $sort;
    $query = array_filter(array_merge(compact('search', 'category', 'sort'), $changes), fn ($v) => $v !== '');
    return url('products.php?' . http_build_query($query));
}

$pageTitle = 'Shop';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <h1><?= $search !== '' ? 'Results for "' . e($search) . '"' : 'All products' ?></h1>

    <div class="d-flex flex-wrap gap-2 mb-3">
        <a class="chip <?= $category === '' ? 'active' : '' ?>" href="<?= e(filterUrl(['category' => ''])) ?>">All</a>
        <?php foreach ($navCategories as $cat): ?>
            <a class="chip <?= $category === $cat['slug'] ? 'active' : '' ?>" href="<?= e(filterUrl(['category' => $cat['slug']])) ?>"><?= e($cat['name']) ?></a>
        <?php endforeach; ?>
    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <span class="text-muted"><?= $total ?> product<?= $total === 1 ? '' : 's' ?></span>
        <form method="get" class="d-flex gap-2">
            <input type="hidden" name="search" value="<?= e($search) ?>">
            <input type="hidden" name="category" value="<?= e($category) ?>">
            <select name="sort" class="form-select" aria-label="Sort products" data-autosubmit>
                <?php foreach (['newest' => 'Newest', 'price_low' => 'Price: low to high', 'price_high' => 'Price: high to low', 'name' => 'Name'] as $key => $label): ?>
                    <option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button class="btn btn-brand">Sort</button></noscript>
        </form>
    </div>

    <?php if (!$products): ?>
        <div class="panel text-center">
            <p>No products match your search.</p>
            <a class="btn btn-brand" href="<?= url('products.php') ?>">Show all products</a>
        </div>
    <?php endif; ?>

    <div class="row g-3 g-md-4">
        <?php foreach ($products as $product): ?>
            <div class="col-6 col-md-4 col-lg-3"><?php include __DIR__ . '/includes/product-card.php'; ?></div>
        <?php endforeach; ?>
    </div>

    <?php if ($pages > 1): ?>
        <nav class="mt-4" aria-label="Product pages">
            <ul class="pagination justify-content-center">
                <?php for ($i = 1; $i <= $pages; $i++): ?>
                    <li class="page-item <?= $i === $page ? 'active' : '' ?>"><a class="page-link" href="<?= e(filterUrl(['page' => $i])) ?>"><?= $i ?></a></li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/footer.php';
