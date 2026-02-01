<?php
require "db.php";

$username = $_POST['username'] ?? '';
$comment  = $_POST['comment'] ?? '';

$stmt = $pdo->prepare("INSERT INTO comments (username, comment) VALUES (?, ?)");
$stmt->execute([$username, $comment]);

header("Location: comments.php");
exit;

