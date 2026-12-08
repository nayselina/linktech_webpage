<?php
require_once __DIR__ . '/includes/config.php';

// Filter + search (plain GET, works without JavaScript)
$type = $_GET['type'] ?? 'all';
if ($type !== 'all' && !isset($ACTIVITY_TYPES[$type])) {
    $type = 'all';
}
$q = trim((string) ($_GET['q'] ?? ''));

$list = array_filter($ACTIVITIES, function ($a) use ($type, $q) {
    if ($type !== 'all' && $a['type'] !== $type) {
        return false;
    }
    if ($q !== '') {
        $hay = $a['title'] . ' ' . $a['summary'] . ' ' . $a['description'];
        return stripos($hay, $q) !== false;
    }
    return true;
});
usort($list, fn($a, $b) => $a['id'] <=> $b['id']);

$uploaded = count(array_filter($ACTIVITIES, fn($a) => output_file($a) !== null || $a['link'] !== ''));
$typeCount = count(array_unique(array_column($ACTIVITIES, 'type')));

$pageTitle = SITE_NAME . ' — Class Activities & Outputs';
$active = '';
include __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="hero-photo" aria-hidden="true"></div>
    <span class="arc arc--hero" aria-hidden="true"></span>
    <div class="container hero-inner">
        <div class="hero-text">
            <p class="eyebrow eyebrow--gold">LinkTech &mdash; Event Services</p>
            <h1>The work behind <em>EvenLynk</em>.</h1>
            <p class="lead">
                Every activity, document and prototype our team made in class,
                from the first idea to an event-services booking platform for Nasugbu, Batangas.
            </p>
            <div class="hero-actions">
                <a class="btn btn--light" href="#outputs">Explore Outputs <span class="arrow">&rarr;</span></a>
                <a class="link-underline" href="#team">Meet the Team</a>
            </div>
        </div>
        <img class="hero-logo" src="assets/img/linktech-logo-light.png" alt="LinkTech logo" width="300" height="300">
    </div>
    <svg class="wave" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0,70 C240,130 480,130 720,80 C960,30 1200,20 1440,60 L1440,120 L0,120 Z"/>
    </svg>
</section>

<section id="about" class="about">
    <div class="container about-grid">
        <img class="about-logo" src="assets/img/logo.png" alt="EvenLynk Event Services logo" width="230" height="230">
        <div class="about-text">
            <p class="eyebrow">Our Vision</p>
            <h2>One place to plan<br>a <em>celebration</em>.</h2>
            <p>
                EvenLynk is an event-services booking platform that makes planning easier, faster
                and more convenient: caterers, decorators, venues and other providers in one place,
                with clear packages, open dates and simple booking.
            </p>
            <a class="btn btn--dark btn--sm" href="#outputs">Learn More <span class="arrow">&rarr;</span></a>
        </div>
        <figure class="about-photo">
            <img src="assets/img/venue.png" alt="An elegant event table setting with white flowers" width="282" height="206">
        </figure>
    </div>
</section>

<section id="outputs" class="outputs">
    <span class="arc arc--outputs" aria-hidden="true"></span>
    <div class="container">
        <p class="eyebrow">Class Outputs</p>
        <h2>Our Projects</h2>
        <p class="section-sub">A collection of our academic works, designed with purpose and creativity.</p>

        <nav class="filters" aria-label="Filter by category">
            <a href="index.php?type=all#outputs" class="<?= $type === 'all' ? 'is-on' : '' ?>">All</a>
            <?php foreach ($ACTIVITY_TYPES as $key => $label): ?>
                <a href="index.php?type=<?= e($key) ?>#outputs" class="<?= $type === $key ? 'is-on' : '' ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>

        <?php if (!$ACTIVITIES): ?>
            <div class="empty">
                <p>No projects yet.</p>
                <a class="btn btn--dark btn--sm" href="upload.php">Upload the first activity</a>
            </div>
        <?php elseif (!$list): ?>
            <div class="empty">
                <p>Nothing in this category yet.</p>
                <a class="link-underline link-underline--dark" href="index.php#outputs">Show all</a>
            </div>
        <?php else: ?>
            <div class="carousel" data-carousel>
                <div class="carousel-track">
                    <?php foreach ($list as $a):
                        $file = output_file($a);
                        $thumb = file_kind($file) === 'image' ? $file : 'assets/img/output-default.png';
                    ?>
                        <a class="project" href="activity.php?id=<?= (int) $a['id'] ?>">
                            <span class="project-img"><img src="<?= e($thumb) ?>" alt="" loading="lazy"></span>
                            <span class="project-body">
                                <span class="eyebrow eyebrow--gold"><?= e($ACTIVITY_TYPES[$a['type']] ?? $a['type']) ?> &middot; No. <?= sprintf('%02d', $a['id']) ?></span>
                                <span class="project-title"><?= e($a['title']) ?></span>
                                <span class="project-text"><?= e($a['summary']) ?></span>
                                <?php if ($a['date'] !== ''): ?>
                                    <span class="project-date"><?= e(nice_date($a['date'])) ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="circle-btn" aria-hidden="true">&rarr;</span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php if (count($list) > 1): ?>
                    <div class="dots" role="tablist" aria-label="Choose a project"></div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section id="team" class="team">
    <div class="container team-grid">
        <div class="team-intro">
            <p class="eyebrow">Our Team</p>
            <h2>Meet the Team</h2>
            <p>A group of passionate individuals behind <?= e(TEAM_NAME) ?>.</p>
            <p class="team-project"><?= e(PROJECT_TITLE) ?></p>
        </div>
        <ul class="members">
            <?php foreach ($TEAM as $m): ?>
                <li class="member">
                    <svg class="member-icon" viewBox="0 0 40 40" aria-hidden="true">
                        <circle cx="20" cy="12" r="8"/><path d="M4 38c0-9 7-15 16-15s16 6 16 15z"/>
                    </svg>
                    <h3><?= e($m['name']) ?></h3>
                    <p><?= e($m['role']) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<script>
/* Outputs carousel: one project per slide, dots to jump between them. */
document.querySelectorAll('[data-carousel]').forEach(function (c) {
    var track = c.querySelector('.carousel-track');
    var dots = c.querySelector('.dots');
    if (!dots) return;
    var slides = track.children;
    for (var i = 0; i < slides.length; i++) {
        var b = document.createElement('button');
        b.type = 'button';
        b.setAttribute('aria-label', 'Project ' + (i + 1));
        b.addEventListener('click', (function (n) {
            return function () { track.scrollTo({ left: slides[n].offsetLeft - track.offsetLeft, behavior: 'smooth' }); };
        })(i));
        dots.appendChild(b);
    }
    function mark() {
        var n = Math.round(track.scrollLeft / track.clientWidth);
        [].forEach.call(dots.children, function (d, i) { d.classList.toggle('is-on', i === n); });
    }
    track.addEventListener('scroll', function () { window.requestAnimationFrame(mark); });
    mark();
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
