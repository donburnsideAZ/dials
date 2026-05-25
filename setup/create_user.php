<?php
// ============================================================
// Dial System — setup/create_user.php
// Run this ONCE in a browser to create your account, then
// DELETE this file from the server immediately after.
//
// Usage: https://yoursite.com/dials/setup/create_user.php
// ============================================================

require_once __DIR__ . '/../config.php';

$message = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $message = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $message = 'Passwords do not match.';
    } else {
        try {
            $db   = get_db();
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $db->prepare('INSERT INTO users (email, password_hash) VALUES (?, ?)');
            $stmt->execute([$email, $hash]);
            $message = 'Account created! User ID: ' . $db->lastInsertId() . '. Delete this file now.';
            $success = true;
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $message = 'That email already has an account.';
            } else {
                $message = 'Database error: ' . htmlspecialchars($e->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Dial System Account</title>
  <style>
    body { font-family: system-ui, sans-serif; background: #f8f8f8; display: flex; align-items: center; justify-content: center; min-height: 100vh; margin: 0; }
    .box { background: #fff; border: 1px solid #e0e0e0; border-radius: 8px; padding: 32px; width: 100%; max-width: 360px; }
    h2 { font-size: 16px; margin: 0 0 24px; color: #333; }
    label { display: block; font-size: 12px; color: #555; margin-bottom: 4px; margin-top: 16px; }
    input { width: 100%; padding: 10px 12px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; box-sizing: border-box; }
    button { margin-top: 24px; width: 100%; padding: 11px; background: #4a9eff; color: #fff; border: none; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; }
    button:hover { background: #3a8eef; }
    .msg { margin-top: 16px; padding: 10px 12px; border-radius: 6px; font-size: 13px; }
    .msg.ok  { background: #e8f8ef; color: #1a7a3a; border: 1px solid #b2dfc4; }
    .msg.err { background: #fef0f0; color: #c0392b; border: 1px solid #f5c6c6; }
    .warn { margin-top: 20px; font-size: 12px; color: #888; text-align: center; }
  </style>
</head>
<body>
  <div class="box">
    <h2>Create Dial System Account</h2>
    <?php if ($message): ?>
      <div class="msg <?= $success ? 'ok' : 'err' ?>"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if (!$success): ?>
    <form method="post" action="">
      <label>Email</label>
      <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required autofocus>
      <label>Password</label>
      <input type="password" name="password" required>
      <label>Confirm Password</label>
      <input type="password" name="confirm" required>
      <button type="submit">Create Account</button>
    </form>
    <?php endif; ?>
    <p class="warn">⚠ Delete this file from your server after use.</p>
  </div>
</body>
</html>
