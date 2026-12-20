<?php
/**
 * Прокси фото тренера. Directus хранит файлы по внутреннему адресу
 * (http://directus:8055), который браузер недоступен, а CSP запрещает
 * внешние img — поэтому байты отдаёт сайт под токеном site-api.
 * Отдаются только фото, на которые ссылается запись тренера из teachers_list().
 */
declare(strict_types=1);

require __DIR__ . '/config.php';

$uuid = (string)($_GET['f'] ?? '');
if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i', $uuid)) {
    http_response_code(404);
    exit;
}

$isTeacherPhoto = false;
foreach (teachers_list() as $teacher) {
    if ($teacher['photo'] === $uuid) {
        $isTeacherPhoto = true;
        break;
    }
}
if (!$isTeacherPhoto) {
    http_response_code(404);
    exit;
}

$file = directus_fetch_file('/assets/' . rawurlencode($uuid));

// Из белого списка типов: произвольный файл Directus через прокси не отдаём.
$allowedMimes = ['image/png', 'image/jpeg', 'image/webp', 'image/gif', 'image/avif'];
if ($file === null || !in_array($file['mime'], $allowedMimes, true)) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $file['mime']);
header('Cache-Control: public, max-age=604800');
header('X-Content-Type-Options: nosniff');
echo $file['body'];