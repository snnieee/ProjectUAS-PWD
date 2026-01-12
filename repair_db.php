<?php
try {
    // Connect without DB selected to drop/create DB
    $pdo = new PDO('mysql:host=127.0.0.1', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    
    echo "Menghapus database lama (v2) jika ada...\n";
    $pdo->exec("DROP DATABASE IF EXISTS micro_feedback_v2");
    
    echo "Membuat database baru (v2)...\n";
    $pdo->exec("CREATE DATABASE micro_feedback_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE micro_feedback_v2");
    
    $sql = file_get_contents(__DIR__ . '/feedback.sql');
    
    // Clean comments
    $sql = preg_replace('/^--.*$/m', '', $sql);
    $sql = preg_replace('/^\/\*.*\*\/$/m', '', $sql);
    
    // Split statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    foreach ($statements as $stmt) {
        // Skip CREATE DATABASE/USE commands since we just did them explicitly
        if (stripos($stmt, 'CREATE DATABASE') !== false || stripos($stmt, 'USE') === 0) {
            continue;
        }

        if (!empty($stmt)) {
            echo "Executing SQL...\n";
            $pdo->exec($stmt);
        }
    }
    
    echo "Database berhasil diperbaiki dan di-reset (v2).\n";
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
