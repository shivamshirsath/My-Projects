<?php
session_start();
include 'db.php';

if (!isset($_SESSION['user_id'])) exit("Unauthorized");
$user_id = $_SESSION['user_id'];

// ✅ Fetch last 20 chat messages only
$stmt = $pdo->prepare("SELECT sender, message FROM messages WHERE user_id = ? ORDER BY created_at DESC LIMIT 20");
$stmt->execute([$user_id]);
$chat_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ✅ Build AI prompt only with chat
$prompt = "You are a digital mental health assistant.\n";
$prompt .= "Here is the user's recent conversation history:\n";
$prompt .= json_encode($chat_history, JSON_PRETTY_PRINT);
$prompt .= "\nBased on this, provide a short supportive reflection and suggest one simple stress-relief exercise.";

// ✅ OpenRouter API call
$apiKey = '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'; // replace with your real key
$apiUrl = "https://openrouter.ai/api/v1/chat/completions";
$data = [
    "model" => "gpt-3.5-turbo",
    "max_tokens" => 500,
    "messages" => [
        ["role" => "system", "content" => "You are a supportive AI that helps with mental wellbeing."],
        ["role" => "user", "content" => $prompt]
    ]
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
$response = curl_exec($ch);
curl_close($ch);

// ✅ Parse AI response safely
$ai_reply = "⚠️ AI did not return a valid response.";
if ($response) {
    $res = json_decode($response, true);

    if (isset($res['choices'][0]['message']['content'])) {
        $ai_reply = $res['choices'][0]['message']['content'];
    } elseif (isset($res['choices'][0]['text'])) {
        $ai_reply = $res['choices'][0]['text'];
    } elseif (isset($res['choices'][0]['messages'][0]['content'])) {
        $ai_reply = $res['choices'][0]['messages'][0]['content'];
    } else {
        $ai_reply = "⚠️ AI did not return valid content. Raw response: " . json_encode($res);
    }
}

// ✅ Output AI reply (safe formatting)
echo nl2br(htmlspecialchars($ai_reply));
?>
