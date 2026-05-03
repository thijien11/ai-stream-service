<?php
// /backend/get_user_chats.php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");

$conn = new mysqli("localhost", "root", "", "sofia_ai");

if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

if (!$user_id) {
    echo json_encode(["success" => false, "error" => "User ID required"]);
    exit;
}

// Get all chats for this user
$chats_result = $conn->query("SELECT id, title, created_at FROM chats WHERE user_id = $user_id ORDER BY created_at DESC");

$chats = [];

while ($chat = $chats_result->fetch_assoc()) {
    // Get messages for each chat
    $chat_id = $chat['id'];
    $messages_result = $conn->query("SELECT role, content FROM messages WHERE chat_id = '$chat_id' ORDER BY id ASC");
    
    $messages = [];
    while ($msg = $messages_result->fetch_assoc()) {
        $messages[] = [
            'role' => $msg['role'],
            'content' => $msg['content']
        ];
    }
    
    $chats[] = [
        'id' => $chat['id'],
        'title' => $chat['title'],
        'messages' => $messages,
        'timestamp' => strtotime($chat['created_at'])
    ];
}

echo json_encode(["success" => true, "chats" => $chats]);

$conn->close();
?>