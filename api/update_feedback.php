<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$commentRaw = (string)filter_input(INPUT_POST, 'comment', FILTER_UNSAFE_RAW);
$comment = trim($commentRaw);

if ($id === false || $id === null) {
    json_response(['ok' => false, 'message' => 'ID tidak valid'], 400);
}
if ($comment === '') {
    json_response(['ok' => false, 'message' => 'Komentar tidak boleh kosong'], 400);
}
if (mb_strlen($comment) > 200) {
    json_response(['ok' => false, 'message' => 'Komentar maksimal 200 karakter'], 400);
}

try {
    $pdo = db();
    $stmt = $pdo->prepare('UPDATE feedbacks SET comment = :comment WHERE id = :id');
    $stmt->execute([
        ':comment' => $comment,
        ':id' => $id,
    ]);

    if ($stmt->rowCount() === 0) {
        json_response(['ok' => false, 'message' => 'Data tidak ditemukan'], 404);
    }

    json_response(['ok' => true, 'message' => 'Komentar diperbarui', 'data' => ['id' => $id, 'comment' => $comment]]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'message' => 'Gagal memperbarui data'], 500);
}

