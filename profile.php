<?php
require_once __DIR__ . '/includes/functions.php';
$user = requireLogin();
$errors = [];

if (isPost()) {
    checkCsrf();

    if (input('action') === 'details') {
        $name = input('name');
        $phone = input('phone');
        $address = input('address');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Enter your name (2 to 100 characters).';
        if ($phone !== '' && !preg_match('/^[0-9+() -]{6,30}$/', $phone)) $errors[] = 'Enter a valid phone number.';
        if (mb_strlen($address) > 255) $errors[] = 'Address is too long.';
        if (!$errors) {
            db()->prepare('UPDATE users SET name = ?, phone = ?, address = ? WHERE id = ?')
                ->execute([$name, $phone, $address, $user['id']]);
            flash('Profile saved.');
            redirect('profile.php');
        }
    }

    if (input('action') === 'password') {
        $current = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
        $new     = is_string($_POST['new'] ?? null) ? $_POST['new'] : '';
        if (!findByLogin($user['email'], $current)) $errors[] = 'Your current password is wrong.';
        if (strlen($new) < 8 || strlen($new) > 72) $errors[] = 'New password must be 8 to 72 characters.';
        if (!$errors) {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')
                ->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            session_regenerate_id(true);
            flash('Password changed.');
            redirect('profile.php');
        }
    }
}

$stmt = db()->prepare('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC');
$stmt->execute([$user['id']]);
$orders = $stmt->fetchAll();

$pageTitle = 'My Profile';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <h1>My profile</h1>
    <?php foreach ($errors as $error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endforeach; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <form method="post" class="panel mb-4">
                <?= csrfField() ?><input type="hidden" name="action" value="details">
                <p class="text-muted"><?= e($user['email']) ?></p>
                <label class="form-label" for="name">Name</label>
                <input class="form-control mb-3" id="name" name="name" value="<?= e($user['name']) ?>" maxlength="100" required>
                <label class="form-label" for="phone">Phone</label>
                <input class="form-control mb-3" id="phone" name="phone" value="<?= e($user['phone']) ?>" maxlength="30">
                <label class="form-label" for="address">Address</label>
                <textarea class="form-control mb-3" id="address" name="address" maxlength="255" rows="3"><?= e($user['address']) ?></textarea>
                <button class="btn btn-brand">Save details</button>
            </form>
            <form method="post" class="panel">
                <?= csrfField() ?><input type="hidden" name="action" value="password">
                <h2 class="h5">Change password</h2>
                <input class="form-control mb-2" type="password" name="current" placeholder="Current password" aria-label="Current password" required>
                <input class="form-control mb-3" type="password" name="new" placeholder="New password (8+)" aria-label="New password" minlength="8" maxlength="72" required>
                <button class="btn btn-outline-brand">Update password</button>
            </form>
        </div>

        <div class="col-lg-8">
            <div class="panel">
                <h2 class="h5">Order history</h2>
                <?php if (!$orders): ?>
                    <p>You have no orders yet. <a href="<?= url('products.php') ?>">Start shopping</a>.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table">
                            <thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>#<?= (int) $order['id'] ?></td>
                                    <td><?= e(date('M j, Y', strtotime($order['created_at']))) ?></td>
                                    <td><?= price($order['total']) ?></td>
                                    <td><?= statusBadge($order['status']) ?></td>
                                    <td><a href="<?= url('order-confirmation.php?id=' . (int) $order['id']) ?>">View</a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
