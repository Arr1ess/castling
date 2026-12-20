<?php
/**
 * Приём заявок с формы.
 *
 * POST (JSON или application/x-www-form-urlencoded) → JSON-ответ для fetch.
 * Без JavaScript форма отправляется обычным POST и получает редирект на /thanks.php.
 */
declare(strict_types=1);

require __DIR__ . '/config.php';

header('X-Content-Type-Options: nosniff');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_out(['ok' => false, 'error' => 'Разрешён только POST-запрос.'], 405);
}

/* ---------- разбор входных данных ---------- */
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
$raw         = file_get_contents('php://input') ?: '';

if (stripos($contentType, 'application/json') !== false) {
    $data = json_decode($raw, true);
    $data = is_array($data) ? $data : [];
} else {
    $data = $_POST;
}

$field = static function (string $key) use ($data): string {
    $value = $data[$key] ?? '';
    return is_scalar($value) ? trim((string)$value) : '';
};

/* ---------- honeypot ---------- */
if ($field('website') !== '') {
    // Бот заполнил скрытое поле — отвечаем «успехом», ничего не сохраняем.
    json_out(['ok' => true, 'message' => 'Спасибо! Заявка отправлена.']);
}

/* ---------- защита формы: подпись и время заполнения ---------- */
if (!form_token_valid($field('ts'), $field('sig'))) {
    json_out([
        'ok'    => false,
        'error' => 'Страница устарела. Обновите её и отправьте заявку ещё раз.',
    ], 422);
}

/* ---------- валидация ---------- */
$errors = [];

$name    = $field('name');
$contact = $field('contact');

if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
    $errors['name'] = 'Укажите имя — от 2 до 80 символов.';
}

$isTelegram = (bool)preg_match('/^@[a-zA-Z0-9_]{5,32}$/u', $contact);
$digits     = preg_replace('/\D/', '', $contact) ?? '';
$isPhone    = (bool)preg_match('/^[+\d\s()\-]{7,25}$/u', $contact) && strlen($digits) >= 7 && strlen($digits) <= 15;

if (!$isTelegram && !$isPhone) {
    $errors['contact'] = 'Укажите телефон с кодом страны или Telegram в формате @username.';
}

/* Согласие на обработку персональных данных: обязательное. */
if ($field('consent') !== '1') {
    $errors['consent'] = 'Для отправки заявки нужно согласие на обработку персональных данных.';
}

/* Абонемент (4/8/12/16 уроков) и его длительность (25/55 минут):
   заполняются кнопкой «Выбрать абонемент», иначе пустые. */
$subscription = in_array($field('subscription'), ['4', '8', '12', '16'], true) ? $field('subscription') : '';
$duration     = in_array($field('duration'), ['25', '55'], true) ? $field('duration') : '';
if ($subscription === '' || $duration === '') {
    $subscription = '';
    $duration     = '';
}

/* UTM-метки и адрес страницы. */
$sanitizeShort = static fn(string $value): string => mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? ''), 0, 200);
$utmSource   = $sanitizeShort($field('utm_source'));
$utmMedium   = $sanitizeShort($field('utm_medium'));
$utmCampaign = $sanitizeShort($field('utm_campaign'));

$pageUrlRaw = mb_substr($field('page_url'), 0, 500);
$pageUrl    = $pageUrlRaw !== '' && filter_var($pageUrlRaw, FILTER_VALIDATE_URL) !== false
    && preg_match('~^https?://~i', $pageUrlRaw)
        ? $pageUrlRaw
        : '';

if ($errors !== []) {
    json_out([
        'ok'     => false,
        'error'  => 'Проверьте, пожалуйста, поля формы.',
        'errors' => $errors,
    ], 422);
}

/* Ограничиваем только корректные заявки: ошибка в поле не расходует лимит. */
if (!rate_limit_ok('lead:' . client_ip(), 5, 600)) {
    json_out([
        'ok'    => false,
        'error' => 'Слишком много заявок подряд. Попробуйте через 10 минут или напишите нам напрямую.',
    ], 429);
}

/* ---------- нормализация ---------- */
$contactNormalized = $isTelegram ? $contact : '+' . ltrim($digits, '+');

$lead = [
    'created_at'      => date('d.m.Y H:i:s'),
    'created_iso'     => date('c'),
    'name'            => $name,
    'contact'         => $contactNormalized,
    'contact_type'    => $isTelegram ? 'telegram' : 'phone',
    'subscription'    => $subscription,
    'duration'        => $duration,
    'utm_source'      => $utmSource,
    'utm_medium'      => $utmMedium,
    'utm_campaign'    => $utmCampaign,
    'page_url'        => $pageUrl,
    'ip'              => client_ip(),
    'user_agent'      => mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
    'referer'         => mb_substr((string)($_SERVER['HTTP_REFERER'] ?? ''), 0, 255),
];

/* ---------- защита от дублей (одинаковый контакт в течение минуты) ---------- */
if (directus_recent_contact($lead['contact'])) {
    json_out([
        'ok'      => true,
        'message' => 'Заявка уже принята — мы свяжемся с вами в ближайшее время.',
        'id'      => '',
    ]);
}

/* ---------- уведомления ---------- */
$delivery = ['telegram' => 'skipped', 'email' => 'skipped'];

if (cfg('bot_token') !== '' && cfg('chat_id') !== '') {
    $tg                   = telegram_send(lead_message($lead));
    $delivery['telegram'] = $tg['ok'] ? 'sent' : $tg['error'];
}

if (cfg('mail_to') !== '') {
    $delivery['email'] = mail_send($lead) ? 'sent' : 'failed';
}

/* ---------- сохранение (Directus) ---------- */
$lead['delivery'] = $delivery;
$leadId           = directus_create_lead($lead);

if ($leadId === null) {
    json_out([
        'ok'    => false,
        'error' => 'Не удалось сохранить заявку. Напишите нам в Telegram или попробуйте позже.',
    ], 500);
}

/* ---------- ответ ---------- */
/* План, шаг 11.3: время ответа берётся из настроек (settings → response_time),
   строка Telegram скрыта, пока TELEGRAM_URL не заполнен. */
$message = 'Спасибо! Заявка принята. Мы свяжемся с вами в течение '
    . (setting('response_time') ?? '[[ВРЕМЯ_ОТВЕТА]]') . '.';
if (preg_match('~^https?://~i', cfg('telegram_url'))) {
    $message .= ' Пока можно написать нам в Telegram: ' . cfg('telegram_url');
}

if (is_ajax()) {
    json_out(['ok' => true, 'message' => $message, 'id' => $leadId]);
}

header('Location: /thanks.php?sent=1', true, 303);
exit;
