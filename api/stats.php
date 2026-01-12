<?php
declare(strict_types=1);
require_once __DIR__ . '/../db.php';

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

try {
    // 1. Avg & Total
    $stmtAvg = $pdo->prepare("SELECT AVG(rating) AS avg_rating, COUNT(*) AS total FROM feedbacks {$whereSql}");
    $stmtAvg->execute($params);
    $agg = $stmtAvg->fetch() ?: ['avg_rating' => null, 'total' => 0];

    // 2. Emoji Counts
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

    // 3. Trend Data
    // If specific date selected: Group by Hour (0-23)
    // If no date selected: Group by Date (Last 7 days)
    
    $trendLabels = [];
    $trendData = [];
    $trendTitle = '';

    if ($date !== null) {
        // Hourly trend for specific date
        $trendTitle = "Tren per Jam ($date)";
        // Ensure we cover 00-23
        $stmtTrend = $pdo->prepare("
            SELECT HOUR(created_at) as h, COUNT(*) as c 
            FROM feedbacks 
            {$whereSql} 
            GROUP BY HOUR(created_at) 
            ORDER BY h ASC
        ");
        $stmtTrend->execute($params);
        $rows = $stmtTrend->fetchAll(PDO::FETCH_KEY_PAIR); // [hour => count]
        
        for ($i=0; $i<24; $i++) {
            $trendLabels[] = sprintf("%02d:00", $i);
            $trendData[] = (int)($rows[$i] ?? 0);
        }
    } else {
        // Daily trend for last 7 days (or based on filter if other filters applied)
        // If rating filter is present, it applies too.
        $trendTitle = "Tren 7 Hari Terakhir";
        
        // We need to generate last 7 dates dynamically or just query and map
        // Let's query last 7 days from DB or just query all matching if filtered?
        // Let's limit to last 7 days for cleanliness if no date filter.
        
        $dateLimitSql = $whereSql ? $whereSql . " AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)" : "WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)";
        
        // Use params from $whereSql
        $stmtTrend = $pdo->prepare("
            SELECT DATE(created_at) as d, COUNT(*) as c 
            FROM feedbacks 
            {$dateLimitSql} 
            GROUP BY DATE(created_at) 
            ORDER BY d ASC
        ");
        $stmtTrend->execute($params);
        $rows = $stmtTrend->fetchAll(PDO::FETCH_KEY_PAIR); // [date => count]
        
        // Fill gaps for last 7 days
        for ($i=6; $i>=0; $i--) {
            $d = date('Y-m-d', strtotime("-$i days"));
            $trendLabels[] = date('d/m', strtotime($d)); // Format: 10/01
            $trendData[] = (int)($rows[$d] ?? 0);
        }
    }

    // 4. Latest Feedbacks (Limit 50 for table update)
    $stmtList = $pdo->prepare("SELECT id, rating, emoji, comment, created_at FROM feedbacks {$whereSql} ORDER BY created_at DESC, id DESC LIMIT 50");
    $stmtList->execute($params);
    $feedbacks = $stmtList->fetchAll();

    $avgRating = $agg['avg_rating'] !== null ? round((float)$agg['avg_rating'], 2) : 0.0;
    $totalCount = (int)($agg['total'] ?? 0);

    json_response([
        'ok' => true,
        'data' => [
            'avgRating' => $avgRating,
            'totalCount' => $totalCount,
            'emojiLabels' => array_values($emojiOptions),
            'emojiCounts' => array_values(array_map(fn($emo) => (int)$countsByEmoji[$emo], $emojiOptions)),
            'trend' => [
                'labels' => $trendLabels,
                'data' => $trendData,
                'title' => $trendTitle
            ],
            'feedbacks' => $feedbacks
        ]
    ]);
} catch (Exception $e) {
    json_response(['ok' => false, 'message' => 'Error fetching stats: ' . $e->getMessage()], 500);
}
