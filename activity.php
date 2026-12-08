<?php
require_once __DIR__ . '/includes/config.php';

$id = (int) ($_GET['id'] ?? 0);
$a = find_activity($id);

if ($a === null) {
    http_response_code(404);
    $pageTitle = 'Output not found — ' . SITE_NAME;
    include __DIR__ . '/includes/header.php';
    echo '<section class="section section--light"><div class="container narrow">'
        . '<h1 class="detail-title">Output not found</h1>'
        . '<p><a class="btn btn--dark" href="index.php#outputs">Back to all outputs</a></p>'
        . '</div></section>';
    include __DIR__ . '/includes/footer.php';
    exit;
}

$file = output_file($a);
$kind = file_kind($file);

// previous / next by id
$ids = array_column($ACTIVITIES, 'id');
sort($ids);
$pos = array_search($a['id'], $ids, true);
$prev = $pos > 0 ? find_activity($ids[$pos - 1]) : null;
$next = $pos < count($ids) - 1 ? find_activity($ids[$pos + 1]) : null;

$pageTitle = $a['title'] . ' — ' . SITE_NAME;
$active = 'outputs';
include __DIR__ . '/includes/header.php';
?>

<section class="detail-hero">
    <div class="container narrow">
        <a class="back" href="index.php#outputs">&larr; All outputs</a>
        <div class="card-top">
            <span class="card-num card-num--light"><?= sprintf('%02d', $a['id']) ?></span>
            <span class="tag tag--<?= e($a['type']) ?>"><?= e($ACTIVITY_TYPES[$a['type']] ?? $a['type']) ?></span>
        </div>
        <h1 class="detail-title"><?= e($a['title']) ?></h1>
        <p class="lead"><?= e($a['summary']) ?></p>
        <p class="meta"><?= e(nice_date($a['date'])) ?></p>
    </div>
</section>

<section class="section section--light">
    <div class="container narrow">
        <h2 class="h-small">About this output</h2>
        <p class="detail-body"><?= nl2br(e($a['description'])) ?></p>

        <div class="actions">
            <?php if ($file): ?>
                <a class="btn btn--dark" href="<?= e($file) ?>" target="_blank" rel="noopener">Open file</a>
                <a class="btn btn--outline" href="<?= e($file) ?>" download>Download</a>
            <?php endif; ?>
            <?php if ($a['link'] !== ''): ?>
                <a class="btn btn--gold" href="<?= e($a['link']) ?>" target="_blank" rel="noopener">Open link</a>
            <?php endif; ?>
        </div>

        <?php if ($kind === 'pdf'): ?>
            <iframe class="preview" src="<?= e($file) ?>" title="<?= e($a['title']) ?>"></iframe>
        <?php elseif ($kind === 'image'): ?>
            <img class="preview preview--img" src="<?= e($file) ?>" alt="<?= e($a['title']) ?>">
        <?php elseif ($kind === 'none' && $a['link'] === ''): ?>
            <div class="placeholder">
                <img class="logo-mark logo-mark--lg" src="assets/img/linktech-logo.png" alt="" width="90" height="90">
                <p>This output hasn't been uploaded yet.</p>
            </div>
        <?php endif; ?>

        <nav class="pager">
            <?php if ($prev): ?>
                <a href="activity.php?id=<?= (int) $prev['id'] ?>"><small>Previous</small><?= e($prev['title']) ?></a>
            <?php else: ?><span></span><?php endif; ?>
            <?php if ($next): ?>
                <a class="pager-next" href="activity.php?id=<?= (int) $next['id'] ?>"><small>Next</small><?= e($next['title']) ?></a>
            <?php endif; ?>
        </nav>
    </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
