<?php
// login.php - Sign-In with Session Auth & Role Routing

require_once 'security.php';
require_once 'admin/db.php';

$errors = [];
$emailValue = '';

// Validate Credentials, Active Status & Route by Role
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = strtolower(trim($_POST['email'] ?? ''));
    $password   = $_POST['password'] ?? '';

    if (!csrf_ok()) {
        $errors[] = 'Your session has expired. Please refresh the page and try again.';
    }

    if ($emailValue === '' || !filter_var($emailValue, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($password === '') {
        $errors[] = 'Please enter your password.';
    }

    if (empty($errors)) {
        // Search user record via prepared statement
        $stmt = $pdo->prepare('
            SELECT user_id, role_id, full_name, email, password_hash, account_status
            FROM users
            WHERE email = :email
            LIMIT 1
        ');
        $stmt->execute(['email' => $emailValue]);
        $user = $stmt->fetch();

        // Verify password hash and active account status
        if (!$user || !password_verify($password, $user['password_hash'])) {
            $errors[] = 'Invalid email or password.';
        } elseif ($user['account_status'] !== 'active') {
            $errors[] = 'Your account is not active. Please contact support.';
        } else {
            // Session: Regenerate session ID to prevent session fixation
            session_regenerate_id(true);
            $_SESSION['user_id']   = (int) $user['user_id'];
            $_SESSION['role_id']   = (int) $user['role_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email']     = $user['email'];

            // Routing: Admin (role_id = 2) -> admin_dashboard.php; Member -> index.html
            if ((int) $user['role_id'] === 2) {
                header('Location: admin/admin_dashboard.php');
            } else {
                $next = $_POST['redirect'] ?? '';
header('Location: ' . (in_array($next, ['checkout.php', 'order_history.php'], true) ? $next : 'index.html'));
            }
            exit;
        }
    }
}

// HTML-escape output safely
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In — BorneoKraf</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="signin-wrap">
        <section class="signin-intro">
            <a class="brand" href="index.html">
                <span class="brand-mark" aria-hidden="true">B</span>
                <span class="brand-name">Borneo<span>Kraf</span></span>
            </a>

            <h1>Borneo <em>Kraf</em></h1>
            <p>Sign in to access your member account, profile, or the storefront admin dashboard.</p>
            <a class="button button-light" href="index.html">Back to Storefront</a>
        </section>

        <main class="signin-card">
            <h2>Member Log In</h2>

            <?php if (!empty($errors)): ?>
                <div class="signin-alert">
                    <ul style="margin:0;padding-left:18px;">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php" novalidate>
                <?php csrf_field(); ?>
                <input type="hidden" name="redirect" value="<?= e($_GET['redirect'] ?? $_POST['redirect'] ?? '') ?>">
                <div class="signin-field">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email" maxlength="100" required
                           value="<?= e($emailValue) ?>" placeholder="aminah@example.com">
                </div>

                <div class="signin-field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" maxlength="64" required>
                </div>

                <button type="submit" class="button button-dark signin-submit">
                    <span>Log In</span>
                    <span aria-hidden="true">&rarr;</span>
                </button>
            </form>

            <p class="signin-meta">
                Don't have an account? <a href="register.php">Create one here</a>
            </p>
        </main>
    </div>

    <script>
    // Check email format and password
    document.addEventListener('DOMContentLoaded', () => {
      const form = document.querySelector('form[action="login.php"]');
      if (!form) return;

      const email = document.getElementById('email');
      const password = document.getElementById('password');

      [email, password].forEach((el) => {
        if (!el) return;
        const msg = document.createElement('div');
        msg.className = 'signin-error';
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
