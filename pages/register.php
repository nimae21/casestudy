<?php
require_once '../config.php';

if (is_logged_in()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize_input($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $csrf_token = $_POST['csrf_token'];

    if (!validate_csrf_token($csrf_token)) {
        $errors[] = 'Invalid CSRF token.';
    } elseif ($password !== $confirm_password) {
        $errors[] = 'Passwords do not match.';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    } else {
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = 'Username already exists.';
        } else {
            // Register user
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
            if ($stmt->execute([$username, $password_hash, 'cashier'])) {
                $success = 'Registration successful! You can now <a href="../index.php">login here</a>.';
            } else {
                $errors[] = 'Registration failed. Please try again.';
            }
        }
    }
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - POS System</title>
    <!-- Google Fonts for modern typography -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:opsz,wght@14..32,300;14..32,400;14..32,500;14..32,600;14..32,700&display=swap" rel="stylesheet">
    <!-- Font Awesome 6 (free icons) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #f5f7fc;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            position: relative;
        }

        /* subtle background pattern */
        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: radial-gradient(#d1d9e8 0.7px, transparent 0.7px);
            background-size: 28px 28px;
            opacity: 0.4;
            pointer-events: none;
        }

        /* main card container - pure white */
        .register-card {
            background: #FFFFFF;
            max-width: 480px;
            width: 100%;
            padding: 2.5rem 2rem 2.8rem;
            border-radius: 2rem;
            box-shadow: 0 20px 40px -12px rgba(0, 0, 0, 0.12), 0 1px 2px rgba(0, 0, 0, 0.02);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            position: relative;
            z-index: 2;
            border: 1px solid rgba(0, 0, 0, 0.04);
        }

        .register-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 28px 48px -16px rgba(0, 0, 0, 0.18);
        }

        /* header section */
        .brand-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .logo-icon {
            background: #f1f3f7;
            width: 70px;
            height: 70px;
            border-radius: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.2rem;
            font-size: 32px;
            color: #000000;
            transition: all 0.2s;
        }

        h1 {
            font-size: 1.9rem;
            font-weight: 700;
            color: #000000;
            letter-spacing: -0.3px;
            margin-bottom: 0.3rem;
        }

        .welcome-text {
            color: #5b6e8c;
            font-size: 0.95rem;
            font-weight: 400;
            margin-top: 0.25rem;
        }

        /* error & success message styling */
        .error-alert {
            background: #FFF0F0;
            border-left: 4px solid #E11D48;
            padding: 0.9rem 1.2rem;
            border-radius: 1rem;
            margin-bottom: 1.6rem;
            font-size: 0.9rem;
            font-weight: 500;
            color: #B91C1C;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .error-alert i {
            font-size: 1.1rem;
        }

        .success-alert {
            background: #ECFDF5;
            border-left: 4px solid #10B981;
            padding: 0.9rem 1.2rem;
            border-radius: 1rem;
            margin-bottom: 1.6rem;
            font-size: 0.9rem;
            font-weight: 500;
            color: #065F46;
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        .success-alert i {
            font-size: 1.1rem;
        }

        .success-alert a {
            color: #E11D48;
            font-weight: 700;
            text-decoration: none;
        }

        .success-alert a:hover {
            text-decoration: underline;
        }

        .error-list {
            margin: 0;
            padding-left: 1.2rem;
        }

        .error-list li {
            margin-bottom: 0.2rem;
        }

        /* form group styling */
        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            color: #1e293b;
            margin-bottom: 0.6rem;
        }

        label i {
            margin-right: 6px;
            font-size: 0.8rem;
        }

        /* input wrapper for password fields (show/hide) */
        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper input {
            width: 100%;
            padding: 0.9rem 2.5rem 0.9rem 1rem;
            font-size: 1rem;
            border: 1.5px solid #e9edf2;
            border-radius: 1rem;
            background: #FFFFFF;
            transition: all 0.2s;
            font-family: 'Inter', monospace;
            color: #000000;
            outline: none;
        }

        .input-wrapper input:focus {
            border-color: #000000;
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.04);
        }

        /* toggle password button */
        .toggle-password {
            position: absolute;
            right: 14px;
            background: transparent;
            border: none;
            color: #7e8b9f;
            cursor: pointer;
            font-size: 1.1rem;
            padding: 0;
            display: flex;
            align-items: center;
            transition: color 0.2s;
        }

        .toggle-password:hover {
            color: #000000;
        }

        /* regular text input style (username) */
        input[type="text"]:not(.no-style) {
            width: 100%;
            padding: 0.9rem 1rem;
            font-size: 1rem;
            border: 1.5px solid #e9edf2;
            border-radius: 1rem;
            background: #FFFFFF;
            transition: all 0.2s;
            font-family: 'Inter', sans-serif;
            color: #000000;
            outline: none;
        }

        input[type="text"]:focus {
            border-color: #000000;
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.04);
        }

        /* red button primary style */
        .btn-red {
            background: #E11D48;
            border: none;
            padding: 0.9rem 1.2rem;
            font-size: 1rem;
            font-weight: 600;
            border-radius: 2rem;
            color: white;
            width: 100%;
            cursor: pointer;
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            letter-spacing: 0.3px;
            box-shadow: 0 4px 10px rgba(225, 29, 72, 0.2);
        }

        .btn-red:hover {
            background: #BE123C;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(225, 29, 72, 0.3);
        }

        .btn-red:active {
            transform: translateY(1px);
        }

        /* login link section */
        .login-section {
            margin-top: 2rem;
            padding-top: 1.2rem;
            border-top: 1px solid #eff3f8;
            text-align: center;
        }

        .login-section p {
            color: #5b6e8c;
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
        }

        .login-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: transparent;
            font-weight: 600;
            color: #000000;
            text-decoration: none;
            font-size: 0.9rem;
            transition: color 0.2s;
        }

        .login-link i {
            font-size: 0.9rem;
        }

        .login-link:hover {
            color: #E11D48;
        }

        /* password hint text */
        .password-hint {
            font-size: 0.7rem;
            color: #8a99b0;
            margin-top: 6px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        /* responsive */
        @media (max-width: 480px) {
            .register-card {
                padding: 2rem 1.5rem;
            }
            h1 {
                font-size: 1.6rem;
            }
        }

        ::placeholder {
            color: #b9c2d0;
            font-weight: 400;
        }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="brand-header">
            <div class="logo-icon">
                <i class="fas fa-user-plus"></i>
            </div>
            <h1>Create Account</h1>
            <div class="welcome-text">POS System · Join our platform</div>
        </div>

        <!-- Error Messages -->
        <?php if (!empty($errors)): ?>
            <div class="error-alert">
                <i class="fas fa-exclamation-triangle"></i>
                <div>
                    <?php if (count($errors) === 1): ?>
                        <?php echo htmlspecialchars($errors[0]); ?>
                    <?php else: ?>
                        <ul class="error-list">
                            <?php foreach ($errors as $err): ?>
                                <li><?php echo htmlspecialchars($err); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Success Message -->
        <?php if ($success): ?>
            <div class="success-alert">
                <i class="fas fa-check-circle"></i>
                <div><?php echo $success; ?></div>
            </div>
        <?php else: ?>
            <!-- Registration Form (backend untouched) -->
            <form method="post">
                <!-- CSRF token (original hidden field) -->
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user-circle"></i> Username
                    </label>
                    <input type="text" id="username" name="username" placeholder="Choose a username" required autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-key"></i> Password
                    </label>
                    <div class="input-wrapper">
                        <input type="password" id="password" name="password" placeholder="Min 6 characters" required autocomplete="new-password">
                        <button type="button" class="toggle-password" data-target="password" aria-label="Show password">
                            <i class="far fa-eye-slash"></i>
                        </button>
                    </div>
                    <div class="password-hint">
                        <i class="fas fa-info-circle"></i> <span>Must be at least 6 characters</span>
                    </div>
                </div>

                <div class="form-group">
                    <label for="confirm_password">
                        <i class="fas fa-lock"></i> Confirm Password
                    </label>
                    <div class="input-wrapper">
                        <input type="password" id="confirm_password" name="confirm_password" placeholder="Confirm your password" required autocomplete="new-password">
                        <button type="button" class="toggle-password" data-target="confirm_password" aria-label="Show password">
                            <i class="far fa-eye-slash"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-red">
                    <i class="fas fa-user-check"></i> Register
                </button>

                <div class="login-section">
                    <p>Already have an account?</p>
                    <a href="../index.php" class="login-link">
                        <i class="fas fa-sign-in-alt"></i> Login here
                    </a>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <!-- Password visibility toggle for both fields (backend untouched) -->
    <script>
        (function() {
            // Get all toggle password buttons
            const toggleButtons = document.querySelectorAll('.toggle-password');
            
            toggleButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const targetId = this.getAttribute('data-target');
                    const passwordField = document.getElementById(targetId);
                    
                    if (passwordField) {
                        // Toggle password field type
                        const currentType = passwordField.getAttribute('type');
                        const newType = currentType === 'password' ? 'text' : 'password';
                        passwordField.setAttribute('type', newType);
                        
                        // Toggle eye icon
                        const icon = this.querySelector('i');
                        if (icon) {
                            if (newType === 'text') {
                                icon.classList.remove('fa-eye-slash');
                                icon.classList.add('fa-eye');
                            } else {
                                icon.classList.remove('fa-eye');
                                icon.classList.add('fa-eye-slash');
                            }
                        }
                    }
                });
            });

            // Auto-focus username field for better UX
            const usernameInput = document.getElementById('username');
            if (usernameInput) {
                usernameInput.focus();
            }
        })();
    </script>
</body>
</html>