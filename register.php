<?php
// register.php - User registration with server-side validation and password hashing
require_once 'security.php';
require_once 'admin/db.php';

$malaysianStates = [
    'Johor', 'Kedah', 'Kelantan', 'Melaka', 'Negeri Sembilan',
    'Pahang', 'Penang', 'Perak', 'Perlis', 'Sabah',
    'Sarawak', 'Selangor', 'Terengganu',
    'Kuala Lumpur', 'Labuan', 'Putrajaya'
];

$errors = [];
$successMessage = '';

$values = [
    'full_name'        => '',
    'email'            => '',
    'contact_number'   => '',
    'delivery_address' => '',
    'state'            => 'Sarawak',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['full_name']        = trim($_POST['full_name'] ?? '');
    $values['email']            = strtolower(trim($_POST['email'] ?? ''));
    $values['contact_number']   = trim($_POST['contact_number'] ?? '');
    $values['delivery_address'] = trim($_POST['delivery_address'] ?? '');
    $values['state']            = trim($_POST['state'] ?? '');
    $password                   = $_POST['password'] ?? '';
    $confirmPassword            = $_POST['confirm_password'] ?? '';

    if (!csrf_ok()) {
        $errors[] = 'Your session has expired. Please refresh the page and try again.';
    }

    // 1. Full name: 3-100 chars; letters, spaces, and ' - . @ / only
    if ($values['full_name'] === '') {
        $errors[] = 'Full name is required.';
    } elseif (mb_strlen($values['full_name']) < 3 || mb_strlen($values['full_name']) > 100) {
        $errors[] = 'Full name must be between 3 and 100 characters.';
    } elseif (!preg_match("/^[A-Za-z\s'.@\/-]+$/u", $values['full_name'])) {
        $errors[] = "Full name can only contain letters, spaces, and ' - . @ / characters.";
    }

    // 2. Email: valid format, max 100 chars, stored in lowercase, unique
    if ($values['email'] === '') {
        $errors[] = 'Email is required.';
    } elseif (mb_strlen($values['email']) > 100 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address (maximum 100 characters).';
    }

    // 3. Contact number: Malaysian mobile (01 + 8-9 digits, or +60 replacing leading 0)
    $normalizedPhone = preg_replace('/[\s-]/', '', $values['contact_number']);
    if (!preg_match('/^(?:01\d{8,9}|\+601\d{8,9})$/', $normalizedPhone)) {
        $errors[] = 'Contact number must be a valid Malaysian mobile number (e.g. 0128765432 or +60128765432).';
    } else {
        $values['contact_number'] = $normalizedPhone;
    }

    // Combine street/postcode/city with chosen state while respecting 10-200 char limit
    $fullAddress = $values['delivery_address'];
    if ($values['state'] !== '' && stripos($fullAddress, $values['state']) === false) {
        $fullAddress .= ', ' . $values['state'];
    }

    // 4. Delivery address: 10-200 chars; 5-digit postcode, city, state from list
    if (!in_array($values['state'], $malaysianStates, true)) {
        $errors[] = 'Please select a valid Malaysian state.';
    }
    if (mb_strlen($fullAddress) < 10 || mb_strlen($fullAddress) > 200) {
        $errors[] = 'Delivery address must be between 10 and 200 characters.';
    } elseif (!preg_match('/\b\d{5}\b/', $fullAddress)) {
        $errors[] = 'Delivery address must include a 5-digit postcode.';
    } elseif (!preg_match('/\b\d{5}[\s,]+[A-Za-z]/', $values['delivery_address'])) {
        $errors[] = 'Delivery address must include the city after the postcode (e.g. 94300 Kota Samarahan).';
    }

    // 5. Password: 10-64 chars, uppercase, lowercase, number, special char + matching confirmation
    if (mb_strlen($password) < 10 || mb_strlen($password) > 64) {
        $errors[] = 'Password must be between 10 and 64 characters.';
    } elseif (
        !preg_match('/[A-Z]/', $password) ||
        !preg_match('/[a-z]/', $password) ||
        !preg_match('/\d/', $password) ||
        !preg_match('/[^A-Za-z0-9]/', $password)
    ) {
        $errors[] = 'Password must include at least one uppercase letter, lowercase letter, number, and special character.';
    } elseif ($password !== $confirmPassword) {
        $errors[] = 'Password confirmation does not match.';
    }

    // Check if email already exists
    if (empty($errors)) {
        $stmt = $pdo->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $values['email']]);
        if ($stmt->fetch()) {
            $errors[] = 'An account with that email address already exists.';
        }
    }

    // Insert new member with hashed password
    if (empty($errors)) {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        $insert = $pdo->prepare('
            INSERT INTO users (
                role_id, full_name, email, contact_number, delivery_address, password_hash, account_status
            ) VALUES (
                :role_id, :full_name, :email, :contact_number, :delivery_address, :password_hash, :account_status
            )
        ');

        $insert->execute([
            'role_id'          => 1, // Customer
            'full_name'        => $values['full_name'],
            'email'            => $values['email'],
            'contact_number'   => $values['contact_number'],
            'delivery_address' => $fullAddress,
            'password_hash'    => $passwordHash,
            'account_status'   => 'active',
        ]);

        $successMessage = 'Registration successful! You can now log in with your email and password.';
        $values = [
            'full_name'        => '',
            'email'            => '',
            'contact_number'   => '',
            'delivery_address' => '',
            'state'            => 'Sarawak',
        ];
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
    <title>Register - BorneoKraf</title>

    <link rel="stylesheet" href="css/style.css">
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
      .auth-field input,
      .auth-field select {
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
      .auth-alert-success {
        background: #eef5ef;
        border-left: 3px solid var(--green);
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
        <h1>Create Member Account</h1>

        <?php if (!empty($errors)): ?>
            <div class="auth-alert-error">
                <ul style="margin: 0; padding-left: 18px;">
                    <?php foreach ($errors as $error): ?>
                        <li><?= e($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($successMessage !== ''): ?>
            <div class="auth-alert-success">
                <?= e($successMessage) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php" novalidate>
          <?php csrf_field(); ?>
            <div class="auth-field">
                <label for="full_name">Full Name</label>
                <input type="text" id="full_name" name="full_name" maxlength="100" required
                       value="<?= e($values['full_name']) ?>" placeholder="Siti Aminah binti Ali">
            </div>

            <div class="auth-field">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" maxlength="100" required
                       value="<?= e($values['email']) ?>" placeholder="aminah@example.com">
            </div>

            <div class="auth-field">
                <label for="contact_number">Contact Number</label>
                <input type="text" id="contact_number" name="contact_number" maxlength="13" required
                       value="<?= e($values['contact_number']) ?>" placeholder="0128765432">
            </div>

            <div class="auth-field">
                <label for="delivery_address">Street, Postcode &amp; City</label>
                <input type="text" id="delivery_address" name="delivery_address" maxlength="180" required
                       value="<?= e($values['delivery_address']) ?>" placeholder="Lot 12, Jalan Muara Tuang, 94300 Kota Samarahan">
            </div>

            <div class="auth-field">
                <label for="state">State</label>
                <select id="state" name="state" required>
                    <?php foreach ($malaysianStates as $st): ?>
                        <option value="<?= e($st) ?>" <?= $values['state'] === $st ? 'selected' : '' ?>>
                            <?= e($st) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="auth-field">
                <label for="password">Password (10–64 chars, upper/lower/number/symbol)</label>
                <input type="password" id="password" name="password" minlength="10" maxlength="64" required>
            </div>

            <div class="auth-field">
                <label for="confirm_password">Confirm Password</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="10" maxlength="64" required>
            </div>

            <button type="submit" class="button button-dark">Register</button>
        </form>

        <p class="auth-links">Already have an account? <a href="login.php">Log in here</a>.</p>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
      const form = document.querySelector('form[action="register.php"]');
      if (!form) return;

      const fullName = document.getElementById('full_name');
      const email = document.getElementById('email');
      const contact = document.getElementById('contact_number');
      const address = document.getElementById('delivery_address');
      const state = document.getElementById('state');
      const password = document.getElementById('password');
      const confirmPassword = document.getElementById('confirm_password');

      [fullName, email, contact, address, state, password, confirmPassword].forEach((el) => {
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
        if (el === fullName) {
          const v = el.value.trim();
          if (v.length < 3 || v.length > 100) return setError(el, 'Full name must be 3–100 characters.');
          if (!/^[A-Za-z\s'.@/-]+$/.test(v)) return setError(el, "Only letters, spaces, and ' - . @ / are allowed.");
          return setError(el, '');
        }

        if (el === email) {
          const v = el.value.trim();
          if (!v || v.length > 100 || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) {
            return setError(el, 'Enter a valid email address (max 100 characters).');
          }
          return setError(el, '');
        }

        if (el === contact) {
          const v = el.value.replace(/[\s-]/g, '');
          if (!/^(?:01\d{8,9}|\+601\d{8,9})$/.test(v)) {
            return setError(el, 'Use a valid Malaysian mobile number (e.g. 0128765432 or +60128765432).');
          }
          return setError(el, '');
        }

        if (el === address) {
          const street = el.value.trim();
          const st = state ? state.value.trim() : '';
          const combined = st && !street.toLowerCase().includes(st.toLowerCase())
            ? `${street}, ${st}`
            : street;
          if (combined.length < 10 || combined.length > 200) {
            return setError(el, 'Delivery address must be 10–200 characters.');
          }
          if (!/\b\d{5}\b/.test(combined)) {
            return setError(el, 'Include a 5-digit postcode.');
          }
          if (!/\b\d{5}[\s,]+[A-Za-z]/.test(street)) {
            return setError(el, 'Add the city after the postcode (e.g. 94300 Kota Samarahan).');
          }
          return setError(el, '');
        }

        if (el === password) {
          const v = el.value;
          if (v.length < 10 || v.length > 64) {
            return setError(el, 'Password must be 10–64 characters.');
          }
          if (!/[A-Z]/.test(v) || !/[a-z]/.test(v) || !/\d/.test(v) || !/[^A-Za-z0-9]/.test(v)) {
            return setError(el, 'Include uppercase, lowercase, number, and special character.');
          }
          return setError(el, '');
        }

        if (el === confirmPassword) {
          if (el.value !== password.value || el.value === '') {
            return setError(el, 'Passwords must match.');
          }
          return setError(el, '');
        }

        return true;
      }

      [fullName, email, contact, address, state, password, confirmPassword].forEach((el) => {
        if (!el) return;
        el.addEventListener('input', () => validateField(el));
        el.addEventListener('change', () => validateField(el));
      });

      form.addEventListener('submit', (e) => {
        let allValid = true;
        [fullName, email, contact, address, state, password, confirmPassword].forEach((el) => {
          if (el && !validateField(el)) allValid = false;
        });
        if (!allValid) {
          e.preventDefault();
        }
      });
    });
    </script>
</body>
</html>
