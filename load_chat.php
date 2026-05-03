<?php
$conn = new mysqli("localhost", "root", "", "sofia_ai");

$chat_id = $_GET["chat_id"];

$result = $conn->query("SELECT role, content FROM messages WHERE chat_id='$chat_id' ORDER BY id ASC");

$messages = [];

while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

echo json_encode($messages);