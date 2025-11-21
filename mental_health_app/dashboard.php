<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Enable PDO error reporting
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// --- Motivational Prompts ---
$prompts = [
    "Keep going! Every small step counts.",
    "You are stronger than you think.",
    "Take a deep breath and reset your mind.",
    "Remember to celebrate your small wins today.",
    "Focus on the positive moments you experienced today.",
    "Self-care is not selfish; take some time for yourself.",
    "One step at a time. You've got this!"
];

// --- Fetch last 7 days moods ---
$stmt = $pdo->prepare("SELECT mood, COUNT(*) as count, DATE(created_at) as date
    FROM mood_logs
    WHERE user_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(created_at), mood");
$stmt->execute([$user_id]);
$mood_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Prepare data for Chart.js
$chart_dataset = ['Happy'=>[], 'Neutral'=>[], 'Sad'=>[], 'Anxious'=>[], 'Stressed'=>[]];
$dates = [];
for ($i=6; $i>=0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $dates[] = $date;
    foreach ($chart_dataset as $mood => $arr) {
        $chart_dataset[$mood][] = 0;
    }
}

// Map database results to chart dataset
foreach($mood_data as $row){
    $index = array_search($row['date'], $dates);
    if($index !== false){
        $chart_dataset[$row['mood']][$index] = (int)$row['count'];
    }
}

// Summary
$mood_scores = ['Happy'=>5, 'Neutral'=>3, 'Sad'=>1, 'Anxious'=>2, 'Stressed'=>1];
$total = 0; $count = 0; $mood_count = [];
foreach($mood_data as $row){
    $total += $mood_scores[$row['mood']] * $row['count'];
    $count += $row['count'];
    $mood_count[$row['mood']] = ($mood_count[$row['mood']] ?? 0) + $row['count'];
}
$average_mood = $count > 0 ? round($total / $count, 2) : 0;
$most_common_mood = $count > 0 ? array_search(max($mood_count), $mood_count) : "N/A";

// --- Fetch professionals ---
$stmt = $pdo->query("SELECT * FROM professionals");
$professionals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- Handle sending message ---
if (isset($_POST['send_msg'])) {
    $pro_id = $_POST['professional_id'];
    $msg = trim($_POST['message']);

    if (!empty($msg)) {
        if (!isset($_SESSION['last_sent_msg']) || $_SESSION['last_sent_msg'] !== md5($msg)) {
            $stmt = $pdo->prepare("INSERT INTO chat 
                (user_id, professional_id, sender_type, sender_id, receiver_id, message, user_deleted, pro_deleted) 
                VALUES (?, ?, ?, ?, ?, ?, 0, 0)");
            $stmt->execute([$user_id, $pro_id, 'user', $user_id, $pro_id, $msg]);

            $_SESSION['last_sent_msg'] = md5($msg);
        }
        $success_msg = "Message sent successfully!";
    }
}

// --- Handle deleting message ---
if (isset($_GET['delete_id'])) {
    $delete_id = (int)$_GET['delete_id'];
    $stmt = $pdo->prepare("UPDATE chat SET user_deleted=1 WHERE id=? AND user_id=?");
    $stmt->execute([$delete_id, $user_id]);
}

// --- Fetch chat messages ---
$stmt = $pdo->prepare("SELECT c.*, p.name AS professional_name
    FROM chat c
    JOIN professionals p ON c.professional_id=p.id
    WHERE c.user_id=? AND c.user_deleted=0
    ORDER BY c.created_at ASC");
$stmt->execute([$user_id]);
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// --- AI Weekly Insight ---
$stmt = $pdo->prepare("SELECT sender, message FROM messages 
    WHERE user_id = ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) 
    ORDER BY created_at ASC");
$stmt->execute([$user_id]);
$chat_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

$prompt = "You are a digital mental health assistant.\n";
$prompt .= "User's moods this week: " . json_encode($mood_data) . "\n";
$prompt .= "User's conversations: " . json_encode($chat_history) . "\n";
$prompt .= "Provide a short reflection and suggest one simple stress-relief exercise.";

$ai_insight = "No AI insight available.";
if(!empty($chat_history) || !empty($mood_data)){
    $apiKey = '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';
    $apiUrl = "https://openrouter.ai/api/v1/chat/completions";
    $data = [
        "model" => "gpt-3.5-turbo",
        "messages" => [
            ["role"=>"system","content"=>"You are a helpful mental health assistant."],
            ["role"=>"user","content"=>$prompt]
        ]
    ];
    $headers = [
        "Authorization: Bearer $apiKey",
        "Content-Type: application/json"
    ];
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $response = curl_exec($ch);
    curl_close($ch);
    if($response){
        $res = json_decode($response,true);
        $ai_insight = $res['choices'][0]['message']['content'] ?? "Please Click On Generate New Insight.";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare Pro - Clinical Dashboard</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
            background: var(--success-green); 
            color: var(--white);
        }
        .nav-btn.mood { 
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
        .dashboard-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
        }

        /* Cards */
        .card {
            background: var(--white);
            border-radius: 20px;
            padding: 30px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            border-left: 4px solid var(--primary-blue);
        }

        .card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-hover);
        }

        .card-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
            gap: 15px;
        }

        .card-icon {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            background: var(--secondary-blue);
            color: var(--primary-blue);
        }

        .card-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--dark-gray);
        }

        /* Full Width Cards */
        .card.full-width {
            grid-column: 1 / -1;
        }

        .card.half-width {
            grid-column: span 1;
        }

        /* Motivational Card */
        .motivation-card {
            background: linear-gradient(135deg, #0066CC 0%, #004499 100%);
            color: var(--white);
            text-align: center;
            border-left: 4px solid rgba(255, 255, 255, 0.3);
        }

        .motivation-text {
            font-size: 18px;
            font-weight: 500;
            line-height: 1.6;
            margin: 20px 0;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .stat-item {
            background: var(--light-gray);
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            transition: all 0.3s ease;
        }

        .stat-item:hover {
            background: var(--secondary-blue);
            transform: scale(1.05);
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary-blue);
            display: block;
        }

        .stat-label {
            font-size: 14px;
            color: var(--neutral-gray);
            margin-top: 5px;
            font-weight: 500;
        }

        /* Chart Container */
        .chart-container {
            position: relative;
            height: 400px;
            margin-top: 20px;
        }

        /* AI Insight */
        .ai-insight {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: var(--white);
            border-left: 4px solid rgba(255, 255, 255, 0.3);
        }

        .ai-content {
            line-height: 1.7;
            margin: 20px 0;
            font-size: 16px;
        }

        .refresh-btn {
            background: rgba(255, 255, 255, 0.2);
            color: var(--white);
            border: 2px solid rgba(255, 255, 255, 0.3);
            padding: 12px 24px;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .refresh-btn:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        /* Video Container */
        .video-container {
            position: relative;
            width: 100%;
            height: 400px;
            border-radius: 15px;
            overflow: hidden;
            margin-top: 20px;
        }

        .video-container iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* Professional Contact */
        .contact-form {
            margin-top: 20px;
        }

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
        }

        .submit-btn:hover {
            background: #0052A3;
            transform: translateY(-2px);
        }

        .success-message {
            background: #D1E7DD;
            color: #0A3622;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            border-left: 4px solid var(--success-green);
        }

        /* Chat History */
        .chat-history {
            margin-top: 30px;
        }

        .chat-message {
            background: var(--light-gray);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 15px;
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-blue);
        }

        .chat-message:hover {
            background: var(--secondary-blue);
            transform: translateX(5px);
        }

        .message-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .message-sender {
            font-weight: 600;
            color: var(--primary-blue);
        }

        .message-time {
            font-size: 12px;
            color: var(--neutral-gray);
        }

        .message-content {
            line-height: 1.6;
            margin-bottom: 10px;
        }

        .delete-link {
            color: var(--danger-red);
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            padding: 5px 10px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .delete-link:hover {
            background: #FFE6E6;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard-container {
                grid-template-columns: 1fr;
                padding: 20px;
            }
            
            .nav-container {
                padding: 15px 20px;
                flex-direction: column;
                gap: 15px;
            }

            .nav-buttons {
                width: 100%;
                justify-content: center;
            }

            .card {
                padding: 20px;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Loading Animation */
        .loading {
            display: inline-block;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top-color: var(--white);
            animation: spin 1s ease-in-out infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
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
                <a href="mood.php" class="nav-btn mood">
                    <i class="fas fa-brain"></i>
                    Mood Tracker
                </a>
                <a href="logout.php" class="nav-btn logout">
                    <i class="fas fa-sign-out-alt"></i>
                    Logout
                </a>
            </div>
        </div>
    </div>

    <!-- Main Dashboard -->
    <div class="dashboard-container">
        <!-- Motivational Prompt -->
        <div class="card motivation-card">
            <div class="card-header">
                <div class="card-icon" style="background: rgba(255, 255, 255, 0.2); color: white;">
                    <i class="fas fa-lightbulb"></i>
                </div>
                <div class="card-title" style="color: white;">Daily Inspiration</div>
            </div>
            <div class="motivation-text" id="motivational_prompt">
                <?php echo htmlspecialchars($prompts[0]); ?>
            </div>
        </div>

        <!-- Summary Stats -->
        <div class="card half-width">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="card-title">Mental Health Summary</div>
            </div>
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-value"><?php echo $average_mood; ?></span>
                    <div class="stat-label">Average Mood Score</div>
                </div>
                <div class="stat-item">
                    <span class="stat-value" style="font-size: 16px; color: var(--success-green);">
                        <?php echo htmlspecialchars($most_common_mood); ?>
                    </span>
                    <div class="stat-label">Most Common Mood</div>
                </div>
            </div>
        </div>

        <!-- Mood Chart -->
        <div class="card full-width">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="card-title">Mood Analytics - Last 7 Days</div>
            </div>
            <div class="chart-container">
                <canvas id="moodChart"></canvas>
            </div>
        </div>

        <!-- AI Insight -->
        <div class="card ai-insight full-width">
            <div class="card-header">
                <div class="card-icon" style="background: rgba(255, 255, 255, 0.2); color: white;">
                    <i class="fas fa-robot"></i>
                </div>
                <div class="card-title" style="color: white;">AI Clinical Insights & Recommendations</div>
            </div>
            <div class="ai-content" id="ai_insight">
                <?php echo nl2br(htmlspecialchars($ai_insight)); ?>
            </div>
            <button class="refresh-btn" onclick="refreshExercise()">
                <i class="fas fa-sync-alt"></i>
                Generate New Insight
            </button>
        </div>

        <!-- YouTube Video -->
        <div class="card full-width">
            <div class="card-header">
                <div class="card-icon">
                    <i class="fas fa-play-circle"></i>
                </div>
                <div class="card-title">Therapeutic Content</div>
            </div>
            <div class="video-container">
                <iframe 
                    src="https://www.youtube.com/embed/1_G60OdEzXs" 
                    title="Mental Health Therapeutic Video" 
                    frameborder="0" 
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                    allowfullscreen>
                </iframe>
            </div>
        </div>

        <!-- Contact Professionals -->
<!-- Contact Professionals -->
<!-- Contact Professionals Full Width -->
<div class="card full-width" style="width: 100%; max-width: 100%; margin: 0; padding: 20px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); background: #fff; box-sizing: border-box;">
    <div style="display:flex; align-items:center; margin-bottom: 20px;">
        <span style="font-size: 24px; margin-right: 10px;">🛡️</span>
        <h3 style="margin:0;">Contact Professionals</h3>
    </div>

    <?php if(isset($success_msg)): ?>
        <div style="background:#d4edda; color:#155724; padding:10px 15px; border-radius:8px; margin-bottom:20px;">
            ✅ <?= htmlspecialchars($success_msg) ?>
        </div>
    <?php endif; ?>

    <form method="post" style="margin-bottom: 30px;">
        <div style="margin-bottom: 15px;">
            <label>Select Professional</label><br>
            <select name="professional_id" required style="width:100%; padding:8px; border-radius:6px; border:1px solid #ccc;">
                <option value="">Choose a professional...</option>
                <?php foreach($professionals as $pro): ?>
                    <option value="<?= $pro['id'] ?>"><?= htmlspecialchars($pro['name']." - ".$pro['specialization']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div style="margin-bottom: 15px;">
            <label>Your Message</label><br>
            <textarea name="message" placeholder="Type your message..." required rows="4"
                      style="width:100%; padding:8px; border-radius:6px; border:1px solid #ccc;"></textarea>
        </div>

        <button type="submit" name="send_msg" style="background:#007bff; color:#fff; padding:10px 20px; border:none; border-radius:8px; cursor:pointer;">
            Send Message
        </button>
    </form>

    <h4 style="border-bottom:1px solid #ccc; padding-bottom:5px; margin-bottom:15px;">Chat History</h4>

    <?php if(count($messages)==0): ?>
        <p style="color:#666; text-align:center; padding:30px 0;">No messages yet. Start a conversation above!</p>
    <?php endif; ?>

    <?php foreach($messages as $m): ?>
        <div style="border-bottom:1px solid #eee; padding:10px 0;">
            <b><?= $m['sender_type']=='user' ? 'You to '.$m['professional_name'] : $m['professional_name'] ?></b>
            <span style="color:#999; font-size:12px; margin-left:10px;"><?= date('M j, Y g:i A', strtotime($m['created_at'])) ?></span>
            <p style="margin:5px 0 0;"><?= htmlspecialchars($m['message']) ?></p>
            <?php if($m['sender_type']=='user'): ?>
                <a href="?delete_id=<?= $m['id'] ?>" style="color:red; font-size:12px;" onclick="return confirm('Are you sure you want to delete this message?')">Delete</a>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>



    <script>
        // Chart.js
        const ctx = document.getElementById('moodChart').getContext('2d');
        const chartData = {
            labels: <?php echo json_encode(array_map(function($date) { return date('M j', strtotime($date)); }, $dates)); ?>,
            datasets: [
                {
                    label: 'Happy',
                    data: <?php echo json_encode($chart_dataset['Happy']); ?>,
                    backgroundColor: 'rgba(0, 200, 81, 0.8)',
                    borderColor: 'rgba(0, 200, 81, 1)',
                    borderWidth: 2
                },
                {
                    label: 'Neutral',
                    data: <?php echo json_encode($chart_dataset['Neutral']); ?>,
                    backgroundColor: 'rgba(108, 117, 125, 0.8)',
                    borderColor: 'rgba(108, 117, 125, 1)',
                    borderWidth: 2
                },
                {
                    label: 'Sad',
                    data: <?php echo json_encode($chart_dataset['Sad']); ?>,
                    backgroundColor: 'rgba(0, 123, 255, 0.8)',
                    borderColor: 'rgba(0, 123, 255, 1)',
                    borderWidth: 2
                },
                {
                    label: 'Anxious',
                    data: <?php echo json_encode($chart_dataset['Anxious']); ?>,
                    backgroundColor: 'rgba(255, 136, 0, 0.8)',
                    borderColor: 'rgba(255, 136, 0, 1)',
                    borderWidth: 2
                },
                {
                    label: 'Stressed',
                    data: <?php echo json_encode($chart_dataset['Stressed']); ?>,
                    backgroundColor: 'rgba(255, 68, 68, 0.8)',
                    borderColor: 'rgba(255, 68, 68, 1)',
                    borderWidth: 2
                }
            ]
        };

        const moodChart = new Chart(ctx, {
            type: 'bar',
            data: chartData,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                family: 'Inter',
                                size: 12,
                                weight: '600'
                            },
                            padding: 20
                        }
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false
                        }
                    },
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: 'rgba(0, 102, 204, 0.1)'
                        }
                    }
                }
            }
        });

        // AI Refresh function
        function refreshExercise() {
            const button = document.querySelector('.refresh-btn');
            const originalText = button.innerHTML;
            const insightEl = document.getElementById('ai_insight');
            
            button.innerHTML = '<div class="loading"></div> Generating Insight...';
            button.disabled = true;
            
            fetch('dashboard_refresh_ai.php')
                .then(response => response.text())
                .then(data => {
                    insightEl.innerHTML = data;
                    button.innerHTML = '<i class="fas fa-check"></i> Insight Generated!';
                    button.style.background = 'rgba(0, 200, 81, 0.3)';
                    
                    setTimeout(() => {
                        button.innerHTML = originalText;
                        button.style.background = 'rgba(255, 255, 255, 0.2)';
                        button.disabled = false;
                    }, 2000);
                })
                .catch(error => {
                    console.error('Error:', error);
                    insightEl.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Unable to generate insight at the moment. Please try again later.';
                    button.innerHTML = '<i class="fas fa-exclamation-circle"></i> Try Again';
                    button.style.background = 'rgba(255, 68, 68, 0.3)';
                    button.disabled = false;
                    
                    setTimeout(() => {
                        button.innerHTML = originalText;
                        button.style.background = 'rgba(255, 255, 255, 0.2)';
                    }, 3000);
                });
        }

        // Motivational prompts rotation
        const prompts = <?php echo json_encode($prompts); ?>;
        let promptIndex = 0;
        const promptEl = document.getElementById('motivational_prompt');
        
        function rotatePrompt() {
            promptIndex = (promptIndex + 1) % prompts.length;
            promptEl.style.opacity = '0';
            setTimeout(() => {
                promptEl.textContent = prompts[promptIndex];
                promptEl.style.opacity = '1';
            }, 300);
        }
        
        // Rotate prompts every 30 seconds
        setInterval(rotatePrompt, 30000);

        // Form submission enhancement
        const form = document.querySelector('.contact-form');
        const submitBtn = document.querySelector('.submit-btn');
        
        if (form) {
            form.addEventListener('submit', function(e) {
                const originalText = submitBtn.innerHTML;
                submitBtn.innerHTML = '<div class="loading"></div> Sending Message...';
                submitBtn.disabled = true;
                
                setTimeout(() => {
                    submitBtn.innerHTML = originalText;
                    submitBtn.disabled = false;
                }, 3000);
            });
        }

        // Initialize dashboard animations
        document.addEventListener('DOMContentLoaded', function() {
            const cards = document.querySelectorAll('.card');
            cards.forEach((card, index) => {
                card.style.opacity = '0';
                card.style.transform = 'translateY(20px)';
                setTimeout(() => {
                    card.style.transition = 'all 0.6s ease';
                    card.style.opacity = '1';
                    card.style.transform = 'translateY(0)';
                }, index * 100);
            });
        });
    </script>
</body>
</html>