<?php
// /backend/chat.php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

$input = file_get_contents("php://input");
$data = json_decode($input, true);

if (!$data || !isset($data['message'])) {
    echo json_encode(["error" => "Invalid request"]);
    exit;
}

$message = $data['message'];
$history = $data['history'] ?? [];

$messages = [];

$messages[] = [
    "role" => "system",
    "content" => "You are Sofia AI, a smart, friendly study assistant for secondary school students in Kenya. Explain clearly, step-by-step, with examples."
];

$recentHistory = array_slice($history, -10);
foreach ($recentHistory as $msg) {
    if (isset($msg['role']) && isset($msg['content'])) {
        $messages[] = ["role" => $msg['role'], "content" => $msg['content']];
    }
}

// IMPORTANT: Replace with your actual API key
$apiKey = "YOUR_OPENAI_API_KEY_HERE"; // <-- PUT YOUR REAL API KEY HERE

$ch = curl_init("https://api.openai.com/v1/chat/completions");
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer " . $apiKey
]);

curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
    "model" => "gpt-3.5-turbo",
    "messages" => $messages,
    "temperature" => 0.7,
    "max_tokens" => 1000
]));

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

if (curl_errno($ch)) {
    error_log("CURL Error: " . curl_error($ch));
    echo json_encode(["error" => "Network error connecting to AI"]);
    curl_close($ch);
    exit;
}

curl_close($ch);

if ($httpCode !== 200) {
    error_log("OpenAI API error: HTTP $httpCode");
    echo json_encode(["error" => "AI service error (HTTP $httpCode)"]);
    exit;
}

$result = json_decode($response, true);
$reply = $result['choices'][0]['message']['content'] ?? "I'm sorry, I couldn't generate a response.";

echo json_encode(["reply" => $reply]);
?>