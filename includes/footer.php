</main>
<footer class="site-footer">
    <svg class="wave wave--footer" viewBox="0 0 1440 90" preserveAspectRatio="none" aria-hidden="true">
        <path d="M0,0 L1440,0 L1440,30 C1180,80 900,90 640,60 C400,32 180,30 0,55 Z"/>
    </svg>
    <span class="arc arc--footer" aria-hidden="true"></span>
    <div class="container footer-inner">
        <a class="brand brand--footer" href="index.php">
            <img class="logo-mark" src="assets/img/linktech-logo-light.png" alt="" width="44" height="44">
            <span>Link<em>Tech</em></span>
        </a>
        <p class="footer-note">Made by the LinkTech Team &bull; Nasugbu, Batangas</p>
        <p class="footer-copy">&copy; <?= date('Y') ?></p>
        <?php
        $icons = [
            'facebook' => '<path d="M13.5 21v-7.5h2.6l.4-3h-3V8.6c0-.9.3-1.5 1.5-1.5h1.6V4.4c-.3 0-1.2-.1-2.3-.1-2.3 0-3.9 1.4-3.9 4v2.2H7.8v3h2.6V21z"/>',
            'email'    => '<path d="M3 6h18v12H3z" fill="none" stroke="currentColor" stroke-width="1.6"/><path d="m3.5 6.5 8.5 7 8.5-7" fill="none" stroke="currentColor" stroke-width="1.6"/>',
            'youtube'  => '<path d="M21.6 7.2a2.5 2.5 0 0 0-1.8-1.8C18.2 5 12 5 12 5s-6.2 0-7.8.4A2.5 2.5 0 0 0 2.4 7.2 26 26 0 0 0 2 12a26 26 0 0 0 .4 4.8 2.5 2.5 0 0 0 1.8 1.8C5.8 19 12 19 12 19s6.2 0 7.8-.4a2.5 2.5 0 0 0 1.8-1.8A26 26 0 0 0 22 12a26 26 0 0 0-.4-4.8zM10 15V9l5.2 3z"/>',
        ];
        $links = array_filter($SOCIAL ?? []);
        if ($links): ?>
            <nav class="social" aria-label="LinkTech online">
                <?php foreach ($links as $key => $url):
                    $href = $key === 'email' ? 'mailto:' . $url : $url; ?>
                    <a href="<?= e($href) ?>" <?= $key === 'email' ? '' : 'target="_blank" rel="noopener"' ?> aria-label="<?= e(ucfirst($key)) ?>">
                        <svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><?= $icons[$key] ?? '' ?></svg>
                    </a>
                <?php endforeach; ?>
            </nav>
        <?php endif; ?>
    </div>
</footer>
</body>
</html>
