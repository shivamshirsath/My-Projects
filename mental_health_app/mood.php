<?php
session_start();
include 'db.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// ✅ Handle form submission
if($_SERVER['REQUEST_METHOD'] === 'POST'){

    // Delete mood log
    if(isset($_POST['delete_id'])){
        $delete_id = $_POST['delete_id'];
        $stmt = $pdo->prepare("DELETE FROM mood_logs WHERE id=? AND user_id=?");
        if($stmt->execute([$delete_id, $user_id])){
            $message = "✅ Mood log deleted successfully!";
        } else {
            $message = "⚠️ Failed to delete mood log.";
        }
    }

    // Add new mood log
    elseif(isset($_POST['mood'])){
        $mood = $_POST['mood'];
        $notes = trim($_POST['notes']);
        $stmt = $pdo->prepare("INSERT INTO mood_logs (user_id, mood, notes) VALUES (?, ?, ?)");
        if($stmt->execute([$user_id, $mood, $notes])){
            $message = "✅ Mood logged successfully!";
        } else {
            $message = "⚠️ Failed to log mood.";
        }
    }
}

// Fetch last 7 days moods
$stmt = $pdo->prepare("SELECT id, mood, notes, created_at FROM mood_logs WHERE user_id=? ORDER BY created_at DESC LIMIT 7");
$stmt->execute([$user_id]);
$recent_moods = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare Pro - Mood Tracker</title>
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

        .nav-btn.chat { 
            background: var(--primary-blue); 
            color: var(--white);
        }
        .nav-btn.dashboard { 
            background: var(--success-green); 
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
        .mood-container {
            max-width: 600px;
            margin: 40px auto;
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .mood-header {
            background: linear-gradient(135deg, var(--primary-blue), #0052A3);
            color: var(--white);
            padding: 30px;
            text-align: center;
        }

        .mood-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .mood-subtitle {
            font-size: 16px;
            opacity: 0.9;
            color: rgba(255, 255, 255, 0.9);
        }

        /* Mood Area */
        .mood-area {
            padding: 30px;
            display: flex;
            flex-direction: column;
        }

        /* Message */
        .message {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .message.success {
            background: #D1E7DD;
            color: #0A3622;
            border-left: 4px solid var(--success-green);
        }

        .message.error {
            background: #F8D7DA;
            color: #721C24;
            border-left: 4px solid var(--danger-red);
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: var(--dark-gray);
        }

        .form-select, .form-textarea {
            width: 100%;
            padding: 15px;
            border: 2px solid #E9ECEF;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .form-select:focus, .form-textarea:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(0, 102, 204, 0.1);
        }

        .form-textarea {
            resize: vertical;
            min-height: 120px;
        }

        .submit-btn {
            background: var(--primary-blue);
            color: var(--white);
            border: none;
            padding: 15px 30px;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
            justify-content: center;
            width: 100%;
        }

        .submit-btn:hover {
            background: #0052A3;
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        /* Recent Moods */
        .recent-moods {
            margin-top: 30px;
        }

        .recent-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark-gray);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .mood-item {
            background: var(--light-gray);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
        }

        .mood-item:hover {
            background: var(--secondary-blue);
            transform: translateX(5px);
        }

        .mood-content {
            flex: 1;
        }

        .mood-header-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .mood-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
            color: var(--white);
        }

        .mood-happy { background: var(--success-green); }
        .mood-neutral { background: var(--neutral-gray); }
        .mood-sad { background: #6C757D; }
        .mood-anxious { background: var(--warning-orange); }
        .mood-stressed { background: var(--danger-red); }

        .mood-name {
            font-size: 18px;
            font-weight: 600;
            color: var(--dark-gray);
        }

        .mood-date {
            font-size: 14px;
            color: var(--neutral-gray);
            margin-bottom: 10px;
        }

        .mood-notes {
            font-size: 14px;
            color: var(--dark-gray);
            line-height: 1.5;
        }

        .delete-form {
            display: flex;
            align-items: flex-start;
        }

        .delete-btn {
            background: var(--danger-red);
            color: var(--white);
            border: none;
            padding: 10px 15px;
            border-radius: 8px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
            white-space: nowrap;
        }

        .delete-btn:hover {
            background: #CC0000;
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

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

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--primary-blue);
            text-decoration: none;
            font-weight: 600;
            padding: 12px 20px;
            border-radius: 25px;
            border: 2px solid var(--primary-blue);
            transition: all 0.3s ease;
            margin-top: 20px;
            justify-content: center;
        }

        .back-link:hover {
            background: var(--primary-blue);
            color: var(--white);
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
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

            .mood-container {
                margin: 20px;
                border-radius: 15px;
            }

            .mood-header {
                padding: 20px;
            }

            .mood-title {
                font-size: 24px;
            }

            .mood-area {
                padding: 20px;
            }

            .mood-item {
                flex-direction: column;
                align-items: stretch;
                gap: 15px;
            }

            .delete-form {
                justify-content: flex-end;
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
                <a href="chat.php" class="nav-btn chat">
                    <i class="fas fa-comments"></i>
                    Chat Support
                </a>
                <a href="dashboard.php" class="nav-btn dashboard">
                    <i class="fas fa-chart-line"></i>
                    Dashboard
                </a>
                <a href="logout.php" class="nav-btn logout">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>
    </div>

    <!-- Main Mood Container -->
    <div class="mood-container">
        <div class="mood-header">
            <h1 class="mood-title">
                <i class="fas fa-brain"></i>
                Log Your Mood Today
            </h1>
            <p class="mood-subtitle">Track your emotional wellbeing</p>
        </div>

        <div class="mood-area">
            <!-- Message -->
            <?php if($message): ?>
                <div class="message <?= strpos($message,'✅') !== false ? 'success' : 'error' ?>">
                    <i class="fas <?= strpos($message,'✅') !== false ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>
            
            <!-- Mood Form -->
            <form method="post">
                <div class="form-group">
                    <label for="mood" class="form-label">
                        <i class="fas fa-mood-happy"></i> Select your mood:
                    </label>
                    <select name="mood" id="mood" class="form-select" required>
                        <option value="">--Select--</option>
                        <option value="Happy">😊 Happy</option>
                        <option value="Neutral">😐 Neutral</option>
                        <option value="Sad">😢 Sad</option>
                        <option value="Anxious">😰 Anxious</option>
                        <option value="Stressed">😤 Stressed</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="notes" class="form-label">
                        <i class="fas fa-edit"></i> Notes (optional):
                    </label>
                    <textarea name="notes" id="notes" class="form-textarea" placeholder="Write anything about your mood..."></textarea>
                </div>

                <button type="submit" class="submit-btn">
                    <i class="fas fa-plus"></i>
                    Log Mood
                </button>
            </form>

            <!-- Recent Moods -->
            <div class="recent-moods">
                <h3 class="recent-title">
                    <i class="fas fa-history"></i>
                    Last 7 Days Mood Logs
                </h3>
                <?php if($recent_moods): ?>
                    <?php foreach($recent_moods as $m): ?>
                        <div class="mood-item">
                            <div class="mood-content">
                                <div class="mood-header-item">
                                    <div class="mood-icon mood-<?= strtolower($m['mood']) ?>">
                                        <i class="fas fa-<?= $m['mood'] === 'Happy' ? 'smile' : ($m['mood'] === 'Neutral' ? 'meh' : ($m['mood'] === 'Sad' ? 'frown' : ($m['mood'] === 'Anxious' ? 'exclamation-triangle' : 'exclamation-circle'))) ?>"></i>
                                    </div>
                                    <div>
                                        <div class="mood-name"><?= htmlspecialchars($m['mood']) ?></div>
                                        <div class="mood-date"><?= date('M j, Y', strtotime($m['created_at'])) ?></div>
                                    </div>
                                </div>
                                <?php if($m['notes']): ?>
                                    <div class="mood-notes"><?= htmlspecialchars($m['notes']) ?></div>
                                <?php endif; ?>
                            </div>
                            <form method="post" class="delete-form" onsubmit="return confirm('Are you sure you want to delete this log?');">
                                <input type="hidden" name="delete_id" value="<?= $m['id'] ?>">
                                <button type="submit" class="delete-btn">
                                    <i class="fas fa-trash"></i>
                                    Delete
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-alt"></i>
                        <h3>No mood logs yet</h3>
                        <p>Start tracking your moods by logging your first entry above.</p>
                    </div>
                <?php endif; ?>
            </div>

            <a href="dashboard.php" class="back-link">
                <i class="fas fa-arrow-left"></i>
                Back to Dashboard
            </a>
        </div>
    </div>

    <script>
        // Focus on mood select when page loads
        document.addEventListener('DOMContentLoaded', function() {
            const moodSelect = document.getElementById('mood');
            if (moodSelect) {
                moodSelect.focus();
            }

            // Page entrance animation
            const container = document.querySelector('.mood-container');
            if (container) {
                container.style.opacity = '0';
                container.style.transform = 'translateY(20px)';
                
                setTimeout(() => {
                    container.style.transition = 'all 0.6s ease';
                    container.style.opacity = '1';
                    container.style.transform = 'translateY(0)';
                }, 100);
            }
        });
    </script>
</body>
</html>