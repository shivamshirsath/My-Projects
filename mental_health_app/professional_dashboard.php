<?php
session_start();
include 'db.php';

// Ensure professional is logged in
if(!isset($_SESSION['pro_id'])){
    header("Location: login.php");
    exit();
}

$pro_id = $_SESSION['pro_id'];
$success = "";

// --- Handle reply ---
if(isset($_POST['reply_msg'])){
    $user_id = $_POST['user_id'];
    $msg = trim($_POST['message']);
    if(!empty($msg)){
        $stmt = $pdo->prepare("INSERT INTO chat (user_id, professional_id, sender_type, message) VALUES (?,?, 'professional', ?)");
        if($stmt->execute([$user_id, $pro_id, $msg])){
            $success = "✅ Reply sent successfully!";
        } else {
            $success = "⚠️ Failed to send reply.";
        }
    }
}

// --- Handle deleting message (professional side) ---
if(isset($_GET['delete_id'])){
    $delete_id = (int)$_GET['delete_id'];
    $stmt = $pdo->prepare("DELETE FROM chat WHERE id=? AND professional_id=?");
    if($stmt->execute([$delete_id, $pro_id])){
        $success = "✅ Message deleted successfully!";
    } else {
        $success = "⚠️ Failed to delete message.";
    }
}

// --- Fetch messages sent to this professional ---
$stmt = $pdo->prepare("SELECT c.*, u.username as user_name 
    FROM chat c
    JOIN users u ON c.user_id=u.id
    WHERE c.professional_id=? 
    ORDER BY c.created_at DESC");
$stmt->execute([$pro_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare Pro - Professional Dashboard</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary-blue: #0066CC;
            --secondary-blue: #E8F4FD;
            --success-green: #00C851;
            --warning-orange: #FF8800;
            --danger-red: #FF4444;
            --neutral-gray: #6C757D;
            --light-gray: #F8F9FA;
            --dark-gray: #343A40;
            --white: #FFFFFF;
            --shadow: 0 4px 20px rgba(0, 102, 204, 0.1);
            --shadow-hover: 0 8px 30px rgba(0, 102, 204, 0.15);
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            min-height: 100vh;
            color: var(--dark-gray);
            overflow-x: hidden;
        }

        /* Header */
        .header {
            background: var(--white);
            padding: 0;
            box-shadow: var(--shadow);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-container {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px 30px;
        }

        .logo {
            display: flex;
            align-items: center;
            font-size: 24px;
            font-weight: 700;
            color: var(--primary-blue);
        }

        .logo i {
            margin-right: 10px;
            font-size: 28px;
            color: var(--primary-blue);
        }

        .nav-buttons {
            display: flex;
            gap: 15px;
            align-items: center;
        }

        .nav-btn {
            padding: 12px 24px;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            border: 2px solid transparent;
        }

        .nav-btn.dashboard { 
            background: var(--primary-blue); 
            color: var(--white);
        }
        .nav-btn.logout { 
            background: var(--white);
            color: var(--danger-red);
            border: 2px solid var(--danger-red);
        }

        .nav-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        /* Main Container */
        .pro-container {
            max-width: 900px;
            margin: 40px auto;
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .pro-header {
            background: linear-gradient(135deg, var(--primary-blue), #0052A3);
            color: var(--white);
            padding: 30px;
            text-align: center;
        }

        .pro-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .pro-subtitle {
            font-size: 16px;
            opacity: 0.9;
            color: rgba(255, 255, 255, 0.9);
        }

        /* Pro Area */
        .pro-area {
            padding: 30px;
            display: flex;
            flex-direction: column;
        }

        /* Success Message */
        .success-message {
            background: #D1E7DD;
            color: #0A3622;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid var(--success-green);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Messages Container */
        .messages-container {
            margin-top: 20px;
        }

        .messages-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark-gray);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .message-card {
            background: var(--light-gray);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-blue);
        }

        .message-card:hover {
            background: var(--secondary-blue);
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #E9ECEF;
        }

        .message-user {
            font-size: 16px;
            font-weight: 600;
            color: var(--primary-blue);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .message-meta {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .message-date {
            font-size: 12px;
            color: var(--neutral-gray);
        }

        .delete-link {
            color: var(--danger-red);
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 5px;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .delete-link:hover {
            background: #FFE6E6;
            transform: translateY(-1px);
        }

        .message-content {
            font-size: 14px;
            color: var(--dark-gray);
            line-height: 1.6;
            margin-bottom: 20px;
            padding: 15px;
            background: var(--white);
            border-radius: 10px;
            border-left: 3px solid var(--primary-blue);
        }

        /* Reply Form */
        .reply-form {
            background: var(--white);
            padding: 20px;
            border-radius: 10px;
            border: 2px solid #E9ECEF;
            margin-top: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-gray);
        }

        .form-textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #E9ECEF;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: inherit;
            resize: vertical;
            min-height: 100px;
        }

        .form-textarea:focus {
            outline: none;
            border-color: var(--success-green);
            box-shadow: 0 0 0 3px rgba(0, 200, 81, 0.1);
        }

        .reply-btn {
            background: var(--success-green);
            color: var(--white);
            border: none;
            padding: 12px 25px;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            float: right;
        }

        .reply-btn:hover {
            background: #00A741;
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: var(--neutral-gray);
        }

        .empty-state i {
            font-size: 48px;
            margin-bottom: 20px;
            opacity: 0.5;
            color: var(--primary-blue);
        }

        .empty-state h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: var(--dark-gray);
        }

        .empty-state p {
            font-size: 16px;
            line-height: 1.6;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .nav-container {
                padding: 15px 20px;
                flex-direction: column;
                gap: 15px;
            }

            .nav-buttons {
                width: 100%;
                justify-content: center;
            }

            .pro-container {
                margin: 20px;
                border-radius: 15px;
            }

            .pro-header {
                padding: 20px;
            }

            .pro-title {
                font-size: 24px;
            }

            .pro-area {
                padding: 20px;
            }

            .message-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .message-meta {
                width: 100%;
                justify-content: space-between;
            }

            .reply-btn {
                float: none;
                width: 100%;
                justify-content: center;
            }

            .reply-form {
                padding: 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <div class="nav-container">
            <div class="logo">
                <i class="fas fa-heartbeat"></i>
                MindCare Pro
            </div>
            <div class="nav-buttons">
                <a href="professional_dashboard.php" class="nav-btn dashboard">
                    <i class="fas fa-tachometer-alt"></i>
                    Dashboard
                </a>
                <a href="logout.php" class="nav-btn logout">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>
    </div>

    <!-- Main Professional Container -->
    <div class="pro-container">
        <div class="pro-header">
            <h1 class="pro-title">
                <i class="fas fa-user-md"></i>
                Professional Dashboard
            </h1>
            <p class="pro-subtitle">Manage your client communications</p>
        </div>

        <div class="pro-area">
            <!-- Success Message -->
            <?php if($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <!-- Messages Container -->
            <div class="messages-container">
                <h3 class="messages-title">
                    <i class="fas fa-envelope"></i>
                    Messages from Clients
                </h3>

                <?php if(empty($messages)): ?>
                    <div class="empty-state">
                        <i class="fas fa-inbox"></i>
                        <h3>No messages received yet</h3>
                        <p>Your clients will appear here when they send you messages. Check back later!</p>
                    </div>
                <?php else: ?>
                    <?php foreach($messages as $m): ?>
                        <div class="message-card">
                            <div class="message-header">
                                <div class="message-user">
                                    <i class="fas fa-user"></i>
                                    <?= htmlspecialchars($m['user_name']) ?>
                                </div>
                                <div class="message-meta">
                                    <div class="message-date">
                                        <i class="fas fa-clock"></i>
                                        <?= date('M j, Y g:i A', strtotime($m['created_at'])) ?>
                                    </div>
                                    <a href="?delete_id=<?= $m['id'] ?>" class="delete-link" onclick="return confirm('Are you sure you want to delete this message? This action cannot be undone.');">
                                        <i class="fas fa-trash"></i>
                                        Delete
                                    </a>
                                </div>
                            </div>
                            
                            <div class="message-content">
                                <?= htmlspecialchars($m['message']) ?>
                            </div>

                            <?php if($m['sender_type'] == 'user'): ?>
                                <form method="post" class="reply-form">
                                    <div class="form-group">
                                        <label for="message_<?= $m['id'] ?>" class="form-label">Your Reply</label>
                                        <textarea 
                                            name="message" 
                                            id="message_<?= $m['id'] ?>" 
                                            class="form-textarea" 
                                            placeholder="Type your professional response here..."
                                            required
                                        ></textarea>
                                        <input type="hidden" name="user_id" value="<?= $m['user_id'] ?>">
                                    </div>
                                    <button type="submit" name="reply_msg" class="reply-btn">
                                        <i class="fas fa-reply"></i>
                                        Send Reply
                                    </button>
                                </form>
                            <?php else: ?>
                                <div style="background: #E8F4FD; padding: 15px; border-radius: 10px; margin-top: 10px; border-left: 3px solid var(--success-green);">
                                    <div style="font-weight: 600; color: var(--success-green); margin-bottom: 5px;">
                                        <i class="fas fa-reply"></i> Your Reply
                                    </div>
                                    <div><?= htmlspecialchars($m['message']) ?></div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Page entrance animation
        document.addEventListener('DOMContentLoaded', function() {
            const container = document.querySelector('.pro-container');
            if (container) {
                container.style.opacity = '0';
                container.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    container.style.transition = 'all 0.6s ease';
                    container.style.opacity = '1';
                    container.style.transform = 'translateY(0)';
                }, 100);
            }

            // Auto-focus first reply textarea if exists
            const firstTextarea = document.querySelector('.form-textarea');
            if (firstTextarea) {
                firstTextarea.focus();
            }
        });

        // Auto-resize textareas
        document.addEventListener('DOMContentLoaded', function() {
            const textareas = document.querySelectorAll('.form-textarea');
            textareas.forEach(textarea => {
                textarea.addEventListener('input', function() {
                    this.style.height = 'auto';
                    this.style.height = this.scrollHeight + 'px';
                });
            });
        });
    </script>
</body>
</html>