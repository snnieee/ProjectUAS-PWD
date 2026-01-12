<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 5],
]);
$emoji = (string)filter_input(INPUT_POST, 'emoji', FILTER_UNSAFE_RAW);
$commentRaw = (string)filter_input(INPUT_POST, 'comment', FILTER_UNSAFE_RAW);

$emoji = trim($emoji);
$comment = trim($commentRaw);
$emojiAllowed = ['😊', '😐', '😢', '😡'];

if ($rating === false || $rating === null) {
    json_response(['ok' => false, 'message' => 'Rating wajib 1-5'], 400);
}
if ($emoji === '' || !in_array($emoji, $emojiAllowed, true)) {
    json_response(['ok' => false, 'message' => 'Emoji tidak valid'], 400);
}
if ($comment === '') {
    json_response(['ok' => false, 'message' => 'Komentar wajib diisi'], 400);
}
if (mb_strlen($comment) > 200) {
    json_response(['ok' => false, 'message' => 'Komentar maksimal 200 karakter'], 400);
}

try {
    $pdo = db();
    $stmt = $pdo->prepare('INSERT INTO feedbacks (rating, emoji, comment, created_at) VALUES (:rating, :emoji, :comment, NOW())');
    $stmt->execute([
        ':rating' => $rating,
        ':emoji' => $emoji,
        ':comment' => $comment,
    ]);

    $id = (int)$pdo->lastInsertId();
    $stmt2 = $pdo->prepare('SELECT id, rating, emoji, comment, created_at FROM feedbacks WHERE id = :id');
    $stmt2->execute([':id' => $id]);
    $row = $stmt2->fetch();

    json_response([
        'ok' => true,
        'message' => 'Feedback tersimpan',
        'data' => $row,
    ]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'message' => 'Gagal menyimpan data'], 500);
}

