<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Takda</title>
    <link rel="stylesheet" href="/Takda/public/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card two-column">
            <!-- Left Panel - Branding Section -->
            <div class="auth-branding">
                <div class="branding-content">
                    <div class="brand-icon">
                        <img src="/Takda/public/assets/logo.png" alt="Takda Logo" class="logo-image">
                    </div>
                    <h1>Welcome Back</h1>
                    <p class="tagline">Sign in to continue managing your academic schedule.</p>
                    
                    <div class="feature-list">
                        <div class="feature-item">
                            <span class="check-icon"></span>
                            <span>Access your timetable</span>
                        </div>
                        <div class="feature-item">
                            <span class="check-icon"></span>
                            <span>Track your progress</span>
                        </div>
                        <div class="feature-item">
                            <span class="check-icon"></span>
                            <span>Manage your tasks</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Panel - Login Form -->
            <div class="auth-form">
                <div class="form-content">
                    <h2>Login</h2>
                    <p class="form-subtitle">Access your account</p>
                    
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="auth-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="/Takda/public/index.php?url=login">
                        <div class="input-group">
                            <input type="text" name="username" placeholder="Username" required>
                        </div>
                        
                        <div class="input-group">
                            <input type="password" name="password" id="password" placeholder="Password" required>
                            <span class="toggle-password" onclick="togglePassword()"></span>
                        </div>
                        
                        <button type="submit" class="register-btn">Login</button>
                        
                        <p class="login-link" style="color: #a0aec0;">
                            Don't have an account? <a href="/Kairo/register" style="color: #face30;">Register here</a>
                        </p>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
        }
    </script>
</body>
</html>