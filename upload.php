<?php
/*
 * Upload page: add, edit and delete activities/outputs.
 * Protected by UPLOAD_PASSWORD (includes/config.php).
 */
require_once __DIR__ . '/includes/config.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION['csrf'];
$loggedIn = !empty($_SESSION['uploader']);

function go(string $url, string $msg = '', string $kind = 'ok'): void
{
    if ($msg !== '') {
        $_SESSION['flash'] = ['msg' => $msg, 'kind' => $kind];
    }
    header('Location: ' . $url);
    exit;
}

function slug(string $s): string
{
    $s = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $s));
    return trim(substr($s, 0, 50), '-') ?: 'file';
}

function delete_output(string $name): void
{
    $name = basename($name);
    if ($name !== '' && is_file(OUTPUTS_DIR . '/' . $name)) {
        unlink(OUTPUTS_DIR . '/' . $name);
    }
}

$errors = [];
$form = null;   // values to refill the form after a failed save

/* ---------- POST actions ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // A post bigger than post_max_size arrives empty, token included.
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        go('upload.php', 'That file is too big. The limit is ' . MAX_UPLOAD_MB . ' MB.', 'err');
    }
    if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) {
        go('upload.php', 'Your session expired. Please try again.', 'err');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'login') {
        if (UPLOAD_PASSWORD === '') {
            go('upload.php', 'Uploading is not set up yet: copy includes/secret.example.php to includes/secret.php and set a password.', 'err');
        }
        if (hash_equals(UPLOAD_PASSWORD, (string) ($_POST['password'] ?? ''))) {
            session_regenerate_id(true);
            $_SESSION['uploader'] = true;
            go('upload.php', 'Welcome! You can now upload your activities.');
        }
        sleep(1);
        go('upload.php', 'Wrong password.', 'err');
    }

    if (!$loggedIn) {
        go('upload.php');
    }

    if ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        go('index.php#outputs');
    }

    if ($action === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $list = load_activities();
        foreach ($list as $i => $a) {
            if ((int) $a['id'] === $id) {
                delete_output($a['file']);
                unset($list[$i]);
                save_activities($list);
                go('upload.php', '“' . $a['title'] . '” was deleted.');
            }
        }
        go('upload.php', 'That activity no longer exists.', 'err');
    }

    if ($action === 'save') {
        $id = (int) ($_POST['id'] ?? 0);
        $f = [
            'id'          => $id,
            'title'       => trim((string) ($_POST['title'] ?? '')),
            'type'        => (string) ($_POST['type'] ?? ''),
            'date'        => trim((string) ($_POST['date'] ?? '')),
            'summary'     => trim((string) ($_POST['summary'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'link'        => trim((string) ($_POST['link'] ?? '')),
        ];

        if ($f['title'] === '') {
            $errors[] = 'Please enter a title.';
        }
        if (!isset($ACTIVITY_TYPES[$f['type']])) {
            $errors[] = 'Please choose a category.';
        }
        if ($f['date'] !== '' && !DateTime::createFromFormat('!Y-m-d', $f['date'])) {
            $errors[] = 'The date is not valid.';
        }
        if ($f['link'] !== '' && !preg_match('~^https?://~i', $f['link'])) {
            $errors[] = 'The link must start with http:// or https://';
        }

        $list = load_activities();
        $index = null;
        foreach ($list as $i => $a) {
            if ((int) $a['id'] === $id) {
                $index = $i;
            }
        }
        if ($id !== 0 && $index === null) {
            go('upload.php', 'That activity no longer exists.', 'err');
        }
        $current = $index !== null ? $list[$index] : null;

        // ---- file check ----
        $up = $_FILES['file'] ?? null;
        $hasUpload = $up && $up['error'] !== UPLOAD_ERR_NO_FILE;
        $ext = '';
        if ($hasUpload) {
            if (in_array($up['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
                || $up['size'] > MAX_UPLOAD_MB * 1024 * 1024) {
                $errors[] = 'The file is too big. The limit is ' . MAX_UPLOAD_MB . ' MB.';
            } elseif ($up['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($up['tmp_name'])) {
                $errors[] = 'The file did not upload. Please try again.';
            } else {
                $ext = strtolower(pathinfo($up['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ALLOWED_EXT, true)) {
                    $errors[] = 'That file type is not allowed. Use: ' . implode(', ', ALLOWED_EXT) . '.';
                }
            }
        }

        if ($errors) {
            $form = $f;   // fall through and show the form again
        } else {
            if ($id === 0) {
                $f['id'] = $list ? max(array_column($list, 'id')) + 1 : 1;
            }
            $f['file'] = $current['file'] ?? '';

            if (!empty($_POST['remove_file']) && $f['file'] !== '') {
                delete_output($f['file']);
                $f['file'] = '';
            }
            if ($hasUpload) {
                $base = pathinfo($up['name'], PATHINFO_FILENAME);
                $name = sprintf('%02d-%s.%s', $f['id'], slug($base), $ext);
                if (is_file(OUTPUTS_DIR . '/' . $name) && $name !== $f['file']) {
                    $name = sprintf('%02d-%s-%s.%s', $f['id'], slug($base), date('His'), $ext);
                }
                if (!move_uploaded_file($up['tmp_name'], OUTPUTS_DIR . '/' . $name)) {
                    go('upload.php', 'The file could not be saved on the server.', 'err');
                }
                if ($f['file'] !== '' && $f['file'] !== $name) {
                    delete_output($f['file']);
                }
                $f['file'] = $name;
            }

            if ($index === null) {
                $list[] = $f;
            } else {
                $list[$index] = $f;
            }
            save_activities($list);
            go('upload.php', '“' . $f['title'] . '” was saved.');
        }
    }
}

/* ---------- page ---------- */
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

$ACTIVITIES = load_activities();
$editing = null;
if ($loggedIn && isset($_GET['edit'])) {
    $editing = find_activity((int) $_GET['edit']);
}
$v = $form ?? $editing ?? ['id' => 0, 'title' => '', 'type' => 'activity', 'date' => '',
                           'summary' => '', 'description' => '', 'link' => '', 'file' => ''];
$v['file'] = $editing['file'] ?? ($form ? (find_activity((int) $form['id'])['file'] ?? '') : '');
$isEdit = (int) $v['id'] !== 0;

$pageTitle = 'Upload activity — ' . SITE_NAME;
$active = 'upload';
include __DIR__ . '/includes/header.php';
?>
<?php $iconUpload = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 18a4.5 4.5 0 0 1-.6-8.96A6 6 0 0 1 18 8.5a4 4 0 0 1-.5 9.5"/><path d="M12 12v8M8.8 15.2 12 12l3.2 3.2"/></svg>';
?>
<section class="page-hero">
    <div class="page-hero-photo" aria-hidden="true"></div>
    <div class="container">
        <a class="back" href="index.php#outputs">&larr; All outputs</a>
        <h1>Upload an activity</h1>
        <p class="lead">Add your class activities and outputs. They appear in the Outputs section right away.</p>
        <span class="hero-rule" aria-hidden="true"></span>
    </div>
    <svg class="wave wave--gold" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true">
        <path class="wave-fill" d="M0,40 C260,10 480,40 760,90 C1000,130 1240,90 1440,40 L1440,120 L0,120 Z"/>
        <path class="wave-line" d="M0,40 C260,10 480,40 760,90 C1000,130 1240,90 1440,40"/>
    </svg>
</section>

<section class="upload-page">
    <span class="arc arc--upload" aria-hidden="true"></span>
    <div class="container upload-wrap">

        <?php if ($flash): ?>
            <p class="flash flash--<?= e($flash['kind']) ?>"><?= e($flash['msg']) ?></p>
        <?php endif; ?>

        <?php if (!$loggedIn): ?>
            <form class="panel login" method="post">
                <img class="logo-mark logo-mark--lg" src="assets/img/linktech-logo.png" alt="" width="90" height="90">
                <h2>Team sign-in</h2>
                <p>Enter the team password to upload activities.</p>
                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="login">
                <label class="field">
                    <span>Password</span>
                    <input type="password" name="password" required autofocus autocomplete="current-password">
                </label>
                <button class="btn btn--dark btn--submit" type="submit">Sign in <span class="chev">&rsaquo;</span></button>
            </form>
        <?php else: ?>

            <form class="panel" method="post" enctype="multipart/form-data" id="form">
                <div class="panel-head">
                    <span class="panel-icon"><?= $iconUpload ?></span>
                    <h2><?= $isEdit ? 'Edit activity' : 'New activity' ?></h2>
                    <?php if ($isEdit): ?>
                        <a href="upload.php" class="link-sm">+ Add a new one instead</a>
                    <?php endif; ?>
                </div>

                <?php if ($errors): ?>
                    <ul class="flash flash--err">
                        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
                    </ul>
                <?php endif; ?>

                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">

                <label class="field">
                    <span>Title *</span>
                    <input type="text" name="title" maxlength="150" required value="<?= e($v['title']) ?>" placeholder="e.g. Business Model Canvas">
                </label>

                <div class="field-row">
                    <label class="field">
                        <span>Category *</span>
                        <select name="type" required>
                            <?php foreach ($ACTIVITY_TYPES as $key => $label): ?>
                                <option value="<?= e($key) ?>" <?= $v['type'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="field">
                        <span>Date</span>
                        <input type="date" name="date" value="<?= e($v['date']) ?>">
                    </label>
                </div>

                <label class="field">
                    <span>Short summary <small>(shown on the card)</small></span>
                    <input type="text" name="summary" maxlength="220" value="<?= e($v['summary']) ?>" placeholder="e.g. Event Services Booking System">
                </label>

                <label class="field">
                    <span>Description</span>
                    <textarea name="description" rows="5" placeholder="Tell us more about this activity…"><?= e($v['description']) ?></textarea>
                </label>

                <div class="field">
                    <span>File <small>(PDF, image, Word, PowerPoint, Excel, ZIP, MP4 — up to <?= MAX_UPLOAD_MB ?> MB)</small></span>
                    <label class="dropzone" data-dropzone>
                        <input type="file" name="file" accept=".<?= e(implode(',.', ALLOWED_EXT)) ?>">
                        <span class="dropzone-icon"><?= $iconUpload ?></span>
                        <span class="dropzone-text"><strong>Choose File</strong> or drag and drop</span>
                        <span class="dropzone-name" data-filename>No file chosen</span>
                    </label>
                </div>
                <?php if ($v['file'] !== ''): ?>
                    <div class="current-file">
                        Current file: <a href="outputs/<?= e(rawurlencode($v['file'])) ?>" target="_blank" rel="noopener"><?= e($v['file']) ?></a>
                        <label><input type="checkbox" name="remove_file" value="1"> Remove it</label>
                        <small>Choosing a new file replaces it.</small>
                    </div>
                <?php endif; ?>

                <label class="field">
                    <span>Link <small>(optional — Google Drive, Canva, Figma, GitHub…)</small></span>
                    <input type="url" name="link" value="<?= e($v['link']) ?>" placeholder="https://">
                </label>

                <div class="submit-row">
                    <button class="btn btn--dark btn--submit" type="submit">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 15V4M7.5 8.5 12 4l4.5 4.5M5 15v4h14v-4"/></svg>
                        <?= $isEdit ? 'Save changes' : 'Upload activity' ?>
                        <span class="chev">&rsaquo;</span>
                    </button>
                    <?php if ($isEdit): ?>
                        <a class="link-sm" href="upload.php">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>

            <div class="panel-head panel-head--list">
                <h2>All activities <small>(<?= count($ACTIVITIES) ?>)</small></h2>
                <form method="post">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="action" value="logout">
                    <button class="link-sm" type="submit">Sign out</button>
                </form>
            </div>

            <?php if (!$ACTIVITIES): ?>
                <p class="manage-empty">Nothing uploaded yet — your first activity will show up here.</p>
            <?php endif; ?>
            <ul class="manage-list">
                <?php foreach ($ACTIVITIES as $a):
                    $hasFile = output_file($a) !== null; ?>
                    <li>
                        <span class="card-num"><?= sprintf('%02d', $a['id']) ?></span>
                        <div class="manage-info">
                            <a href="activity.php?id=<?= (int) $a['id'] ?>"><?= e($a['title']) ?></a>
                            <small>
                                <?= e($ACTIVITY_TYPES[$a['type']] ?? $a['type']) ?> ·
                                <?= e(nice_date($a['date'])) ?> ·
                                <?= $hasFile ? 'File uploaded' : ($a['link'] !== '' ? 'Link only' : 'No file yet') ?>
                            </small>
                        </div>
                        <a class="btn btn--outline btn--sm" href="upload.php?edit=<?= (int) $a['id'] ?>#form">Edit</a>
                        <form method="post" onsubmit="return confirm('Delete “<?= e(addslashes($a['title'])) ?>” and its file?');">
                            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                            <button class="btn btn--danger btn--sm" type="submit">Delete</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </div>
</section>

<script>
/* File drop zone: show the chosen file's name and highlight while dragging. */
document.querySelectorAll('[data-dropzone]').forEach(function (zone) {
    var input = zone.querySelector('input[type=file]');
    var name = zone.querySelector('[data-filename]');
    function show() {
        var f = input.files && input.files[0];
        name.textContent = f ? f.name + ' · ' + (f.size / 1048576).toFixed(1) + ' MB' : 'No file chosen';
        zone.classList.toggle('has-file', !!f);
    }
    input.addEventListener('change', show);
    ['dragenter', 'dragover'].forEach(function (t) { zone.addEventListener(t, function () { zone.classList.add('is-over'); }); });
    ['dragleave', 'drop'].forEach(function (t) { zone.addEventListener(t, function () { zone.classList.remove('is-over'); }); });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
