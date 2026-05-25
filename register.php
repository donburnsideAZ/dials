<?php
// ============================================================
// Dial System — register.php
// Invite-only registration. Requires valid ?invite= token.
// ============================================================

require_once __DIR__ . '/config.php';

session_name(SESSION_NAME);
session_start();

// Already logged in — send to app
if (!empty($_SESSION['user_id'])) {
    header('Location: /dials/app.php');
    exit;
}

// Validate invite token (GET or POST)
$token = trim($_GET['invite'] ?? $_POST['invite'] ?? '');
$token_valid = hash_equals(INVITE_TOKEN, $token);

$error   = '';
$success = false;

if (!$token_valid) {
    // Don't reveal that the token is wrong — just a generic block
    http_response_code(403);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
  <title>Dial System</title>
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
      background: #fff; border: 1px solid #e0e0e0; border-radius: 8px;
      padding: 40px 36px 36px; width: 100%; max-width: 360px; margin: 16px;
      text-align: center;
    }
    .logo { font-size: 11px; font-weight: 700; letter-spacing: 0.12em; color: #888; margin-bottom: 28px; }
    h1 { font-size: 20px; font-weight: 700; color: #000; margin-bottom: 10px; }
    p  { font-size: 14px; color: #888; }
    a  { color: #4a9eff; text-decoration: none; }
  </style>
</head>
<body>
  <div class="card">
    <div class="logo">DIAL SYSTEM</div>
    <h1>Not authorized.</h1>
    <p>You need a valid invite link to create an account.<br><br>
    Already have an account? <a href="/dials/login.php">Sign in →</a></p>
  </div>
</body>
</html>
<?php
    exit;
}

// Handle registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm']  ?? '';

    if (!$email || !$password || !$confirm) {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $db = get_db();

            // Check for existing account
            $stmt = $db->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'An account with that email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $stmt = $db->prepare(
                    'INSERT INTO users (email, password_hash, created_at) VALUES (?, ?, NOW())'
                );
                $stmt->execute([$email, $hash]);
                $success = true;
            }
        } catch (PDOException $e) {
            $error = 'Database error. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0">
  <title>Dial System — Create Account</title>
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
      background: #fff; border: 1px solid #e0e0e0; border-radius: 8px;
      padding: 40px 36px 36px; width: 100%; max-width: 360px; margin: 16px;
    }
    .logo { font-size: 11px; font-weight: 700; letter-spacing: 0.12em; color: #888; margin-bottom: 28px; }
    h1 { font-size: 22px; font-weight: 700; color: #000; margin-bottom: 6px; }
    .subtitle { font-size: 14px; color: #888; margin-bottom: 28px; }
    label {
      display: block; font-size: 12px; font-weight: 500;
      color: #555; margin-bottom: 5px; margin-top: 16px;
    }
    input {
      width: 100%; padding: 10px 12px; border: 1px solid #ccc; border-radius: 6px;
      font-family: inherit; font-size: 15px; color: #000; background: #fff;
      transition: border-color 0.15s;
    }
    input:focus { outline: none; border-color: #4a9eff; }
    .error {
      margin-top: 14px; padding: 10px 12px; background: #fef0f0;
      border: 1px solid #f5c6c6; border-radius: 6px; font-size: 13px; color: #c0392b;
    }
    .success {
      margin-top: 14px; padding: 10px 12px; background: #f0faf4;
      border: 1px solid #a8dbb8; border-radius: 6px; font-size: 13px; color: #1e7e42;
    }
    button[type="submit"] {
      margin-top: 24px; width: 100%; padding: 12px;
      background: #4a9eff; color: #fff; border: none; border-radius: 6px;
      font-family: inherit; font-size: 15px; font-weight: 600;
      cursor: pointer; transition: background 0.15s;
    }
    button[type="submit"]:hover  { background: #3a8eef; }
    button[type="submit"]:active { transform: scale(0.98); }
    .signin-link { margin-top: 20px; text-align: center; font-size: 13px; color: #888; }
    .signin-link a { color: #4a9eff; text-decoration: none; }
  </style>
</head>
<body>
  <div class="card">
    <div class="logo">DIAL SYSTEM</div>

    <?php if ($success): ?>
      <h1>You're in.</h1>
      <p class="subtitle">Account created successfully.</p>
      <div class="success">Your account is ready. You can now sign in.</div>
      <div class="signin-link" style="margin-top:24px;">
        <a href="/dials/login.php">Sign in →</a>
      </div>
    <?php else: ?>
      <h1>Create account.</h1>
      <p class="subtitle">You've been invited to Dial System.</p>

      <?php if ($error): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
      <?php endif; ?>

      <form method="post" action="/dials/register.php">
        <input type="hidden" name="invite" value="<?= htmlspecialchars($token) ?>">

        <label for="email">Email</label>
        <input
          type="email" id="email" name="email"
          value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
          autocomplete="email" required autofocus
        >

        <label for="password">Password <span style="color:#aaa;font-weight:400">(8 characters min)</span></label>
        <input
          type="password" id="password" name="password"
          autocomplete="new-password" required
        >

        <label for="confirm">Confirm password</label>
        <input
          type="password" id="confirm" name="confirm"
          autocomplete="new-password" required
        >

        <button type="submit">Create Account</button>
      </form>

      <div class="signin-link">Already have an account? <a href="/dials/login.php">Sign in →</a></div>
    <?php endif; ?>
  </div>
</body>
</html>
