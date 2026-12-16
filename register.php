<?php
require_once __DIR__ . '/includes/functions.php';

if (currentUser()) {
    redirect('profile.php');
}

$errors = [];
$name = $email = '';

if (isPost()) {
    checkCsrf();
    $name     = input('name');
    $email    = strtolower(input('email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    // Always validate on the server: browser checks can be bypassed
    if (mb_strlen($name) < 2 || mb_strlen($name) > 100) $errors[] = 'Enter your name (2 to 100 characters).';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) $errors[] = 'Enter a valid email address.';
    if (strlen($password) < 8 || strlen($password) > 72) $errors[] = 'Password must be 8 to 72 characters.';
    if ($password !== ($_POST['confirm'] ?? '')) $errors[] = 'The passwords do not match.';

    if (!$errors) {
        try {
            $stmt = db()->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);
            logInUser((int) db()->lastInsertId());
            flash('Welcome to ShopEase! Your account is ready.');
            redirect('index.php');
        } catch (PDOException $e) {
            if ($e->getCode() !== '23000') throw $e;       // 23000 = duplicate email
            $errors[] = 'An account with this email already exists.';
        }
    }
}

$pageTitle = 'Register';
require __DIR__ . '/includes/header.php';
?>
<section class="container page">
    <div class="panel auth-box">
        <h1>Create account</h1>
        <?php foreach ($errors as $error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endforeach; ?>
        <form method="post">
            <?= csrfField() ?>
            <label class="form-label" for="name">Full name</label>
            <input class="form-control mb-3" id="name" name="name" value="<?= e($name) ?>" maxlength="100" required>
            <label class="form-label" for="email">Email</label>
            <input class="form-control mb-3" id="email" type="email" name="email" value="<?= e($email) ?>" maxlength="150" required>
            <label class="form-label" for="password">Password (8+ characters)</label>
            <input class="form-control mb-3" id="password" type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">
            <label class="form-label" for="confirm">Confirm password</label>
            <input class="form-control mb-4" id="confirm" type="password" name="confirm" minlength="8" maxlength="72" required autocomplete="new-password">
            <button class="btn btn-brand w-100">Register</button>
        </form>
        <p class="text-center mt-3 mb-0">Already registered? <a href="<?= url('login.php') ?>">Log in</a></p>
    </div>
</section>
<?php require __DIR__ . '/includes/footer.php';
