<?php
// /backend/save_chat_session.php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

$conn = new mysqli("localhost", "root", "", "sofia_ai");

if ($conn->connect_error) {
    echo json_encode(["success" => false, "error" => "Database connection failed"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$chat_id = $data['chat_id'];
$user_id = $data['user_id'];
$title = $data['title'];

// Check if chat exists
$check = $conn->query("SELECT id FROM chats WHERE id = '$chat_id'");

if ($check->num_rows == 0) {
    // Create new chat session
    $stmt = $conn->prepare("INSERT INTO chats (id, user_id, title) VALUES (?, ?, ?)");
    $stmt->bind_param("sis", $chat_id, $user_id, $title);
    $stmt->execute();
} else {
    // Update chat title
    $stmt = $conn->prepare("UPDATE chats SET title = ? WHERE id = ?");
    $stmt->bind_param("ss", $title, $chat_id);
    $stmt->execute();
}

echo json_encode(["success" => true]);

$conn->close();
?>