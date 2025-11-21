<?php
session_start();
include 'db.php';

// ✅ Session check
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// ✅ Clear chat handler
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['clear_chat'])) {
    $stmt = $pdo->prepare("DELETE FROM messages WHERE user_id = ?");
    $stmt->execute([$user_id]);
    header("Location: chat.php");
    exit();
}

// ✅ If form is submitted (new message)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message'])) {
    $prompt = trim($_POST['message']);

    if ($prompt !== "") {
        // Store user message
        $stmt = $pdo->prepare("INSERT INTO messages (user_id, message, sender) VALUES (?, ?, 'user')");
        $stmt->execute([$user_id, $prompt]);
        
        // Fetch past messages for context
        $stmt = $pdo->prepare("SELECT sender, message FROM messages WHERE user_id = ? ORDER BY created_at ASC");
        $stmt->execute([$user_id]);
        $past_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Build conversation array (system + last 5 messages)
        $conversation = [
            ["role" => "system", "content" => "You are a supportive digital wellbeing companion. Be empathetic, motivational, and safe. Keep responses concise and helpful."]
        ];

        $recent = array_slice($past_messages, -5); // last 5 messages
        foreach ($recent as $msg) {
            $role = $msg['sender'] === 'user' ? 'user' : 'assistant';
            $conversation[] = ["role" => $role, "content" => $msg['message']];
        }

        // Add new user message
        $conversation[] = ["role" => "user", "content" => $prompt];

        // ✅ Prepare AI request
        $apiKey = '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';
        $apiUrl = "https://openrouter.ai/api/v1/chat/completions";

        $data = [
            "model" => "gpt-3.5-turbo",
            "messages" => $conversation,
            "max_tokens" => 200,
            "temperature" => 0.7
        ];

        $headers = [
            "Authorization: Bearer $apiKey",
            "Content-Type: application/json",
            "HTTP-Referer: http://localhost",
            "X-Title: Mental Health Companion"
        ];

        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        // Process AI reply with fallback
        if ($response && $httpCode == 200) {
            $result = json_decode($response, true);
            if (isset($result['choices'][0]['message']['content']) && trim($result['choices'][0]['message']['content']) !== "") {
                $ai_reply = trim($result['choices'][0]['message']['content']);
            } else {
                $ai_reply = "I'm here for you! How can I support you today?";
            }

            // Save AI reply
            $stmt = $pdo->prepare("INSERT INTO messages (user_id, message, sender) VALUES (?, ?, 'ai')");
            $stmt->execute([$user_id, $ai_reply]);
        } else {
            if ($error) {
                error_log("CURL Error: " . $error);
            }
            $ai_reply = "I'm having trouble connecting right now. Please try again in a moment. I'm still here for you! 💙";
            
            // Save fallback reply
            $stmt = $pdo->prepare("INSERT INTO messages (user_id, message, sender) VALUES (?, ?, 'ai')");
            $stmt->execute([$user_id, $ai_reply]);
        }
    }
    // Redirect to clear the POST data and input field
    header("Location: chat.php");
    exit();
}

// Fetch past messages
$stmt = $pdo->prepare("SELECT * FROM messages WHERE user_id = ? ORDER BY created_at ASC");
$stmt->execute([$user_id]);
$chat_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MindCare Pro - Chat Companion</title>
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
        .nav-btn.mood { 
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
        .chat-container {
            max-width: 900px;
            margin: 40px auto;
            background: var(--white);
            border-radius: 20px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .chat-header {
            background: linear-gradient(135deg, var(--primary-blue), #0052A3);
            color: var(--white);
            padding: 30px;
            text-align: center;
        }

        .chat-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .chat-subtitle {
            font-size: 16px;
            opacity: 0.9;
            color: rgba(255, 255, 255, 0.9);
        }

        /* Chat Area */
        .chat-area {
            padding: 30px;
            min-height: 500px;
            display: flex;
            flex-direction: column;
        }

        .chat-messages {
            flex: 1;
            border: 2px solid #E9ECEF;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 25px;
            overflow-y: auto;
            max-height: 500px;
            background: var(--light-gray);
        }

        .message {
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 15px;
            position: relative;
            max-width: 80%;
        }

        .message.user {
            background: var(--primary-blue);
            color: var(--white);
            margin-left: auto;
            margin-right: 0;
            border-bottom-right-radius: 5px;
            align-self: flex-end;
        }

        .message.ai {
            background: var(--success-green);
            color: var(--white);
            margin-left: 0;
            margin-right: auto;
            border-bottom-left-radius: 5px;
            align-self: flex-start;
        }

        .message-content {
            line-height: 1.6;
            font-size: 15px;
            word-wrap: break-word;
        }

        .message-time {
            font-size: 12px;
            opacity: 0.8;
            margin-top: 5px;
            text-align: right;
        }

        /* Message Input */
        .message-input {
            display: flex;
            gap: 15px;
            align-items: flex-end;
        }

        .input-field {
            flex: 1;
            padding: 15px;
            border: 2px solid #E9ECEF;
            border-radius: 25px;
            font-size: 16px;
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .input-field:focus {
            outline: none;
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 3px rgba(0, 102, 204, 0.1);
        }

        .send-btn {
            padding: 15px 25px;
            background: var(--primary-blue);
            color: var(--white);
            border: none;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .send-btn:hover {
            background: #0052A3;
            transform: translateY(-2px);
            box-shadow: var(--shadow-hover);
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #E9ECEF;
        }

        .action-btn {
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
            cursor: pointer;
        }

        .export-btn {
            background: var(--success-green);
            color: var(--white);
            border: 2px solid var(--success-green);
        }

        .clear-btn {
            background: var(--white);
            color: var(--danger-red);
            border: 2px solid var(--danger-red);
        }

        .action-btn:hover {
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

            .chat-container {
                margin: 20px;
                border-radius: 15px;
            }

            .chat-header {
                padding: 20px;
            }

            .chat-title {
                font-size: 24px;
            }

            .chat-area {
                padding: 20px;
            }

            .message {
                max-width: 95%;
            }

            .message.user {
                margin-left: auto;
                margin-right: 5%;
            }

            .message.ai {
                margin-left: 5%;
                margin-right: auto;
            }

            .message-input {
                flex-direction: column;
            }

            .input-field {
                margin-bottom: 15px;
            }

            .action-buttons {
                flex-direction: column;
                align-items: center;
            }

            .action-btn {
                width: 100%;
                max-width: 250px;
                justify-content: center;
            }
        }

        /* Scrollbar Styling */
        .chat-messages::-webkit-scrollbar {
            width: 6px;
        }

        .chat-messages::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .chat-messages::-webkit-scrollbar-thumb {
            background: var(--primary-blue);
            border-radius: 10px;
        }

        .chat-messages::-webkit-scrollbar-thumb:hover {
            background: #0052A3;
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
                <a href="mood.php" class="nav-btn mood">
                    <i class="fas fa-brain"></i>
                    Mood Tracker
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

    <!-- Main Chat Container -->
    <div class="chat-container">
        <div class="chat-header">
            <h1 class="chat-title">
                <i class="fas fa-comments"></i>
                Mental Health Companion
            </h1>
            <p class="chat-subtitle">Your supportive digital wellbeing partner</p>
        </div>

        <div class="chat-area">
            <!-- Chat Messages -->
            <div class="chat-messages" id="chatMessages">
                <?php if (empty($chat_history)): ?>
                    <div class="empty-state">
                        <i class="fas fa-comments"></i>
                        <h3>Welcome to your companion!</h3>
                        <p>Start a conversation by typing a message below. I'm here to listen and support you 24/7.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($chat_history as $msg): ?>
                        <div class="message <?= $msg['sender'] === 'user' ? 'user' : 'ai' ?>">
                            <div class="message-content">
                                <?= htmlspecialchars($msg['message']) ?>
                            </div>
                            <div class="message-time">
                                <i class="fas fa-clock"></i>
                                <?= date('M j, Y g:i A', strtotime($msg['created_at'])) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Message Input Form -->
            <form method="post" class="message-input" id="chatForm">
                <input 
                    type="text" 
                    name="message" 
                    placeholder="Type your message here..." 
                    class="input-field"
                    value=""
                    required
                >
                <button type="submit" class="send-btn" id="sendBtn">
                    <i class="fas fa-paper-plane"></i>
                    Send
                </button>
            </form>

            <!-- Action Buttons -->
            <?php if (!empty($chat_history)): ?>
            <div class="action-buttons">
                <button onclick="exportPDF()" class="action-btn export-btn">
                    <i class="fas fa-file-pdf"></i>
                    Export Chat as PDF
                </button>
                <form method="post" style="display: inline;" onsubmit="return confirm('Are you sure you want to clear all chat history? This action cannot be undone.');">
                    <button type="submit" name="clear_chat" class="action-btn clear-btn">
                        <i class="fas fa-trash-alt"></i>
                        Clear Chat History
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- jsPDF for Export -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script>
        // Auto-scroll to latest message
        function scrollToBottom() {
            const chatMessages = document.getElementById("chatMessages");
            if (chatMessages) {
                chatMessages.scrollTop = chatMessages.scrollHeight;
            }
        }

        // Call on page load
        document.addEventListener('DOMContentLoaded', function() {
            scrollToBottom();
            
            // Focus on input field
            const inputField = document.querySelector('.input-field');
            if (inputField) {
                inputField.focus();
            }

            // Page entrance animation only
            const container = document.querySelector('.chat-container');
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

        // Export PDF function
        function exportPDF() {
            const { jsPDF } = window.jspdf;
            if (!jsPDF) {
                alert('PDF library not loaded. Please try again.');
                return;
            }
            
            const doc = new jsPDF();
            
            // Add title
            doc.setFontSize(20);
            doc.setTextColor(0, 102, 204);
            doc.text('Mental Health Companion - Chat History', 20, 20);
            
            // Add date
            doc.setFontSize(12);
            doc.setTextColor(108, 117, 125);
            doc.text('Exported on: <?= date('F j, Y g:i A') ?>', 20, 30);
            
            // Get chat content
            const messages = document.querySelectorAll('.message');
            let y = 50;
            const lineHeight = 8;
            const pageHeight = doc.internal.pageSize.height - 20;
            const maxWidth = 170;

            if (messages.length === 0) {
                doc.setFontSize(14);
                doc.setTextColor(108, 117, 125);
                doc.text('No messages to export.', 20, 50);
            } else {
                messages.forEach((message) => {
                    const isUser = message.classList.contains('user');
                    const content = message.querySelector('.message-content').textContent;
                    const time = message.querySelector('.message-time').textContent.replace('clock', '').trim();
                    
                    // Add spacer between messages
                    if (y + lineHeight * 3 > pageHeight) {
                        doc.addPage();
                        y = 20;
                    }
                    
                    // Sender label
                    doc.setFontSize(10);
                    doc.setFont(undefined, 'bold');
                    doc.setTextColor(isUser ? 0 : 0, isUser ? 102 : 200, isUser ? 204 : 81);
                    doc.text(`${isUser ? 'You' : 'Companion'}:`, 20, y);
                    y += lineHeight;
                    
                    // Message content
                    doc.setFontSize(11);
                    doc.setFont(undefined, 'normal');
                    const lines = doc.splitTextToSize(content, maxWidth);
                    
                    lines.forEach(line => {
                        if (y + lineHeight > pageHeight) {
                            doc.addPage();
                            y = 20;
                        }
                        doc.text(line, 25, y);
                        y += lineHeight;
                    });
                    
                    // Time
                    doc.setFontSize(9);
                    doc.setTextColor(108, 117, 125);
                    doc.text(time, 25, y);
                    y += lineHeight * 2;
                });
            }

            // Save the PDF
            const filename = `mental-health-chat-${new Date().toISOString().slice(0, 10)}.pdf`;
            doc.save(filename);
        }

        // Keyboard shortcuts - Enter to send
        document.addEventListener('keydown', function(e) {
            const inputField = document.querySelector('.input-field');
            const form = document.getElementById('chatForm');
            
            if (e.key === 'Enter' && !e.shiftKey && inputField && form) {
                e.preventDefault();
                form.submit();
            }
        });

        // Simple auto-resize for input field
        document.addEventListener('DOMContentLoaded', function() {
            const inputField = document.querySelector('.input-field');
            if (inputField) {
                inputField.addEventListener('input', function() {
                    this.style.height = 'auto';
                    this.style.height = (this.scrollHeight) + 'px';
                });
            }
        });

        // Simple scroll to bottom when new content is added
        const chatMessages = document.getElementById("chatMessages");
        if (chatMessages) {
            const observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
                        scrollToBottom();
                    }
                });
            });
            observer.observe(chatMessages, { childList: true, subtree: true });
        }
    </script>
</body>
</html>