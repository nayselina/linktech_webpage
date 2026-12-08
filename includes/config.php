<?php
require_once __DIR__ . '/../data/activities.php';

const SITE_NAME = 'LinkTech';
const SITE_TAGLINE = 'Company Portfolio';

/*
 * Password for the Upload page (upload.php) lives in includes/secret.php,
 * which is NOT committed to git. To set it up on a new machine:
 *   copy includes/secret.example.php to includes/secret.php
 *   and write your password in it.
 * Without that file, signing in to the Upload page is turned off.
 */
if (is_file(__DIR__ . '/secret.php')) {
    require __DIR__ . '/secret.php';
}
if (!defined('UPLOAD_PASSWORD')) {
    define('UPLOAD_PASSWORD', '');
}

const DATA_FILE   = __DIR__ . '/../data/activities.json';
const OUTPUTS_DIR = __DIR__ . '/../outputs';
const MAX_UPLOAD_MB = 40;   // php.ini upload_max_filesize / post_max_size are 40M
const ALLOWED_EXT = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'gif',
                     'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'txt', 'zip', 'mp4'];

/** All activities, from data/activities.json. */
function load_activities(): array
{
    if (!is_file(DATA_FILE)) {
        return [];
    }
    $list = json_decode((string) file_get_contents(DATA_FILE), true);
    return is_array($list) ? $list : [];
}

function save_activities(array $list): bool
{
    usort($list, fn($a, $b) => $a['id'] <=> $b['id']);
    $json = json_encode(array_values($list), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    return file_put_contents(DATA_FILE, $json, LOCK_EX) !== false;
}

$ACTIVITIES = load_activities();

const TEAM_NAME = 'LinkTech';
const PROJECT_TITLE = 'Evenlynk: A Multi-Vendor, On-Demand Event Services Booking Platform with Real-Time Booking Management and Commission-Based Analytics';

$TEAM = [
    ['name' => 'Naicel Apolona',       'role' => 'Chief Executive Officer / Founder'],
    ['name' => 'John Luke Reynon',     'role' => 'Chief Technology Officer'],
    ['name' => 'Jessa Mae Codizal',    'role' => 'Chief Administrative Officer'],
    ['name' => 'Kaye Cee Cagula',      'role' => 'Chief Marketing Officer'],
    ['name' => 'Bien Paulo Hipolito',  'role' => 'Chief Financial Officer'],
];

/* Footer icons. Fill in a link to show its icon; empty ones are hidden. */
$SOCIAL = [
    'facebook' => '',   // e.g. 'https://facebook.com/yourpage'
    'email'    => '',   // e.g. 'linktech@example.com'
    'youtube'  => '',   // e.g. 'https://youtube.com/@yourchannel'
];

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/', trim($name));
    return strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
}

function nice_date(string $date): string
{
    $t = $date !== '' ? strtotime($date) : false;
    return $t ? date('F j, Y', $t) : 'Date to follow';
}

/** Path of the uploaded file if it exists in /outputs, else null. */
function output_file(array $a): ?string
{
    if (($a['file'] ?? '') === '') {
        return null;
    }
    $name = basename($a['file']);   // no folders, no ../
    return is_file(__DIR__ . '/../outputs/' . $name) ? 'outputs/' . rawurlencode($name) : null;
}

function file_kind(?string $path): string
{
    if ($path === null) {
        return 'none';
    }
    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($ext === 'pdf') {
        return 'pdf';
    }
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
        return 'image';
    }
    return 'download';
}

function find_activity(int $id): ?array
{
    global $ACTIVITIES;
    foreach ($ACTIVITIES as $a) {
        if ((int) $a['id'] === $id) {
            return $a;
        }
    }
    return null;
}
