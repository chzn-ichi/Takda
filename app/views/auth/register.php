<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Takda</title>
    <link rel="stylesheet" href="/Kairo/public/css/style.css">
</head>
<body class="auth-page">
    <div class="auth-container">
        <div class="auth-card two-column">
            <!-- Left Panel - Branding Section -->
            <div class="auth-branding">
                <div class="branding-content">
                    <div class="brand-icon">
                        <img src="/Kairo/public/assets/logo.png" alt="Takda Logo" class="logo-image">
                    </div>
                    <h1>Takda</h1>
                    <p class="tagline">Manage your academic schedule efficiently with our comprehensive timetable management system.</p>
                    
                    <div class="feature-list">
                        <div class="feature-item">
                            <span class="check-icon"></span>
                            <span>Easy schedule management</span>
                        </div>
                        <div class="feature-item">
                            <span class="check-icon"></span>
                            <span>Track your courses</span>
                        </div>
                        <div class="feature-item">
                            <span class="check-icon"></span>
                            <span>Never miss a class</span>
                        </div>
                        <div class="feature-item">
                            <span class="check-icon"></span>
                            <span>Organized dashboard</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Panel - Registration Form -->
            <div class="auth-form">
                <div class="form-content">
                    <h2>Create Account</h2>
                    <p class="form-subtitle">Join us to start managing your timetable</p>
                    
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="auth-error"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
                    <?php endif; ?>
                    
                    <form method="POST" action="/Kairo/public/index.php?url=register">
                        <div class="input-group">
                            <input type="text" name="fullname" placeholder="Full Name" required>
                        </div>
                        
                        <div class="input-group">
                            <input type="email" name="email" placeholder="Email Address" required>
                        </div>
                        
                        <div class="input-group">
                            <input type="password" name="password" id="password" placeholder="Password" required>
                            <span class="toggle-password" onclick="togglePassword()"></span>
                        </div>
                        
                        <div class="input-group">
                            <input type="password" name="confirm_password" id="confirm_password" placeholder="Confirm Password" required>
                        </div>
                        
                        <button type="submit" class="register-btn">Register Now</button>
                        
                        <p class="login-link">
                            Already have an account? <a href="/Kairo/login">Login here</a>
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