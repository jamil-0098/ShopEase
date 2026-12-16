<?php
require_once __DIR__ . '/includes/functions.php';

if (currentUser()) {
    redirect('profile.php');
}

$error = '';
$email = '';

if (isPost()) {
    checkCsrf();
    $email = strtolower(input('email'));
    $user  = findByLogin($email, is_string($_POST['password'] ?? null) ? $_POST['password'] : '');

    if ($user) {
        logInUser((int) $user['id']);
        flash('Welcome back, ' . $user['name'] . '!');
        redirect($user['role'] === 'admin' ? 'admin/index.php' : 'index.php');
    }
    $error = 'Wrong email or password.';   // do not reveal which one was wrong
}

$pageTitle = 'Login';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <div class="panel auth-box">
        <h1>Log in</h1>
        <?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
        <form method="post">
            <?= csrfField() ?>
            <label class="form-label" for="email">Email</label>
            <input class="form-control mb-3" id="email" type="email" name="email" value="<?= e($email) ?>" required autocomplete="username">
            <label class="form-label" for="password">Password</label>
            <input class="form-control mb-4" id="password" type="password" name="password" required autocomplete="current-password">
            <button class="btn btn-brand w-100">Log in</button>
        </form>
        <p class="text-center mt-3 mb-0">New here? <a href="<?= url('register.php') ?>">Create an account</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
