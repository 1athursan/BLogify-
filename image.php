<?php
// Serves an uploaded image that is stored in the database.
require_once __DIR__ . '/connect.php';

$name = $_GET['name'] ?? "";

$stmt = $conn->prepare("SELECT mime, data FROM images WHERE name = ?");
$stmt->bind_param("s", $name);
$stmt->execute();
$image = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$image) {
    http_response_code(404);
    exit();
}

// Names are random and never reused, so browsers may keep the image
header("Content-Type: " . $image['mime']);
header("Content-Length: " . strlen($image['data']));
header("X-Content-Type-Options: nosniff");
header("Cache-Control: public, max-age=31536000, immutable");
echo $image['data'];
