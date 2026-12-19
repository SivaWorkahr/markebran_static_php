
<?php
require_once __DIR__ . '/../config.php';
if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }

$msg  = '';
$type = 'danger';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current = $_POST['current'] ?? '';
    $new     = $_POST['new'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $u       = $_SESSION['admin'];

    $q = $db->prepare('SELECT password FROM users WHERE name=?');
    $q->bind_param('s', $u);
    $q->execute();
    $row = $q->get_result()->fetch_assoc();

    if (!csrf_ok()) {
        $msg = 'Session expired. Please try again.';
    } elseif (!$row || !password_verify($current, $row['password'])) {
        $msg = 'Current password is wrong.';
    } elseif (strlen($new) < 8 || $new !== $confirm) {
        $msg = 'New passwords must match and have 8 or more characters.';
    } else {
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $q = $db->prepare('UPDATE users SET password=? WHERE name=?');
        $q->bind_param('ss', $hash, $u);
        $q->execute();
        session_regenerate_id(true);
        $msg  = 'Password changed.';
        $type = 'success';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Change Password | Insure With Siva</title>
      <link rel="icon" type="image/png" href="<?= $root ?>assets/images/favicon.png">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Poppins:wght@600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="../assets/css/admin.style.css" rel="stylesheet">
</head>
<body class="auth-page">

<main class="container-fluid">
    <div class="row min-vh-100">

        <section class="col-lg-7 d-none d-lg-flex flex-column justify-content-center auth-brand p-5">
            <div class="d-flex align-items-center gap-2 mb-4">
                <img src="../assets/images/logo.svg" alt="" height="52">
                <span class="auth-title lh-sm">INSURE<br>WITH SIVA</span>
            </div>
            <div><span class="badge auth-badge px-3 py-2 mb-3">Plan today. Protect tomorrow.</span></div>
            <h1 class="auth-title display-6 mb-3">Keep Your Account<br>Safe and Secure</h1>
            <p class="auth-muted mb-3">Use a strong password that you don't use anywhere else.</p>
            <div class="d-flex flex-wrap gap-2">
                <span class="auth-chip">8 or more characters</span>
                <span class="auth-chip">Letters and numbers</span>
            </div>
        </section>

        <section class="col-lg-5 d-flex align-items-center justify-content-center auth-form p-4">
            <div class="auth-box w-100">
                <div class="text-center mb-4">
                    <h2 class="h3 auth-title">Change Password</h2>
                    <p class="auth-muted mb-0">Signed in as <?= e($_SESSION['admin']) ?></p>
                </div>

                <?php if ($msg): ?><div class="alert alert-<?= $type ?> py-2" role="alert"><?= e($msg) ?></div><?php endif; ?>

                <form method="post" action="">
                    <input type="hidden" name="csrf" value="<?= e($_SESSION['csrf']) ?>">

                    <div class="input-group mb-3">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" class="form-control" name="current" placeholder="Current password" aria-label="Current password" autocomplete="current-password" required>
                    </div>
                    <div class="input-group mb-3">
                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                        <input type="password" class="form-control" name="new" placeholder="New password" aria-label="New password" autocomplete="new-password" minlength="8" required>
                    </div>
                    <div class="input-group mb-3">
                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                        <input type="password" class="form-control" name="confirm" placeholder="Confirm new password" aria-label="Confirm new password" autocomplete="new-password" minlength="8" required>
                    </div>

                    <button type="submit" class="btn btn-primary-theme w-100 py-3">Change Password</button>
                </form>

                <p class="text-center small mt-4"><a href="dashboard.php" class="auth-link">Back to dashboard</a></p>
            </div>
        </section>

    </div>
</main>

</body>
</html>
