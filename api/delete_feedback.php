<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'message' => 'Method not allowed'], 405);
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);

if ($id === false || $id === null) {
    json_response(['ok' => false, 'message' => 'ID tidak valid'], 400);
}

try {
    $pdo = db();
    $stmt = $pdo->prepare('DELETE FROM feedbacks WHERE id = :id');
    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() === 0) {
        json_response(['ok' => false, 'message' => 'Data tidak ditemukan'], 404);
    }

    json_response(['ok' => true, 'message' => 'Data dihapus', 'data' => ['id' => $id]]);
} catch (Throwable $e) {
    json_response(['ok' => false, 'message' => 'Gagal menghapus data'], 500);
}

