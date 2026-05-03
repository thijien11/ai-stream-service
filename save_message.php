<?php
$conn = new mysqli("localhost", "root", "", "sofia_ai");

$data = json_decode(file_get_contents("php://input"), true);

$chat_id = $data["chat_id"];
$role = $data["role"];
$content = $data["content"];

$stmt = $conn->prepare("INSERT INTO messages (chat_id, role, content) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $chat_id, $role, $content);
$stmt->execute();

echo json_encode(["status" => "saved"]);