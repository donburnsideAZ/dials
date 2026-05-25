<?php
// ============================================================
// Dial System — login.php
// ============================================================

require_once __DIR__ . '/config.php';

session_name(SESSION_NAME);
session_start();

// Already logged in
if (!empty($_SESSION['user_id'])) {
    header('Location: /dials/app.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        try {
            $db   = get_db();
            $stmt = $db->prepare('SELECT id, password_hash FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                header('Location: /dials/app.php');
                exit;
            } else {
                $error = 'Invalid email or password.';
            }
        } catch (PDOException $e) {
            $error = 'Database error. Please try again.';
        }
    } else {
        $error = 'Please enter your email and password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
  <title>Dial System — Login</title>
  <style>
    *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
    body {
      font-family: 'SF Pro Display', system-ui, -apple-system, sans-serif;
      background: #f8f8f8;
      display: flex; align-items: center; justify-content: center;
      min-height: 100dvh;
      -webkit-font-smoothing: antialiased;
    }
    .card {
      background: #fff;
      border: 1px solid #e0e0e0;
      border-radius: 8px;
      padding: 40px 36px 36px;
      width: 100%;
      max-width: 360px;
      margin: 16px;
    }
    .logo {
      font-size: 11px;
      font-weight: 700;
      letter-spacing: 0.12em;
      color: #888;
      margin-bottom: 28px;
    }
    h1 {
      font-size: 22px;
      font-weight: 700;
      color: #000;
      margin-bottom: 6px;
    }
    .subtitle {
      font-size: 14px;
      color: #888;
      margin-bottom: 28px;
    }
    label {
      display: block;
      font-size: 12px;
      font-weight: 500;
      color: #555;
      margin-bottom: 5px;
      margin-top: 16px;
    }
    input {
      width: 100%;
      padding: 10px 12px;
      border: 1px solid #ccc;
      border-radius: 6px;
      font-family: inherit;
      font-size: 15px;
      color: #000;
      background: #fff;
      transition: border-color 0.15s;
    }
    input:focus { outline: none; border-color: #4a9eff; }
    .error {
      margin-top: 14px;
      padding: 10px 12px;
      background: #fef0f0;
      border: 1px solid #f5c6c6;
      border-radius: 6px;
      font-size: 13px;
      color: #c0392b;
    }
    button[type="submit"] {
      margin-top: 24px;
      width: 100%;
      padding: 12px;
      background: #4a9eff;
      color: #fff;
      border: none;
      border-radius: 6px;
      font-family: inherit;
      font-size: 15px;
      font-weight: 600;
      cursor: pointer;
      transition: background 0.15s;
    }
    button[type="submit"]:hover  { background: #3a8eef; }
    button[type="submit"]:active { transform: scale(0.98); }
    .register-link { margin-top: 20px; text-align: center; font-size: 13px; color: #888; }
    .register-link a { color: #4a9eff; text-decoration: none; }
  </style>
</head>
<body>
  <div class="card">
    <div class="logo">DIAL SYSTEM</div>
    <h1>Welcome back.</h1>
    <p class="subtitle">Sign in to log your state.</p>

    <?php if ($error): ?>
      <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/dials/login.php">
      <label for="email">Email</label>
      <input
        type="email"
        id="email"
        name="email"
        value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
        autocomplete="email"
        required
        autofocus
      >
      <label for="password">Password</label>
      <input
        type="password"
        id="password"
        name="password"
        autocomplete="current-password"
        required
      >
      <button type="submit">Sign In</button>
    </form>
    <div class="register-link">Need an account? <a href="/dials/register.php">Create one →</a></div>
  </div>
</body>
</html>
