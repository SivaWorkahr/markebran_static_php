<?php
require_once __DIR__ . '/../config.php';

if (!empty($_SESSION['admin'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');

    $q = $db->prepare('SELECT id, password FROM users WHERE name=?');
    $q->bind_param('s', $u);
    $q->execute();
    $row = $q->get_result()->fetch_assoc();

    if (csrf_ok() && $row && password_verify($_POST['password'] ?? '', $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin']   = $u;
        $_SESSION['user_id'] = (int) $row['id'];
        header('Location: dashboard.php');
        exit;
    }

    $error = 'Invalid username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Login | MarkeBran Admin</title>
    <link rel="icon" type="image/png" href="../assets/images/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/admin.style.css?v=<?= filemtime(__DIR__ . '/../assets/css/admin.style.css') ?>" rel="stylesheet">
</head>
<body class="auth-page">

<main class="container-fluid">
    <div class="row min-vh-100">

        <!-- Left: brand -->
        <section class="col-lg-7 d-none d-lg-flex flex-column justify-content-center auth-brand p-5">
            <div class="auth-logo-card mb-4">
                <img src="../assets/images/logo.png" alt="MarkeBran" class="auth-logo">
            </div>
            <div><span class="badge auth-badge px-3 py-2 mb-3">Admin Panel</span></div>
            <h1 class="auth-title display-6 mb-3">Manage Your Website<br><span>with Ease.</span></h1>
            <p class="auth-muted mb-4">Sign in to view enquiries, job applications and manage job openings from one place.</p>
            <div class="d-flex flex-wrap gap-2">
                <span class="auth-chip"><i class="bi bi-envelope-paper me-1"></i>Enquiries</span>
                <span class="auth-chip"><i class="bi bi-person-lines-fill me-1"></i>Job Applications</span>
                <span class="auth-chip"><i class="bi bi-briefcase me-1"></i>Manage Jobs</span>
            </div>
        </section>

        <!-- Right: login -->
        <section class="col-lg-5 d-flex align-items-center justify-content-center auth-form p-4">
            <div class="auth-box w-100">
                <div class="text-center mb-4">
                    <img src="../assets/images/logo.png" alt="MarkeBran" class="auth-logo mb-3 d-lg-none">
                    <h2 class="h3 auth-title">Welcome Back</h2>
                    <p class="auth-muted mb-0">Sign in to your admin account</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2" role="alert"><?= e($error) ?></div>
                <?php endif; ?>

                <form method="post" action="">
                    <?= csrf_field() ?>

                    <div class="input-group mb-3">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" name="username" placeholder="Username" aria-label="Username" autocomplete="username" required>
                    </div>

                    <div class="input-group mb-3">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" id="password" name="password" placeholder="Password" aria-label="Password" autocomplete="current-password" required>
                        <button class="btn btn-eye" type="button" id="togglePassword" aria-label="Show password">
                            <i class="bi bi-eye" id="passwordIcon"></i>
                        </button>
                    </div>

                    <button type="submit" class="btn btn-primary-theme w-100 py-3">Sign In</button>
                </form>

                <p class="text-center auth-muted small mt-4">Back to website? <a href="../index.php" class="auth-link">Visit MarkeBran</a></p>
            </div>
        </section>

    </div>
</main>

<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const input = document.getElementById('password');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    document.getElementById('passwordIcon').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
});
</script>

</body>
</html>