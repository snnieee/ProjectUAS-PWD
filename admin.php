<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

$pdo = db();
$emojiOptions = ['😊', '😐', '😢', '😡'];

$dateRaw = (string)($_GET['date'] ?? '');
$date = null;
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateRaw) === 1) {
    $date = $dateRaw;
}

$rating = filter_input(INPUT_GET, 'rating', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 5],
]);
$rating = $rating === false ? null : $rating;

$where = [];
$params = [];
if ($date !== null) {
    $where[] = 'DATE(created_at) = :date';
    $params[':date'] = $date;
}
if ($rating !== null) {
    $where[] = 'rating = :rating';
    $params[':rating'] = $rating;
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$stmtAvg = $pdo->prepare("SELECT AVG(rating) AS avg_rating, COUNT(*) AS total FROM feedbacks {$whereSql}");
$stmtAvg->execute($params);
$agg = $stmtAvg->fetch() ?: ['avg_rating' => null, 'total' => 0];

$stmtEmoji = $pdo->prepare("SELECT emoji, COUNT(*) AS total FROM feedbacks {$whereSql} GROUP BY emoji");
$stmtEmoji->execute($params);
$rowsEmoji = $stmtEmoji->fetchAll();
$countsByEmoji = [];
foreach ($rowsEmoji as $row) {
    $countsByEmoji[(string)$row['emoji']] = (int)$row['total'];
}
foreach ($emojiOptions as $emo) {
    if (!array_key_exists($emo, $countsByEmoji)) {
        $countsByEmoji[$emo] = 0;
    }
}

$stmtList = $pdo->prepare("SELECT id, rating, emoji, comment, created_at FROM feedbacks {$whereSql} ORDER BY created_at DESC, id DESC LIMIT 200");
$stmtList->execute($params);
$feedbacks = $stmtList->fetchAll();

$avgRating = $agg['avg_rating'] !== null ? round((float)$agg['avg_rating'], 2) : 0.0;
$totalCount = (int)($agg['total'] ?? 0);

$aggPayload = [
    'avgRating' => $avgRating,
    'totalCount' => $totalCount,
    'emojiLabels' => array_values($emojiOptions),
    'emojiCounts' => array_values(array_map(fn($emo) => (int)$countsByEmoji[$emo], $emojiOptions)),
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin • Micro-Feedback</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body data-page="admin">
    <header class="container header">
        <div class="brand">
            <h1>Admin</h1>
        </div>
        <nav class="nav">
            <a href="index.php">Publik</a>
            <a href="admin.php" aria-current="page">Admin</a>
        </nav>
    </header>

    <main class="container adminGrid">
        <section class="card">
            <h2>Filter</h2>
            <form class="formInline" method="get" action="admin.php">
                <div class="field">
                    <label for="date">Tanggal</label>
                    <input id="date" name="date" type="date" value="<?= e((string)($date ?? '')) ?>">
                </div>
                <div class="field">
                    <label for="rating">Rating</label>
                    <select id="rating" name="rating">
                        <option value="">Semua</option>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?= $i ?>" <?= ($rating === $i) ? 'selected' : '' ?>><?= $i ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="actions">
                    <button class="btn" type="submit">Terapkan</button>
                    <a class="btn btnGhost" href="admin.php">Reset</a>
                </div>
            </form>
        </section>

        <section class="card">
            <h2>Ringkasan</h2>
            <div class="stats">
                <div class="stat">
                    <div class="statLabel">Rata-rata rating</div>
                    <div class="statValue"><?= e(number_format($avgRating, 2)) ?></div>
                </div>
                <div class="stat">
                    <div class="statLabel">Total feedback</div>
                    <div class="statValue"><?= e((string)$totalCount) ?></div>
                </div>
            </div>
            <div class="charts">
                <div class="chartCard fullWidth">
                    <h3 id="trendTitle">Tren Feedback</h3>
                    <div class="chartContainer">
                        <canvas id="trendChart"></canvas>
                    </div>
                </div>
                <div class="chartCard">
                    <h3>Jumlah per Emoji</h3>
                    <div class="chartContainer" style="height: 200px;">
                        <canvas id="emojiChart"></canvas>
                    </div>
                </div>
                <div class="chartCard">
                    <h3>Distribusi Emoji</h3>
                    <div class="chartContainer" style="height: 200px;">
                        <canvas id="emojiDoughnut"></canvas>
                    </div>
                </div>
            </div>
        </section>

        <section class="card tableCard">
            <div class="tableHeader">
                <h2>Daftar Feedback</h2>
                <p class="muted">Edit komentar & hapus data</p>
            </div>
            <div class="tableWrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Waktu</th>
                            <th>Emoji</th>
                            <th>Rating</th>
                            <th>Komentar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="adminTableBody">
                        <?php if (!$feedbacks): ?>
                            <tr><td colspan="6" class="emptyCell">Tidak ada data untuk filter ini.</td></tr>
                        <?php else: ?>
                            <?php foreach ($feedbacks as $fb): ?>
                                <tr data-id="<?= (int)$fb['id'] ?>">
                                    <td><?= (int)$fb['id'] ?></td>
                                    <td><time datetime="<?= e((string)$fb['created_at']) ?>"><?= e((string)$fb['created_at']) ?></time></td>
                                    <td class="mono"><?= e((string)$fb['emoji']) ?></td>
                                    <td><?= (int)$fb['rating'] ?></td>
                                    <td class="commentCell"><?= e((string)$fb['comment']) ?></td>
                                    <td class="actionsCell">
                                        <button class="btnSmall" type="button" data-action="edit">Edit</button>
                                        <button class="btnSmall btnDanger" type="button" data-action="delete">Hapus</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="adminMsgWrap">
                <span id="adminMsg" class="msg" role="status" aria-live="polite"></span>
            </div>
        </section>
    </main>

    <footer class="container footer">
    </footer>

    <script>
        window.__AGG__ = <?= json_encode($aggPayload, JSON_UNESCAPED_UNICODE) ?>;
    </script>
    <script src="assets/app.js"></script>
</body>
</html>

