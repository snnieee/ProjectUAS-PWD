<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

$pdo = db();
$stmt = $pdo->query('SELECT id, rating, emoji, comment, created_at FROM feedbacks ORDER BY created_at DESC, id DESC LIMIT 50');
$feedbacks = $stmt->fetchAll();

$emojiOptions = ['😊', '😐', '😢', '😡'];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Micro-Feedback Moodboard</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body data-page="index">
    <header class="container header">
        <div class="brand">
            <h1>Micro-Feedback</h1>
            <p class="muted">Moodboard pengunjung</p>
        </div>
        <nav class="nav">
            <a href="index.php" aria-current="page">Publik</a>
            <a href="admin.php">Admin</a>
        </nav>
    </header>

    <main class="container grid">
        <section class="card">
            <h2>Kirim Feedback</h2>
            <form id="feedbackForm" class="form" novalidate>
                <fieldset class="fieldset">
                    <legend>Rating</legend>
                    <div class="rating">
                        <?php for ($i = 5; $i >= 1; $i--): ?>
                            <input type="radio" id="rating<?= $i ?>" name="rating" value="<?= $i ?>">
                            <label for="rating<?= $i ?>" title="<?= $i ?> bintang">★</label>
                        <?php endfor; ?>
                    </div>
                    <p class="hint">Pilih 1–5 bintang</p>
                </fieldset>

                <fieldset class="fieldset">
                    <legend>Mood</legend>
                    <div class="emoji">
                        <?php foreach ($emojiOptions as $emoji): ?>
                            <label class="emojiOption">
                                <input type="radio" name="emoji" value="<?= e($emoji) ?>">
                                <span aria-hidden="true"><?= e($emoji) ?></span>
                                <span class="sr-only"><?= e($emoji) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p class="hint">Pilih salah satu emoji</p>
                </fieldset>

                <div class="field">
                    <label for="comment">Komentar singkat</label>
                    <textarea id="comment" name="comment" maxlength="200" rows="4" placeholder="Maks 200 karakter..."></textarea>
                    <div class="fieldMeta">
                        <span class="hint" id="charHint">0/200</span>
                    </div>
                </div>

                <div class="actions">
                    <button type="submit" class="btn">Kirim</button>
                    <span id="formMsg" class="msg" role="status" aria-live="polite"></span>
                </div>
            </form>
        </section>

        <section class="card">
            <div class="wallHeader">
                <h2>Mood Wall</h2>
                <p class="muted">Terbaru dulu • Output sudah di-escape</p>
            </div>
            <div id="moodWall" class="wall" aria-live="polite">
                <?php if (!$feedbacks): ?>
                    <p class="empty">Belum ada feedback. Jadilah yang pertama!</p>
                <?php else: ?>
                    <?php foreach ($feedbacks as $fb): ?>
                        <article class="fb">
                            <div class="fbTop">
                                <div class="fbEmoji" aria-hidden="true"><?= e((string)$fb['emoji']) ?></div>
                                <div class="fbStars" aria-label="Rating <?= (int)$fb['rating'] ?> dari 5">
                                    <?php
                                    $rating = (int)$fb['rating'];
                                    for ($s = 1; $s <= 5; $s++) {
                                        echo $s <= $rating ? '★' : '☆';
                                    }
                                    ?>
                                </div>
                            </div>
                            <p class="fbComment"><?= e((string)$fb['comment']) ?></p>
                            <time class="fbTime" datetime="<?= e((string)$fb['created_at']) ?>"><?= e((string)$fb['created_at']) ?></time>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </main>

    <footer class="container footer">
        <p class="muted">UAS Prototype • PHP + MySQL</p>
    </footer>

    <script src="assets/app.js"></script>
</body>
</html>

