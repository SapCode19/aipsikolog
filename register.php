<?php
require_once 'functions.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    
    if (strlen($username) < 3) {
        $error = 'Username minimal 3 karakter';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak cocok';
    } elseif (strlen($password) < 4) {
        $error = 'Password minimal 4 karakter';
    } else {
        if (register($pdo, $username, $password)) {
            $success = 'Pendaftaran berhasil! Silakan <a href="login.php" class="alert-link">login</a>.';
        } else {
            $error = 'Username sudah digunakan.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Register - RPG Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #0a0f1e; display: flex; align-items: center; min-height: 100vh; }
        .register-card { background: rgba(20,28,40,0.9); border-radius: 24px; border: 1px solid #ffd966; padding: 2rem; max-width: 400px; margin: auto; }
        .btn-rpg { background: #1e293b; border: 1px solid #ffd966; color: #ffd966; border-radius: 40px; padding: 6px 16px; font-weight: 600; }
        .btn-rpg:hover { background: #f59e0b; color: #0f172a; }
    </style>
</head>
<body>
<div class="container">
    <div class="register-card">
        <h2 class="text-center text-warning mb-4"><i class="fas fa-user-plus"></i> Daftar Akun</h2>
        <?php if($error): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>
        <?php if($success): ?>
            <div class="alert alert-success"><?= $success ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <input type="text" name="username" class="form-control bg-dark text-light border-warning" placeholder="Username" required>
            </div>
            <div class="mb-3">
                <input type="password" name="password" class="form-control bg-dark text-light border-warning" placeholder="Password" required>
            </div>
            <div class="mb-3">
                <input type="password" name="confirm_password" class="form-control bg-dark text-light border-warning" placeholder="Konfirmasi Password" required>
            </div>
            <button type="submit" class="btn btn-rpg w-100">Daftar</button>
        </form>
        <p class="text-center text-secondary mt-3">Sudah punya akun? <a href="login.php" class="text-warning">Login</a></p>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>