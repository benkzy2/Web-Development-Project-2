<?php
// login.php - User login with session authentication and password verification
session_start();
require_once 'db.php';

$errors = [];
$emailValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = strtolower(trim($_POST['email'] ?? ''));
    $password   = $_POST['password'] ?? '';

    if ($emailValue === '' || !filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        $stmt = $pdo->prepare('
            SELECT user_id, role_id, full_name, email, password_hash, account_status
            FROM users
            WHERE email = :email
            LIMIT 1
        ');
        $stmt->execute(['email' => $emailValue]);
        $user = $stmt->fetch();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Invalid email or password.';
        } elseif ($user['account_status'] !== 'active') {
            $errors[] = 'Your account is not active. Please contact support.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int) $user['user_id'];
            $_SESSION['role_id']   = (int) $user['role_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email']     = $user['email'];

            header('Location: profile.php');
            exit;
        }
    }
}

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In - BorneoKraf</title>

    <link rel="stylesheet" href="style.css">
    <style>
      .auth-wrap {
        max-width: 520px;
        margin: 48px auto;
        padding: 32px;
        background: var(--paper);
        border: 1px solid var(--line);
      }
      .auth-wrap h1 {
        font: 500 34px/1.15 var(--serif);
        margin: 0 0 20px;
      }
      .auth-field {
        margin-bottom: 16px;
      }
      .auth-field label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        margin-bottom: 6px;
      }
      .auth-field input {
        width: 100%;
        height: 42px;
        padding: 0 12px;
        border: 1px solid var(--line);
        background: var(--cream);
        color: var(--ink);
      }
      .auth-error-msg {
        color: var(--rust);
        font-size: 12px;
        margin-top: 5px;
        min-height: 16px;
      }
      .auth-alert-error {
        background: #fdf2ee;
        border-left: 3px solid var(--rust);
        padding: 12px 14px;
        margin-bottom: 18px;
        color: var(--ink);
        font-size: 13px;
      }
      .auth-links {
        margin-top: 18px;
        font-size: 13px;
      }
      .auth-links a {
        color: var(--green-dark);
        font-weight: 600;
        text-decoration: underline;
      }
    </style>
</head>
<body>
    <div class="auth-wrap">
        <h1>Member Log In</h1>

        <?php if (!empty($errors)): ?>
            <div class="auth-alert-error">
                <ul style="margin: 0; padding-left: 18px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="login.php" novalidate>
            <div class="auth-field">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" maxlength="100" required
                       value="<?= e($emailValue) ?>" placeholder="aminah@example.com">
            </div>

            <div class="auth-field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" maxlength="64" required>
            </div>

            <button type="submit" class="button button-dark">Log In</button>
        </form>

        <p class="auth-links">
            Don't have an account? <a href="register.php">Create one here</a> ·
            <a href="index.html">Back to Storefront</a>
        </p>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
      const form = document.querySelector('form[action="login.php"]');
      if (!form) return;

      const email = document.getElementById('email');
      const password = document.getElementById('password');

      [email, password].forEach((el) => {
        if (!el) return;
        const msg = document.createElement('div');
        msg.className = 'auth-error-msg';
        msg.id = `${el.id}_error`;
        el.insertAdjacentElement('afterend', msg);
      });

      function setError(el, text) {
        const errBox = document.getElementById(`${el.id}_error`);
        if (errBox) errBox.textContent = text;
        el.style.borderColor = text ? 'var(--rust)' : 'var(--line)';
        return !text;
      }

      function validateField(el) {
        if (el === email) {
          const v = el.value.trim();
          if (!v || v.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) {
            return setError(el, 'Enter a valid email address.');
          }
          return setError(el, '');
        }
        if (el === password) {
          if (!el.value) {
            return setError(el, 'Password is required.');
          }
          return setError(el, '');
        }
        return true;
      }

      [email, password].forEach((el) => {
        if (!el) return;
        el.addEventListener('input', () => validateField(el));
        el.addEventListener('change', () => validateField(el));
      });

      form.addEventListener('submit', (e) => {
        let allValid = true;
        [email, password].forEach((el) => {
          if (el && !validateField(el)) allValid = false;
        });
        if (!allValid) e.preventDefault();
      });
    });
    </script>
</body>
</html>