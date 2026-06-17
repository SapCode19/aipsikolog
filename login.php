<?php
require_once 'functions.php';

if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (login($pdo, $username, $password)) {
        header('Location: index.php');
        exit;
    } else {
        $error = 'Username atau password salah!';
    }
}
?>
<!-- sisanya HTML sama -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - RPG Tracker</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: #0a0f1e; display: flex; align-items: center; min-height: 100vh; }
        .login-card { background: rgba(20,28,40,0.9); border-radius: 24px; border: 1px solid #ffd966; padding: 2rem; max-width: 400px; margin: auto; }
        .btn-rpg { background: #1e293b; border: 1px solid #ffd966; color: #ffd966; border-radius: 40px; padding: 6px 16px; font-weight: 600; }
        .btn-rpg:hover { background: #f59e0b; color: #0f172a; }
    </style>
</head>
<body>
<div class="container">
    <div class="login-card">
        <h2 class="text-center text-warning mb-4"><i class="fas fa-dragon"></i> RPG Login</h2>
        <?php if($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <input type="text" name="username" class="form-control bg-dark text-light border-warning" placeholder="Username" required>
            </div>
            <div class="mb-3">
                <input type="password" name="password" class="form-control bg-dark text-light border-warning" placeholder="Password" required>
            </div>
            <button type="submit" class="btn btn-rpg w-100">Login</button>
        </form>
        <p class="text-center text-secondary mt-3">Belum punya akun? <a href="register.php" class="text-warning">Daftar</a></p>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/js/all.min.js"></script>
</body>
</html>