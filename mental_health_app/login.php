<?php
session_start();
$conn = new mysqli("localhost", "root", "", "mental_health");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Function to sanitize input
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Initialize variables
$login_error = "";
$user_register_error = "";
$user_register_success = "";
$pro_register_error = "";
$pro_register_success = "";

// ----- USER REGISTER -----
if (isset($_POST['user_register'])) {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];
    
    // Basic validation
    if (strlen($password) < 6) {
        $user_register_error = "Password must be at least 6 characters long!";
    } elseif (empty($username)) {
        $user_register_error = "Username is required!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Check if username exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0){
            $user_register_error = "Username already taken!";
        } else {
            $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'user')");
            $stmt->bind_param("ss", $username, $hashed_password);
            if($stmt->execute()) {
                $user_register_success = "✅ User registration successful! You can now login.";
            } else {
                $user_register_error = "⚠️ Registration failed. Please try again.";
            }
        }
        $stmt->close();
    }
}

// ----- PROFESSIONAL REGISTER -----
if (isset($_POST['pro_register'])) {
    $name = sanitizeInput($_POST['name']);
    $email = sanitizeInput($_POST['email']);
    $password = $_POST['password'];
    $specialization = sanitizeInput($_POST['specialization']);
    
    // Basic validation
    if (strlen($password) < 6) {
        $pro_register_error = "Password must be at least 6 characters long!";
    } elseif (empty($name) || empty($email) || empty($specialization)) {
        $pro_register_error = "All fields are required!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Check if email exists
        $stmt = $conn->prepare("SELECT id FROM professionals WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if($result->num_rows > 0){
            $pro_register_error = "Email already registered!";
        } else {
            $stmt = $conn->prepare("INSERT INTO professionals (name, email, password, specialization) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $hashed_password, $specialization);
            if($stmt->execute()) {
                $pro_register_success = "✅ Professional registration successful! You can now login.";
            } else {
                $pro_register_error = "⚠️ Registration failed. Please try again.";
            }
        }
        $stmt->close();
    }
}

// ----- LOGIN -----
if (isset($_POST['login'])) {
    $username_or_email = trim($_POST['username_or_email']);
    $password = $_POST['password'];
    
    if (empty($username_or_email) || empty($password)) {
        $login_error = "⚠️ Please fill in all fields!";
    } else {
        $found_user = false;
        
        // First, try to login as regular user
        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $username_or_email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($user = $result->fetch_assoc()) {
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $stmt->close();
                $conn->close();
                
                // Debug: Log the redirect
                error_log("User logged in: " . $user['username']);
                
                header("Location: dashboard.php");
                exit;
            }
        }
        $stmt->close();

        // If not a regular user, try professional login
        $stmt = $conn->prepare("SELECT id, name, email, password FROM professionals WHERE email = ?");
        $stmt->bind_param("s", $username_or_email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($professional = $result->fetch_assoc()) {
            if (password_verify($password, $professional['password'])) {
                $_SESSION['pro_id'] = $professional['id'];
                $_SESSION['pro_name'] = $professional['name'];
                $_SESSION['pro_email'] = $professional['email'];
                $_SESSION['role'] = 'professional';
                $stmt->close();
                $conn->close();
                
                // Debug: Log the redirect
                error_log("Professional logged in: " . $professional['name']);
                
                header("Location: professional_dashboard.php");
                exit;
            }
        }
        $stmt->close();

        // If both attempts fail
        $login_error = "⚠️ Invalid username/email or password!";
    }
}

// Check if already logged in
if (isset($_SESSION['user_id']) || isset($_SESSION['pro_id'])) {
    if (isset($_SESSION['role']) && $_SESSION['role'] === 'professional') {
        header("Location: professional_dashboard.php");
    } else {
        header("Location: dashboard.php");
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare Pro - Premium Mental Health Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@200;300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@200;300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            --secondary-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            --success-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            --warning-gradient: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            --danger-gradient: linear-gradient(135deg, #ff9a9e 0%, #fecfef 100%);
            --dark-gradient: linear-gradient(135deg, #2c3e50 0%, #3498db 100%);
            --glass-bg: rgba(255, 255, 255, 0.25);
            --glass-border: rgba(255, 255, 255, 0.18);
            --shadow-light: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
            --shadow-glow: 0 0 20px rgba(102, 126, 234, 0.2);
            --text-primary: #2d3748;
            --text-secondary: #4a5568;
            --text-muted: #a0aec0;
            --border-radius: 20px;
            --transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', 'Poppins', sans-serif;
            background: linear-gradient(-45deg, #ee7752, #e73c7e, #23a6d5, #23d5ab);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            min-height: 100vh;
            color: var(--text-primary);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            overflow-x: hidden;
            position: relative;
        }

        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image: 
                radial-gradient(circle at 20% 80%, rgba(120, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 80% 20%, rgba(255, 119, 198, 0.3) 0%, transparent 50%),
                radial-gradient(circle at 40% 40%, rgba(120, 219, 255, 0.3) 0%, transparent 50%);
            pointer-events: none;
            z-index: 0;
        }

        /* Main Container */
        .main-container {
            position: relative;
            z-index: 1;
            max-width: 450px;
            width: 100%;
        }

        .form-container {
            background: var(--glass-bg);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-light);
            overflow: hidden;
            position: relative;
            transform: perspective(1000px) rotateX(5deg);
            transition: var(--transition);
        }

        .form-container::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--primary-gradient);
            border-radius: var(--border-radius) var(--border-radius) 0 0;
        }

        .form-container:hover {
            transform: perspective(1000px) rotateX(0deg) translateY(-10px);
            box-shadow: var(--shadow-glow), var(--shadow-light);
        }

        /* Header */
        .form-header {
            background: var(--primary-gradient);
            padding: 40px 30px 30px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .form-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: shimmer 3s infinite;
        }

        @keyframes shimmer {
            0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
            100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
        }

        .logo-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 15px;
            margin-bottom: 10px;
        }

        .logo {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(10px);
            border: 2px solid rgba(255, 255, 255, 0.3);
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.05); }
        }

        .logo i {
            font-size: 24px;
            color: white;
        }

        .form-title {
            font-family: 'Poppins', sans-serif;
            font-size: 28px;
            font-weight: 800;
            background: linear-gradient(135deg, white, rgba(255,255,255,0.8));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin: 0;
            letter-spacing: -0.5px;
        }

        .form-subtitle {
            font-size: 15px;
            color: rgba(255, 255, 255, 0.9);
            font-weight: 300;
            margin: 0;
            line-height: 1.4;
        }

        /* Form Area */
        .form-area {
            padding: 40px 30px 30px;
            position: relative;
        }

        .form-tabs {
            display: flex;
            margin-bottom: 30px;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 50px;
            padding: 4px;
            backdrop-filter: blur(10px);
        }

        .tab-btn {
            flex: 1;
            background: transparent;
            border: none;
            padding: 12px 20px;
            border-radius: 50px;
            color: rgba(255, 255, 255, 0.7);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            position: relative;
            overflow: hidden;
        }

        .tab-btn.active {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            transform: scale(1.02);
        }

        .tab-btn:hover:not(.active) {
            color: white;
            transform: translateY(-2px);
        }

        .form-section {
            display: none;
            animation: fadeInUp 0.5s ease;
        }

        .form-section.active {
            display: block;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Form Elements */
        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--text-primary);
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-input {
            width: 100%;
            padding: 18px 20px 18px 50px;
            background: rgba(255, 255, 255, 0.9);
            border: 2px solid transparent;
            border-radius: 15px;
            font-size: 15px;
            font-weight: 400;
            transition: var(--transition);
            position: relative;
            font-family: inherit;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
        }

        .form-input:focus {
            outline: none;
            border-color: transparent;
            background: white;
            box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.2), 0 8px 25px rgba(0, 0, 0, 0.15);
            transform: translateY(-2px);
        }

        .input-icon {
            position: absolute;
            left: 18px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-secondary);
            font-size: 16px;
            z-index: 2;
            transition: var(--transition);
            cursor: pointer;
        }

        .form-input:focus + .input-icon {
            color: #667eea;
        }

        /* Messages */
        .message {
            padding: 18px 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            animation: slideInRight 0.5s ease;
            border-left: 5px solid transparent;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .message.success {
            background: linear-gradient(135deg, rgba(76, 175, 80, 0.1), rgba(76, 175, 80, 0.05));
            color: #2e7d32;
            border-left-color: #4caf50;
        }

        .message.error {
            background: linear-gradient(135deg, rgba(244, 67, 54, 0.1), rgba(244, 67, 54, 0.05));
            color: #c62828;
            border-left-color: #f44336;
        }

        .message i {
            font-size: 18px;
            flex-shrink: 0;
        }

        /* Buttons */
        .form-button {
            background: var(--primary-gradient);
            color: white;
            border: none;
            padding: 18px 30px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            position: relative;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .form-button::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
            transition: left 0.6s;
        }

        .form-button:hover::before {
            left: 100%;
        }

        .form-button:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.4);
        }

        .form-button:active:not(:disabled) {
            transform: translateY(-1px);
        }

        .form-button:disabled {
            opacity: 0.7;
            cursor: not-allowed;
            transform: none;
        }

        .secondary-button {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 2px solid rgba(255, 255, 255, 0.3);
            padding: 14px 25px;
            border-radius: 50px;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 15px;
            backdrop-filter: blur(10px);
            width: 100%;
            justify-content: center;
        }

        .secondary-button:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        /* Hidden Class */
        .hidden {
            display: none !important;
        }

        /* Responsive Design */
        @media (max-width: 480px) {
            .main-container {
                padding: 0 10px;
            }
            
            .form-container {
                border-radius: 15px;
                transform: none;
            }
            
            .form-header {
                padding: 30px 20px 25px;
            }
            
            .form-area {
                padding: 30px 20px 25px;
            }
            
            .form-title {
                font-size: 24px;
            }
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,.3);
            border-radius: 50%;
            border-top-color: #fff;
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="form-container">
            <div class="form-header">
                <div class="logo-container">
                    <div class="logo">
                        <i class="fas fa-heartbeat"></i>
                    </div>
                    <h1 class="form-title">MindCare Pro</h1>
                </div>
                <p class="form-subtitle">Your journey to mental wellness starts here</p>
            </div>

            <div class="form-area">
                <!-- Tab Navigation -->
                <div class="form-tabs">
                    <button type="button" class="tab-btn active" onclick="showLogin()">
                        <i class="fas fa-sign-in-alt"></i> Login
                    </button>
                    <button type="button" class="tab-btn" onclick="showUserRegister()">
                        <i class="fas fa-user-plus"></i> User
                    </button>
                    <button type="button" class="tab-btn" onclick="showProRegister()">
                        <i class="fas fa-user-md"></i> Professional
                    </button>
                </div>

                <!-- LOGIN FORM -->
                <div id="loginSection" class="form-section active">
                    <?php if(!empty($login_error)): ?>
                        <div class="message error">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?= htmlspecialchars($login_error) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="login" value="1">
                        <div class="form-group">
                            <label for="username_or_email" class="form-label">
                                <i class="fas fa-user"></i>
                                Username or Email
                            </label>
                            <input type="text" id="username_or_email" name="username_or_email" class="form-input" 
                                   placeholder="Enter your username or email" 
                                   value="<?= isset($_POST['username_or_email']) ? htmlspecialchars($_POST['username_or_email']) : '' ?>" 
                                   required autocomplete="username">
                            <i class="fas fa-user input-icon"></i>
                        </div>
                        
                        <div class="form-group">
                            <label for="password" class="form-label">
                                <i class="fas fa-lock"></i>
                                Password
                            </label>
                            <input type="password" id="password" name="password" class="form-input" 
                                   placeholder="Enter your password" required autocomplete="current-password">
                            <i class="fas fa-eye-slash input-icon" onclick="togglePassword('password')"></i>
                        </div>
                        
                        <button type="submit" class="form-button">
                            <i class="fas fa-sign-in-alt"></i>
                            Sign In
                        </button>
                    </form>
                </div>

                <!-- USER REGISTER FORM -->
                <div id="userSection" class="form-section">
                    <?php if(!empty($user_register_error)): ?>
                        <div class="message error">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?= htmlspecialchars($user_register_error) ?>
                        </div>
                    <?php endif; ?>
                    <?php if(!empty($user_register_success)): ?>
                        <div class="message success">
                            <i class="fas fa-check-circle"></i>
                            <?= htmlspecialchars($user_register_success) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="user_register" value="1">
                        <div class="form-group">
                            <label for="username" class="form-label">
                                <i class="fas fa-user"></i>
                                Username
                            </label>
                            <input type="text" id="username" name="username" class="form-input" 
                                   placeholder="Choose a unique username" 
                                   value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>" 
                                   required autocomplete="username">
                            <i class="fas fa-user input-icon"></i>
                        </div>
                        
                        <div class="form-group">
                            <label for="user_password" class="form-label">
                                <i class="fas fa-lock"></i>
                                Password
                            </label>
                            <input type="password" id="user_password" name="password" class="form-input" 
                                   placeholder="Create a secure password (min 6 chars)" required autocomplete="new-password">
                            <i class="fas fa-eye-slash input-icon" onclick="togglePassword('user_password')"></i>
                        </div>
                        
                        <button type="submit" class="form-button">
                            <i class="fas fa-user-plus"></i>
                            Create Account
                        </button>
                    </form>
                    
                    <button type="button" class="secondary-button" onclick="showLogin()">
                        <i class="fas fa-arrow-left"></i>
                        Back to Login
                    </button>
                </div>

                <!-- PROFESSIONAL REGISTER FORM -->
                <div id="proSection" class="form-section">
                    <?php if(!empty($pro_register_error)): ?>
                        <div class="message error">
                            <i class="fas fa-exclamation-triangle"></i>
                            <?= htmlspecialchars($pro_register_error) ?>
                        </div>
                    <?php endif; ?>
                    <?php if(!empty($pro_register_success)): ?>
                        <div class="message success">
                            <i class="fas fa-check-circle"></i>
                            <?= htmlspecialchars($pro_register_success) ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST" action="">
                        <input type="hidden" name="pro_register" value="1">
                        <div class="form-group">
                            <label for="name" class="form-label">
                                <i class="fas fa-user"></i>
                                Full Name
                            </label>
                            <input type="text" id="name" name="name" class="form-input" 
                                   placeholder="Enter your full name" 
                                   value="<?= isset($_POST['name']) ? htmlspecialchars($_POST['name']) : '' ?>" 
                                   required autocomplete="name">
                            <i class="fas fa-user input-icon"></i>
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="form-label">
                                <i class="fas fa-envelope"></i>
                                Professional Email
                            </label>
                            <input type="email" id="email" name="email" class="form-input" 
                                   placeholder="Enter your professional email" 
                                   value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>" 
                                   required autocomplete="email">
                            <i class="fas fa-envelope input-icon"></i>
                        </div>
                        
                        <div class="form-group">
                            <label for="specialization" class="form-label">
                                <i class="fas fa-stethoscope"></i>
                                Specialization
                            </label>
                            <input type="text" id="specialization" name="specialization" class="form-input" 
                                   placeholder="e.g., Psychologist, Therapist, Counselor" 
                                   value="<?= isset($_POST['specialization']) ? htmlspecialchars($_POST['specialization']) : '' ?>" 
                                   required autocomplete="organization">
                            <i class="fas fa-stethoscope input-icon"></i>
                        </div>
                        
                        <div class="form-group">
                            <label for="pro_password" class="form-label">
                                <i class="fas fa-lock"></i>
                                Password
                            </label>
                            <input type="password" id="pro_password" name="password" class="form-input" 
                                   placeholder="Create a secure password (min 6 chars)" required autocomplete="new-password">
                            <i class="fas fa-eye-slash input-icon" onclick="togglePassword('pro_password')"></i>
                        </div>
                        
                        <button type="submit" class="form-button">
                            <i class="fas fa-user-md"></i>
                            Join as Professional
                        </button>
                    </form>
                    
                    <button type="button" class="secondary-button" onclick="showLogin()">
                        <i class="fas fa-arrow-left"></i>
                        Back to Login
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Simple tab switching functions
        function showLogin() {
            hideAllSections();
            document.getElementById('loginSection').classList.add('active');
            updateActiveTab(0);
        }

        function showUserRegister() {
            hideAllSections();
            document.getElementById('userSection').classList.add('active');
            updateActiveTab(1);
        }

        function showProRegister() {
            hideAllSections();
            document.getElementById('proSection').classList.add('active');
            updateActiveTab(2);
        }

        function hideAllSections() {
            const sections = document.querySelectorAll('.form-section');
            sections.forEach(section => section.classList.remove('active'));
        }

        function updateActiveTab(index) {
            const tabs = document.querySelectorAll('.tab-btn');
            tabs.forEach((tab, i) => {
                if (i === index) {
                    tab.classList.add('active');
                } else {
                    tab.classList.remove('active');
                }
            });
        }

        // Password visibility toggle
        function togglePassword(inputId) {
            const input = document.getElementById(inputId);
            const icon = input.nextElementSibling;
            
            if (input && icon) {
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                } else {
                    input.type = 'password';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                }
            }
        }

        // Enhanced input animations
        document.addEventListener('DOMContentLoaded', function() {
            // Page load animation
            const container = document.querySelector('.form-container');
            container.style.opacity = '0';
            container.style.transform = 'translateY(50px) scale(0.95)';
            
            setTimeout(() => {
                container.style.transition = 'all 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
                container.style.opacity = '1';
                container.style.transform = 'translateY(0) scale(1)';
            }, 200);

            // Auto-focus first input
            setTimeout(() => {
                const firstInput = document.querySelector('.form-input');
                if (firstInput) firstInput.focus();
            }, 500);

            // Input animations
            document.querySelectorAll('.form-input').forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.style.transform = 'scale(1.02)';
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.style.transform = 'scale(1)';
                });

                // Real-time validation feedback for passwords
                if (input.type === 'password') {
                    input.addEventListener('input', function() {
                        const label = this.parentElement.querySelector('.form-label');
                        if (this.value.length < 6) {
                            this.style.borderColor = '#ff6b6b';
                            if (label) label.style.color = '#ff6b6b';
                        } else {
                            this.style.borderColor = '#51cf66';
                            if (label) label.style.color = '#2d3748';
                        }
                    });
                }
            });

            // Success message auto-clear
            const successMessages = document.querySelectorAll('.message.success');
            successMessages.forEach(msg => {
                setTimeout(() => {
                    msg.style.transition = 'all 0.5s ease';
                    msg.style.opacity = '0';
                    msg.style.transform = 'translateX(-20px)';
                    setTimeout(() => {
                        if (msg.parentElement) {
                            msg.remove();
                        }
                    }, 500);
                }, 4000);
            });
        });

        // Keyboard navigation
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                const activeForm = document.querySelector('.form-section.active form');
                if (activeForm) {
                    const submitBtn = activeForm.querySelector('button[type="submit"]:not(:disabled)');
                    if (submitBtn) {
                        e.preventDefault();
                        submitBtn.click();
                    }
                }
            }
        });

        // Form submission feedback
        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function(e) {
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn && !submitBtn.disabled) {
                    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
                    submitBtn.disabled = true;
                }
            });
        });
    </script>
</body>
</html>