<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Premium Access</title>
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
            background: linear-gradient(135deg, #f5f7fc 0%, #eef2f6 100%);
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
            background-image: radial-gradient(#cbd5e1 0.8px, transparent 0.8px);
            background-size: 24px 24px;
            opacity: 0.3;
            pointer-events: none;
        }

        /* main card container */
        .login-card {
            background: #FFFFFF;
            max-width: 460px;
            width: 100%;
            padding: 2.5rem 2rem 2.8rem;
            border-radius: 2rem;
            box-shadow: 0 25px 45px -12px rgba(0, 0, 0, 0.2), 0 1px 2px rgba(0, 0, 0, 0.02);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
            position: relative;
            z-index: 2;
        }

        .login-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 32px 55px -16px rgba(0, 0, 0, 0.25);
        }

        /* header section */
        .brand-header {
            text-align: center;
            margin-bottom: 2rem;
        }

        .logo-circle {
            background: #0000000a;
            width: 60px;
            height: 60px;
            border-radius: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 28px;
            color: #000000;
            transition: all 0.2s;
        }

        h1 {
            font-size: 1.9rem;
            font-weight: 700;
            color: #000000;
            letter-spacing: -0.3px;
            margin-bottom: 0.4rem;
        }

        .welcome-text {
            color: #5b6e8c;
            font-size: 0.95rem;
            font-weight: 400;
            margin-top: 0.25rem;
        }

        /* error message styling */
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

        /* form group styling */
        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #1e293b;
            margin-bottom: 0.6rem;
        }

        /* input wrapper for password field (show/hide) */
        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-wrapper input {
            width: 100%;
            padding: 0.9rem 1rem;
            font-size: 1rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 1rem;
            background: #FFFFFF;
            transition: all 0.2s;
            font-family: 'Inter', monospace;
            color: #000000;
            outline: none;
        }

        .input-wrapper input:focus {
            border-color: #000000;
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.05);
        }

        /* show password button inside input */
        .toggle-password {
            position: absolute;
            right: 14px;
            background: transparent;
            border: none;
            color: #5b6e8c;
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

        /* regular text input */
        input[type="text"]:not(.no-style),
        input[type="password"] {
            width: 100%;
            padding: 0.9rem 1rem;
            font-size: 1rem;
            border: 1.5px solid #e2e8f0;
            border-radius: 1rem;
            background: #FFFFFF;
            transition: all 0.2s;
            font-family: 'Inter', sans-serif;
            color: #000000;
        }

        input[type="text"]:focus,
        input[type="password"]:focus {
            border-color: #000000;
            box-shadow: 0 0 0 3px rgba(0, 0, 0, 0.05);
            outline: none;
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
            box-shadow: 0 4px 8px rgba(225, 29, 72, 0.2);
        }

        .btn-red:hover {
            background: #BE123C;
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(225, 29, 72, 0.3);
        }

        .btn-red:active {
            transform: translateY(1px);
        }

        /* extra helper links */
        .helper-links {
            margin-top: 1.8rem;
            text-align: center;
            font-size: 0.85rem;
        }

        .helper-links a {
            color: #1e293b;
            text-decoration: none;
            font-weight: 500;
            border-bottom: 1px dashed #cbd5e1;
            transition: color 0.2s, border-color 0.2s;
        }

        .helper-links a:hover {
            color: #E11D48;
            border-bottom-color: #E11D48;
        }

        /* separator line */
        .divider {
            margin: 1.8rem 0 0;
            height: 1px;
            background: #edf2f7;
        }

        /* responsive */
        @media (max-width: 480px) {
            .login-card {
                padding: 2rem 1.5rem;
            }
            h1 {
                font-size: 1.6rem;
            }
        }

        /* placeholder style */
        ::placeholder {
            color: #a0afc3;
            font-weight: 400;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="brand-header">
            <div class="logo-circle">
                <i class="fas fa-lock"></i>
            </div>
            <h1>Welcome back</h1>
            <div class="welcome-text">Sign in to your secure account</div>
        </div>

        <!-- dynamic PHP error block (if any) -->
        <?php if (isset($error)): ?>
            <div class="error-alert">
                <i class="fas fa-exclamation-triangle"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- login form (backend untouched) -->
        <form method="POST" action="" id="loginForm">
            <div class="form-group">
                <label for="username"><i class="fas fa-user" style="margin-right: 6px;"></i> Username</label>
                <input type="text" id="username" name="username" placeholder="Enter your username" required autocomplete="username">
            </div>

            <div class="form-group">
                <label for="password"><i class="fas fa-key" style="margin-right: 6px;"></i> Password</label>
                <div class="input-wrapper">
                    <input type="password" id="password" name="password" placeholder="••••••••" required autocomplete="current-password">
                    <button type="button" class="toggle-password" id="togglePasswordBtn" aria-label="Show password">
                        <i class="far fa-eye-slash"></i>
                    </button>
                </div>
                <div style="font-size: 0.7rem; color: #6c7a91; margin-top: 6px; text-align: right;">
                    <i class="fas fa-shield-alt"></i> Encrypted connection
                </div>
            </div>

            <button type="submit" class="btn-red">
                <i class="fas fa-arrow-right-to-bracket"></i> Login
            </button>

            <div class="divider"></div>
            <div class="helper-links">
                <a href="#"><i class="far fa-question-circle"></i> Forgot password?</a>
                &nbsp;•&nbsp;
                <a href="#"><i class="fas fa-user-plus"></i> Contact support</a>
            </div>
        </form>
    </div>

    <!-- Simple password visibility toggle script (pure JS, backend unchanged) -->
    <script>
        (function() {
            const toggleBtn = document.getElementById('togglePasswordBtn');
            const passwordField = document.getElementById('password');

            if (toggleBtn && passwordField) {
                toggleBtn.addEventListener('click', function() {
                    // toggle password visibility
                    const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
                    passwordField.setAttribute('type', type);
                    // toggle eye icon
                    const icon = toggleBtn.querySelector('i');
                    if (icon) {
                        if (type === 'text') {
                            icon.classList.remove('fa-eye-slash');
                            icon.classList.add('fa-eye');
                        } else {
                            icon.classList.remove('fa-eye');
                            icon.classList.add('fa-eye-slash');
                        }
                    }
                });
            }

            // Optional: small UX enhancement - if username field present, auto focus
            const usernameInput = document.getElementById('username');
            if (usernameInput) {
                usernameInput.focus();
            }
        })();
    </script>
</body>
</html>