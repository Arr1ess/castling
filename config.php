<?php
/**
 * Castling — конфигурация и общие функции.
 *
 * Все настройки берутся из .env (рядом с этим файлом). Файл .env в репозиторий
 * не попадает: на сервере он создаётся вручную из .env.example.
 */
declare(strict_types=1);

const SITE_ROOT = __DIR__;

/* ------------------------------------------------------------------ *
 *  Загрузка .env
 * ------------------------------------------------------------------ */
function env_load(string $file): array
{
    $out = [];
    if (!is_readable($file)) {
        return $out;
    }
    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $k = trim($k);
        $v = trim($v);
        if ($k === '') {
            continue;
        }
        if (strlen($v) > 1 && ($v[0] === '"' || $v[0] === "'") && $v[strlen($v) - 1] === $v[0]) {
            $v = substr($v, 1, -1);
        }
        $out[$k] = $v;
    }
    return $out;
}

$ENV = env_load(SITE_ROOT . '/.env');

$CONFIG = [
    'app_url'        => rtrim($ENV['APP_URL'] ?? 'https://castling.online', '/'),
    'site_name'      => $ENV['SITE_NAME'] ?? 'Castling',
    'locale'         => 'ru_RU',
    'lang'           => 'ru',
    'contact_email'  => $ENV['CONTACT_EMAIL'] ?? '',
    'contact_phone'  => $ENV['CONTACT_PHONE'] ?? '',
    'telegram_url'   => $ENV['TELEGRAM_URL'] ?? '',
    'legal_name'     => $ENV['LEGAL_NAME'] ?? 'Онлайн-школа шахмат Castling',
    'legal_details'  => $ENV['LEGAL_DETAILS'] ?? '',
    'offer_url'      => $ENV['OFFER_URL'] ?? '',
    'bot_token'      => $ENV['BOT_TOKEN'] ?? '',
    'chat_id'        => $ENV['CHAT_ID'] ?? '',
    'mail_to'        => $ENV['MAIL_TO'] ?? '',
    'mail_from'      => $ENV['MAIL_FROM'] ?? '',
    'form_secret'    => $ENV['FORM_SECRET'] ?? '',

    // Directus: заявки с формы и актуальные тарифы.
    // В Directus 12 нет статических токенов: сайт входит как пользователь site-api
    // (учётные данные создаёт docker/directus-bootstrap.sh) и кеширует access-токен.
    'directus_url'      => rtrim($ENV['DIRECTUS_URL'] ?? '', '/'),
    'directus_email'    => $ENV['DIRECTUS_EMAIL'] ?? '',
    'directus_password' => $ENV['DIRECTUS_PASSWORD'] ?? '',
    'timezone'       => $ENV['TIMEZONE'] ?? 'Europe/Moscow',

    // Коды подтверждения поисковых систем (пустые = тег не выводится).
    'google_verification' => $ENV['GOOGLE_VERIFICATION'] ?? '',
    'yandex_verification' => $ENV['YANDEX_VERIFICATION'] ?? '',
];

date_default_timezone_set($CONFIG['timezone']);

$GLOBALS['CONFIG'] = $CONFIG;

/* ------------------------------------------------------------------ *
 *  Данные страницы
 * ------------------------------------------------------------------ */
$PAGE = [
    'title'       => 'Шахматы онлайн для детей от 5 лет и взрослых — школа Castling',
    'description' => 'Онлайн-школа шахмат Castling: индивидуальные занятия для детей от 5 лет и взрослых. Бесплатный пробный урок, уроки по 25 и 55 минут, абонементы на 4, 8, 12 и 16 занятий.',
    'keywords'    => '',
    'canonical'   => '/',
    'index'       => true,
];

/* ------------------------------------------------------------------ *
 *  Настройки сайта — редактируются в админке: Directus → коллекция
 *  settings (одна запись). Значение из Directus перекрывает значение по
 *  умолчанию ниже; если оба пусты — на странице остаётся плейсхолдер
 *  [[ИМЯ]]. Кеш значений: data/settings.json (10 минут).
 * ------------------------------------------------------------------ */
$SETTINGS_DEFAULTS = [
    // Подтверждено владельцем 18.12.2026:
    'trial_duration'   => '25 минут',              // длительность пробного урока
    'platform'         => 'Zoom',                  // платформа видеозанятий
    'reschedule_rule'  => 'за сутки до начала',    // правило переноса урока
    // Ожидают данных владельца (null = плейсхолдер на странице):
    'payment_methods'  => null,                    // [[СПОСОБЫ_ОПЛАТЫ]]
    'report_frequency' => null,                    // [[ЧАСТОТА_ОТЧЁТА]]
    'response_time'    => null,                    // [[ВРЕМЯ_ОТВЕТА]]
    'response_schedule'=> null,                    // [[ГРАФИК_ОТВЕТОВ]]
    'refund_rule'      => null,                    // [[ПРАВИЛО_ВОЗВРАТА]]
    'safety_rules'     => null,                    // [[ПРАВИЛА_БЕЗОПАСНОСТИ]]
    'result_level_1'   => null,                    // [[РЕЗУЛЬТАТ_УРОВНЯ_1]]
    'review_1_text'    => null,                    // отзыв показывается, если заполнены текст и автор
    'review_1_author'  => null,
    'review_2_text'    => null,
    'review_2_author'  => null,
    'review_3_text'    => null,
    'review_3_author'  => null,
];
$GLOBALS['SETTINGS_DEFAULTS'] = $SETTINGS_DEFAULTS;

/* Текстовые значения для подстановки: настройка админки → значение по
   умолчанию → плейсхолдер [[ИМЯ]]. */
$platformText = setting('platform') ?? '[[ПЛАТФОРМА_ЗАНЯТИЙ]]';
$reschedText  = setting('reschedule_rule') ?? '[[ПРАВИЛО_ПЕРЕНОСА]]';
$paymentText  = setting('payment_methods') ?? '[[СПОСОБЫ_ОПЛАТЫ]]';

/* ------------------------------------------------------------------ *
 *  Абонементы: единственная матрица цен сайта.
 *
 *  Ключ — длительность урока (25 или 55 минут), вложенный ключ — число
 *  уроков в абонементе, значение — итоговая цена в рублях или null,
 *  если цена ещё не известна. Карточка с незаполненной ценой не
 *  публикуется (план, шаг 9.5).
 *
 *  Базовая цена урока: 25 мин — 1 000 ₽, 55 мин — 2 000 ₽. За опт —
 *  скидка 50 ₽ за урок на каждой следующей ступени абонемента
 *  (4 → 1000/950/900/850 ₽, 55 мин → 2000/1900/1800/1700 ₽).
 * ------------------------------------------------------------------ */
$PRICES = [
    25 => [4 => 4000, 8 => 7600, 12 => 10800, 16 => 13600],
    55 => [4 => 8000, 8 => 15200, 12 => 21600, 16 => 27200],
];

/* Какой абонемент (число уроков) отметить бейджем «Рекомендуем».
   null — бейдж не показывать. */
$RECOMMENDED_PACKAGE = 8;

/* Срок действия абонемента считается из темпа занятий (решение
   владельца, 18.12.2026): $LESSONS_PER_MONTH уроков в месяц. */
$LESSONS_PER_MONTH = 4;

$GLOBALS['PRICES']              = $PRICES;
$GLOBALS['RECOMMENDED_PACKAGE'] = $RECOMMENDED_PACKAGE;
$GLOBALS['LESSONS_PER_MONTH']   = $LESSONS_PER_MONTH;

/* FAQ — единственный источник и для разметки, и для schema.org FAQPage.
   Вопрос «Можно ли вернуть деньги?» не добавлен: настройка refund_rule
   (правило возврата) ещё не заполнена владельцем (план, шаг 10). */
$FAQ = [
    ['А если ребёнок совсем не умеет играть?', 'Это отличная точка для старта. Начальная программа знакомит с доской и фигурами шаг за шагом. Читать шахматную нотацию или знать правила заранее не нужно.'],
    ['С какого возраста можно заниматься?', 'Занятия рассчитаны на детей от 5 лет. Готовность к онлайн-урокам лучше оценить на первом знакомстве: важнее интерес и способность включаться в короткие игровые задания.'],
    ['Как проходят онлайн-занятия?', 'В формате видеовстречи с тренером и работы на общей шахматной доске на платформе ' . $platformText . '. Нужны компьютер или планшет, микрофон и стабильный интернет. Ссылку на урок вы получите заранее, до начала занятия.'],
    ['Нужно ли родителям сидеть рядом?', 'На первом уроке лучше помочь ребёнку подключиться и освоиться. Детям 5–6 лет помощь с подключением обычно нужна и дальше. Остальное зависит от самостоятельности ученика: это можно обсудить с тренером.'],
    ['Можно ли учиться взрослым?', 'Да. Укажите в заявке, что заниматься будет взрослый. Можно начать с правил, вернуться к любимому увлечению или системно работать над игрой.'],
    ['Можно ли перенести занятие?', 'Да. Предупредите тренера ' . $reschedText . ', и мы согласуем новое время. Перенести занятие можно в течение срока действия абонемента.'],
    ['Чем отличаются уроки по 25 и по 55 минут?', 'Урок на 25 минут подходит для первых занятий и маленьких учеников. На уроке в 55 минут больше времени на новую тему, практику и разбор партий. Длительность выбираете вы, и её можно обсудить на пробном уроке.'],
    ['Как работает абонемент?', 'После бесплатного пробного урока вы выбираете абонемент на 4, 8, 12 или 16 занятий и длительность урока. Срок действия считается из темпа ' . $LESSONS_PER_MONTH . ' занятия в месяц: ' . validity_summary() . '.'],
    ['Занятия индивидуальные или в группе?', 'Все занятия индивидуальные: тренер работает только с вашим учеником.'],
    ['Как оплатить абонемент?', $paymentText . ' Оплата проходит после бесплатного пробного урока.'],
];

/* ------------------------------------------------------------------ *
 *  Хелперы вывода
 * ------------------------------------------------------------------ */
function cfg(string $key, string $default = ''): string
{
    return (string)($GLOBALS['CONFIG'][$key] ?? $default);
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = '/'): string
{
    return cfg('app_url') . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = SITE_ROOT . '/' . ltrim($path, '/');
    $ver  = is_file($file) ? substr((string)filemtime($file), -6) : '1';
    return '/' . ltrim($path, '/') . '?v=' . $ver;
}

function faq_html(): string
{
    $html = '';
    foreach ($GLOBALS['FAQ'] as [$q, $a]) {
        $html .= '<details><summary>' . e($q) . '</summary><p>' . e($a) . '</p></details>';
    }
    return $html;
}

/** Цена с разделителем тысяч (неразрывный пробел), как на карточках тарифов. */
function format_price(int $value): string
{
    return number_format($value, 0, '', "\u{00A0}");
}

/* ------------------------------------------------------------------ *
 *  Абонементы: вычисления из матрицы $PRICES
 * ------------------------------------------------------------------ */

/** Цена одного урока: итоговая цена абонемента ÷ число уроков, округление до рубля. */
function per_lesson_price(int $total, int $lessons): int
{
    return (int)round($total / $lessons);
}

/**
 * Карточки абонементов с заполненными ценами: [{duration, lessons, total, perLesson}].
 * Карточки с незаполненной ценой (null) не публикуются.
 *
 * @return list<array{duration: int, lessons: int, total: int, perLesson: int}>
 */
function subscription_cards(int $duration): array
{
    $matrix = $GLOBALS['PRICES'][$duration] ?? [];
    $cards  = [];
    foreach ($matrix as $lessons => $total) {
        if ($total === null || $total <= 0) {
            continue;
        }
        $cards[] = [
            'duration'  => $duration,
            'lessons'   => (int)$lessons,
            'total'     => (int)$total,
            'perLesson' => per_lesson_price((int)$total, (int)$lessons),
        ];
    }
    return $cards;
}

/** Минимальная цена за урок по всем заполненным ценам (для строки на первом экране). */
function min_per_lesson_price(): ?int
{
    $min = null;
    foreach (array_keys($GLOBALS['PRICES']) as $duration) {
        foreach (subscription_cards((int)$duration) as $card) {
            if ($min === null || $card['perLesson'] < $min) {
                $min = $card['perLesson'];
            }
        }
    }
    return $min;
}

/** Ступени абонементов с заполненными ценами: отсортированный список чисел уроков (объединение всех длительностей). */
function package_lesson_counts(): array
{
    $counts = [];
    foreach ($GLOBALS['PRICES'] as $matrix) {
        foreach ($matrix as $lessons => $total) {
            if ($total !== null && $total > 0) {
                $counts[(int)$lessons] = true;
            }
        }
    }
    $counts = array_keys($counts);
    sort($counts);
    return $counts;
}

/** Карточка конкретной ступени абонемента или null, если цена не заполнена. */
function subscription_card(int $duration, int $lessons): ?array
{
    foreach (subscription_cards($duration) as $card) {
        if ($card['lessons'] === $lessons) {
            return $card;
        }
    }
    return null;
}

/** Склонение слова «месяц»: 1 месяц, 2 месяца, 5 месяцев. */
function months_word(int $months): string
{
    $n  = abs($months) % 100;
    $n1 = $n % 10;
    if ($n >= 11 && $n <= 19) {
        return 'месяцев';
    }
    if ($n1 >= 2 && $n1 <= 4) {
        return 'месяца';
    }
    if ($n1 === 1) {
        return 'месяц';
    }
    return 'месяцев';
}

/**
 * Срок действия абонемента: число уроков ÷ темп занятий
 * ($LESSONS_PER_MONTH уроков в месяц), округление до целого месяца вверх.
 */
function subscription_validity(int $lessons): string
{
    $perMonth = max(1, (int)($GLOBALS['LESSONS_PER_MONTH'] ?? 4));
    $months   = (int)ceil($lessons / $perMonth);
    return $months . ' ' . months_word($months);
}

/** Перечень ступеней со сроком действия: «4 урока — 1 месяц, 8 уроков — 2 месяца, …». */
function validity_summary(): string
{
    $parts = [];
    foreach (package_lesson_counts() as $lessons) {
        $parts[] = subscription_lesson_word($lessons) . ' — ' . subscription_validity($lessons);
    }
    return implode(', ', $parts);
}

/* ------------------------------------------------------------------ *
 *  Токен формы: HMAC по времени, без сессий и куки
 * ------------------------------------------------------------------ */
function form_secret(): string
{
    $secret = cfg('form_secret');
    if ($secret === '') {
        // Резервный вариант: детерминированный секрет. Задайте FORM_SECRET в .env.
        $secret = hash('sha256', SITE_ROOT . '|castling');
    }
    return $secret;
}

function form_token_fields(): string
{
    $ts  = (string)time();
    $sig = hash_hmac('sha256', $ts, form_secret());
    return '<input type="hidden" name="ts" value="' . e($ts) . '">'
        . '<input type="hidden" name="sig" value="' . e($sig) . '">';
}

function form_token_valid(string $ts, string $sig): bool
{
    if ($ts === '' || $sig === '' || !ctype_digit($ts)) {
        return false;
    }
    $tsInt = (int)$ts;
    $age   = time() - $tsInt;
    // Допускаем небольшую разницу часов, но не принимаем токены из будущего и старше 2 часов.
    if ($age < -300 || $age > 7200) {
        return false;
    }
    return hash_equals(hash_hmac('sha256', $ts, form_secret()), $sig);
}

/* ------------------------------------------------------------------ *
 *  Прочее
 * ------------------------------------------------------------------ */
function client_ip(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function is_ajax(): bool
{
    $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
    $xrw    = $_SERVER['HTTP_X_REQUESTED_WITH'] ?? '';
    return stripos($accept, 'application/json') !== false || $xrw !== '';
}

function json_out(array $payload, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Простое ограничение частоты: не больше $max обращений за $window секунд.
 */
function rate_limit_ok(string $key, int $max = 5, int $window = 600): bool
{
    $dir = SITE_ROOT . '/data/rl';
    if (!is_dir($dir) && !mkdir($dir, 0700, true) && !is_dir($dir)) {
        return true; // не блокируем форму из-за проблем с ФС
    }
    $file = $dir . '/' . hash('sha256', $key) . '.json';
    $now  = time();
    $hits = [];
    if (is_file($file)) {
        $raw = json_decode((string)file_get_contents($file), true);
        if (is_array($raw)) {
            $hits = array_values(array_filter($raw, static fn($t) => is_int($t) && $t > $now - $window));
        }
    }
    if (count($hits) >= $max) {
        return false;
    }
    $hits[] = $now;
    @file_put_contents($file, json_encode($hits), LOCK_EX);
    return true;
}

/* ------------------------------------------------------------------ *
 *  Directus: заявки и тарифы
 * ------------------------------------------------------------------ */
function ensure_data_dir(): bool
{
    $dir = SITE_ROOT . '/data';
    return is_dir($dir) || mkdir($dir, 0700, true);
}

/**
 * Учётные данные пользователя site-api в Directus. Берутся из .env, а если
 * пусты — из data/directus-api-credentials.json, который создаёт
 * docker/directus-bootstrap.sh.
 *
 * @return array{email: string, password: string}
 */
function directus_credentials(): array
{
    $email    = cfg('directus_email');
    $password = cfg('directus_password');
    if ($email !== '' && $password !== '') {
        return ['email' => $email, 'password' => $password];
    }
    $file = SITE_ROOT . '/data/directus-api-credentials.json';
    if (is_file($file)) {
        $raw = json_decode((string)file_get_contents($file), true);
        if (is_array($raw)) {
            return [
                'email'    => (string)($raw['email'] ?? ''),
                'password' => (string)($raw['password'] ?? ''),
            ];
        }
    }
    return ['email' => '', 'password' => ''];
}

/**
 * Текущий access-токен сайта в Directus. Токены кешируются в
 * data/directus-token.json: пока они действительны, используется кеш; если
 * истёк — обновляем через /auth/refresh; если и refresh-токен истёк —
 * входим заново под учётной записью site-api.
 */
function directus_token(): string
{
    if (cfg('directus_url') === '') {
        return '';
    }

    $file  = SITE_ROOT . '/data/directus-token.json';
    $cache = null;
    if (is_file($file)) {
        $raw = json_decode((string)file_get_contents($file), true);
        if (is_array($raw)) {
            $cache = $raw;
        }
    }

    if ($cache !== null
        && !empty($cache['access_token'])
        && (int)($cache['expires_at'] ?? 0) > time() + 30) {
        return (string)$cache['access_token'];
    }

    $refreshToken = (string)($cache['refresh_token'] ?? '');
    if ($refreshToken !== '') {
        $token = directus_auth_request('/auth/refresh', ['refresh_token' => $refreshToken]);
        if ($token !== null) {
            return $token;
        }
    }

    $creds = directus_credentials();
    if ($creds['email'] === '' || $creds['password'] === '') {
        return '';
    }
    return directus_auth_request('/auth/login', $creds) ?? '';
}

/**
 * Запрос аутентификации к Directus (/auth/login или /auth/refresh). При успехе
 * сохраняет пару токенов в файл кеша и возвращает access_token.
 *
 * @param array<string, string> $payload
 */
function directus_auth_request(string $path, array $payload): ?string
{
    $url = cfg('directus_url') . $path;

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        ]);
        $response = curl_exec($ch);
        $code     = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => [
            'method'        => 'POST',
            'header'        => "Content-Type: application/json\r\n",
            'content'       => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'timeout'       => 12,
            'ignore_errors' => true,
        ]]);
        $response = @file_get_contents($url, false, $ctx);
        $code     = 0;
        foreach ($http_response_header ?? [] as $headerLine) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $headerLine, $m)) {
                $code = (int)$m[1];
            }
        }
    }

    if ($response === false || $code >= 400) {
        return null;
    }
    $data = json_decode((string)$response, true);
    if (!is_array($data) || !isset($data['data']['access_token'])) {
        return null;
    }

    $pair  = $data['data'];
    // expires приходит в миллисекундах (например, 900000 = 15 минут).
    $ttlMs  = (int)($pair['expires'] ?? 0);
    $ttlSec = $ttlMs > 0 ? (int)floor($ttlMs / 1000) : 900;

    $record = [
        'access_token'  => (string)$pair['access_token'],
        'refresh_token' => (string)($pair['refresh_token'] ?? ''),
        'expires_at'    => time() + max(60, $ttlSec - 60),
    ];
    if (ensure_data_dir()) {
        @file_put_contents(SITE_ROOT . '/data/directus-token.json', json_encode($record), LOCK_EX);
    }
    return (string)$pair['access_token'];
}

/**
 * Запрос к API Directus. Возвращает декодированный JSON-массив или null
 * при любой ошибке (нет настроек, недоступен API, HTTP >= 400, не-JSON).
 *
 * В Directus 12 тело запроса для /items передаётся как есть, без обёртки
 * {"data": ...}.
 *
 * @param array<mixed>|null $payload тело запроса
 * @return array<mixed>|null
 */
function directus_request(string $method, string $path, ?array $payload = null): ?array
{
    $base  = cfg('directus_url');
    $token = directus_token();
    if ($base === '' || $token === '') {
        return null;
    }

    $url     = $base . $path;
    $headers = [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    ];
    $body = $payload === null ? null : json_encode($payload, JSON_UNESCAPED_UNICODE);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
            CURLOPT_HTTPHEADER     => $headers,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $response = curl_exec($ch);
        $code     = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $ctx = stream_context_create(['http' => [
            'method'        => $method,
            'header'        => implode("\r\n", $headers),
            'content'       => $body ?? '',
            'timeout'       => 12,
            'ignore_errors' => true,
        ]]);
        $response = @file_get_contents($url, false, $ctx);
        $code     = 0;
        foreach ($http_response_header ?? [] as $headerLine) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $headerLine, $m)) {
                $code = (int)$m[1];
            }
        }
    }

    if ($response === false || $code >= 400) {
        return null;
    }
    $data = json_decode((string)$response, true);
    return is_array($data) ? $data : null;
}

/**
 * Загрузка файла из Directus (например, фото тренера из directus_files) —
 * в отличие от directus_request(), возвращает сырые байты и Content-Type.
 *
 * @return array{body: string, mime: string}|null
 */
function directus_fetch_file(string $path): ?array
{
    $base  = cfg('directus_url');
    $token = directus_token();
    if ($base === '' || $token === '') {
        return null;
    }

    $url     = $base . $path;
    $headers = ['Authorization: Bearer ' . $token];

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => $headers,
        ]);
        $body = curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $mime = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
        curl_close($ch);
        if ($body === false || $code >= 400) {
            return null;
        }
        return ['body' => (string)$body, 'mime' => $mime !== '' ? $mime : 'application/octet-stream'];
    }

    $ctx = stream_context_create(['http' => [
        'header'        => implode("\r\n", $headers),
        'timeout'       => 20,
        'ignore_errors' => true,
    ]]);
    $body = @file_get_contents($url, false, $ctx);
    if ($body === false) {
        return null;
    }

    $code = 0;
    $mime = 'application/octet-stream';
    foreach ($http_response_header ?? [] as $headerLine) {
        if (preg_match('#^HTTP/\S+\s+(\d{3})#', $headerLine, $m)) {
            $code = (int)$m[1];
        } elseif (preg_match('#^Content-Type:\s*([^;\r\n]+)#i', $headerLine, $m)) {
            $mime = trim($m[1]);
        }
    }
    if ($code >= 400) {
        return null;
    }
    return ['body' => $body, 'mime' => $mime];
}

/**
 * Сохраняет заявку в коллекцию leads Directus. Возвращает id записи или null.
 */
function directus_create_lead(array $lead): ?string
{
    $res = directus_request('POST', '/items/leads', [
        'name'            => $lead['name'],
        'contact'         => $lead['contact'],
        'contact_type'    => $lead['contact_type'],
        'subscription'    => $lead['subscription'] !== '' ? (int)$lead['subscription'] : null,
        'duration'        => $lead['duration'] !== '' ? (int)$lead['duration'] : null,
        'utm_source'      => $lead['utm_source'],
        'utm_medium'      => $lead['utm_medium'],
        'utm_campaign'    => $lead['utm_campaign'],
        'page_url'        => $lead['page_url'],
        'consent'         => true,
        'ip'              => $lead['ip'],
        'user_agent'      => $lead['user_agent'],
        'referer'         => $lead['referer'],
        'created_at'      => $lead['created_at'],
        'date_created'    => $lead['created_iso'] ?? date('c'),
        'delivery'        => $lead['delivery'],
    ]);
    if ($res === null || !isset($res['data']['id'])) {
        return null;
    }
    return (string)$res['data']['id'];
}

/**
 * Проверяет, не отправлял ли этот контакт заявку за последнюю минуту.
 * Если Directus недоступен — возвращает false (не блокируем форму).
 */
function directus_recent_contact(string $contact): bool
{
    $query = http_build_query([
        'filter[contact][_eq]'    => $contact,
        'sort'                    => '-date_created',
        'limit'                   => 1,
    ]);
    $res = directus_request('GET', '/items/leads?' . $query);
    if ($res === null || !isset($res['data'][0]['date_created'])) {
        return false;
    }
    $createdAt = strtotime((string)$res['data'][0]['date_created']);
    return $createdAt !== false && $createdAt > time() - 60;
}

/* ------------------------------------------------------------------ *
 *  Настройки сайта (Directus → коллекция settings)
 * ------------------------------------------------------------------ */

/**
 * Значения настроек: defaults из $SETTINGS_DEFAULTS, перекрытые записью
 * из Directus. Кеш в data/settings.json на 10 минут; при недоступном
 * Directus используется устаревший кеш, а при его отсутствии — только
 * defaults (страница рендерится с плейсхолдерами, без ошибок).
 *
 * @return array<string, ?string>
 */
function settings_values(): array
{
    static $values = null;
    if ($values !== null) {
        return $values;
    }
    $values = $GLOBALS['SETTINGS_DEFAULTS'];

    $file  = SITE_ROOT . '/data/settings.json';
    $cache = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;

    if (is_array($cache)
        && is_array($cache['values'] ?? null)
        && (int)($cache['expires_at'] ?? 0) > time()) {
        return $values = array_merge($GLOBALS['SETTINGS_DEFAULTS'], $cache['values']);
    }

    $res  = directus_request('GET', '/items/settings?limit=1&fields=*');
    $item = is_array($res) ? ($res['data'][0] ?? null) : null;
    if (is_array($item)) {
        $values  = array_merge($GLOBALS['SETTINGS_DEFAULTS'], array_intersect_key($item, $GLOBALS['SETTINGS_DEFAULTS']));
        $expires = time() + 600;
    } else {
        // Directus недоступен: пробуем снова через минуту, чтобы не долбить API.
        $expires = time() + 60;
    }
    if (ensure_data_dir()) {
        @file_put_contents($file, json_encode(['values' => $values, 'expires_at' => $expires]), LOCK_EX);
    }
    return $values;
}

/**
 * Значение настройки или null, если оно не заполнено (ни в админке, ни по
 * умолчанию). Пустая строка в админке приравнивается к «не заполнено».
 */
function setting(string $key): ?string
{
    $value = settings_values()[$key] ?? null;
    if ($value === null) {
        return null;
    }
    $value = trim((string)$value);
    return $value === '' ? null : $value;
}

/* ------------------------------------------------------------------ *
 *  Тренеры — редактируются в админке: Directus → коллекция teachers.
 *  Если Directus недоступен — резервные значения $TEACHERS_DEFAULTS ниже;
 *  если коллекция пуста — раздел остаётся без карточек. Кеш значений:
 *  data/teachers.json (10 минут).
 * ------------------------------------------------------------------ */
$GLOBALS['TEACHERS_DEFAULTS'] = [
    [
        'first_name'   => 'Анна',
        'last_name'    => '',
        'experience'   => null,
        'min_age'      => null,
        'rank'         => '',
        'quote'        => 'А что, если попробовать иначе?',
        'achievements' => '',
        'photo'        => '',
    ],
    [
        'first_name'   => 'Михаил',
        'last_name'    => '',
        'experience'   => null,
        'min_age'      => null,
        'rank'         => '',
        'quote'        => 'Самый интересный ход ты найдёшь сам.',
        'achievements' => '',
        'photo'        => '',
    ],
    [
        'first_name'   => 'Елена',
        'last_name'    => '',
        'experience'   => null,
        'min_age'      => null,
        'rank'         => '',
        'quote'        => 'Каждая партия — маленькое открытие.',
        'achievements' => '',
        'photo'        => '',
    ],
];

/**
 * Нормализация записи коллекции teachers: текстовые поля — обрезанные строки;
 * experience/min_age — целое число или null; achievements (текст по одному
 * достижению в строке) — массив строк.
 *
 * @param array<string, mixed> $item
 * @return array<string, mixed>
 */
function teacher_normalize(array $item): array
{
    $text = static fn(string $key): string => trim((string)($item[$key] ?? ''));
    $intOrNull = static function (string $key) use ($item): ?int {
        $raw = $item[$key] ?? null;
        if ($raw === null || $raw === '' || !is_numeric($raw)) {
            return null;
        }
        return (int)$raw;
    };

    // Флаг /u обязателен: без него \R в PCRE совпадает с сырым байтом 0x85 (NEL)
    // и рвёт многобайтовые символы UTF-8 (например «х» = D1 85).
    $achText = $text('achievements');
    $lines = preg_split('/\R/u', $achText);
    if ($lines === false) {
        $lines = preg_split("/\r\n|\r|\n/", $achText) ?: [];
    }

    $achievements = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line !== '') {
            $achievements[] = $line;
        }
    }

    return [
        'id'           => (string)($item['id'] ?? ''),
        'first_name'   => $text('first_name'),
        'last_name'    => $text('last_name'),
        'experience'   => $intOrNull('experience'),
        'min_age'      => $intOrNull('min_age'),
        'rank'         => $text('rank'),
        'quote'        => $text('quote'),
        'achievements' => $achievements,
        'photo'        => $text('photo'),
    ];
}

/**
 * Нормализация списка тренеров; записям без id (резервные $TEACHERS_DEFAULTS)
 * назначаются стабильные ключи default-N — они используются как keys в
 * JSON-острове и data-атрибутах карточек.
 *
 * @param list<array<string, mixed>> $items
 * @return list<array<string, mixed>>
 */
function teachers_finalize(array $items): array
{
    $result = [];
    foreach (array_values($items) as $index => $item) {
        $teacher = teacher_normalize($item);
        if ($teacher['id'] === '') {
            $teacher['id'] = 'default-' . ($index + 1);
        }
        $result[] = $teacher;
    }
    return $result;
}

/**
 * Список тренеров для вывода: Directus → коллекция teachers, отсортированный
 * по sort, только активные. Кеш data/teachers.json на 10 минут; при
 * недоступном Directus — устаревший кеш или $TEACHERS_DEFAULTS (страница не
 * ломается); при доступном, но пустом списке — пустой массив.
 *
 * @return list<array<string, mixed>>
 */
function teachers_list(): array
{
    static $teachers = null;
    if ($teachers !== null) {
        return $teachers;
    }

    $file  = SITE_ROOT . '/data/teachers.json';
    $cache = is_file($file) ? json_decode((string)file_get_contents($file), true) : null;

    if (is_array($cache) && (int)($cache['expires_at'] ?? 0) > time() && array_key_exists('items', $cache)) {
        $items = $cache['items'];
        if ($items === null) {
            // В момент кеширования Directus был недоступен: показываем defaults.
            return $teachers = teachers_finalize($GLOBALS['TEACHERS_DEFAULTS']);
        }
        if (is_array($items)) {
            return $teachers = teachers_finalize($items);
        }
    }

    $res = directus_request('GET', '/items/teachers?sort=sort&limit=50&filter[active][_eq]=true&fields=*');

    if (is_array($res) && is_array($res['data'] ?? null)) {
        $items = $res['data'];
        $ttl   = 600;
    } else {
        // Directus недоступен: пробуем снова через минуту, показываем defaults.
        $items = null;
        $ttl   = 60;
    }

    if (ensure_data_dir()) {
        @file_put_contents($file, json_encode(['items' => $items, 'expires_at' => time() + $ttl]), LOCK_EX);
    }

    return $teachers = teachers_finalize($items ?? $GLOBALS['TEACHERS_DEFAULTS']);
}

/** Полное имя тренера для карточки и диалога. Пустая фамилия — плейсхолдер. */
function teacher_display_name(array $teacher): string
{
    $first = trim((string)($teacher['first_name'] ?? ''));
    $last  = trim((string)($teacher['last_name'] ?? ''));

    if ($first === '' && $last === '') {
        return 'Тренер';
    }
    return $last === '' ? $first . ' [[фамилия]]' : $first . ' ' . $last;
}

/** Склонение слова «год»: 1 год, 2 года, 5 лет, 11 лет. */
function years_word(int $years): string
{
    $n  = abs($years) % 100;
    $n1 = $n % 10;
    if ($n >= 11 && $n <= 19) {
        return 'лет';
    }
    if ($n1 === 1) {
        return 'год';
    }
    if ($n1 >= 2 && $n1 <= 4) {
        return 'года';
    }
    return 'лет';
}

/** Факты тренера для карточки: [["Стаж", "5 лет"], ["Разряд", "КМС"], ["Ученики", "от 5 лет"]]. */
function teacher_card_facts(array $teacher): array
{
    $facts = [];
    $experience = $teacher['experience'] ?? null;
    if ($experience !== null && $experience > 0) {
        $facts[] = ['Стаж', $experience . ' ' . years_word($experience)];
    }
    $rank = trim((string)($teacher['rank'] ?? ''));
    if ($rank !== '') {
        $facts[] = ['Разряд', $rank];
    }
    $minAge = $teacher['min_age'] ?? null;
    if ($minAge !== null && $minAge > 0) {
        $facts[] = ['Ученики', $minAge === 1 ? 'от 1 года' : 'от ' . $minAge . ' лет'];
    }
    return $facts;
}

/** URL фото тренера через прокси сайта (photo.php) или null, если фото нет. */
function teacher_photo_url(array $teacher): ?string
{
    $photo = trim((string)($teacher['photo'] ?? ''));
    return $photo === '' ? null : '/photo.php?f=' . rawurlencode($photo);
}

/* ------------------------------------------------------------------ *
 *  Уведомления
 * ------------------------------------------------------------------ */
function lead_message(array $lead): string
{
    $rows = [
        '♞ Новая заявка с сайта Castling',
        '',
        'Имя: ' . $lead['name'],
        'Контакт: ' . $lead['contact'],
    ];
    if (!empty($lead['subscription'])) {
        $rows[] = 'Выбран абонемент: ' . subscription_lesson_word((int)$lead['subscription'])
            . ' по ' . (int)$lead['duration'] . ' минут';
    }
    $utm = array_filter([
        'source'   => $lead['utm_source'] ?? '',
        'medium'   => $lead['utm_medium'] ?? '',
        'campaign' => $lead['utm_campaign'] ?? '',
    ]);
    if ($utm !== []) {
        $rows[] = 'UTM: ' . implode(', ', $utm);
    }
    if (!empty($lead['page_url'])) {
        $rows[] = 'Страница: ' . $lead['page_url'];
    }
    $rows[] = '';
    $rows[] = 'Дата: ' . $lead['created_at'];
    $rows[] = 'IP: ' . $lead['ip'];
    return implode("\n", $rows);
}

/** «4 урока» / «8 уроков» — склонение по правилу плана (шаг 9.5). */
function subscription_lesson_word(int $lessons): string
{
    return $lessons === 4 ? $lessons . ' урока' : $lessons . ' уроков';
}

/** @return array{ok: bool, error: string} */
function telegram_send(string $text): array
{
    $token = cfg('bot_token');
    $chat  = cfg('chat_id');
    if ($token === '' || $chat === '') {
        return ['ok' => false, 'error' => 'not_configured'];
    }
    $url  = "https://api.telegram.org/bot{$token}/sendMessage";
    $body = http_build_query([
        'chat_id'                  => $chat,
        'text'                     => $text,
        'disable_web_page_preview' => 'true',
    ]);

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 12,
        ]);
        $response = curl_exec($ch);
        $code     = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $ctx      = stream_context_create(['http' => [
            'method'        => 'POST',
            'header'        => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content'       => $body,
            'timeout'       => 12,
            'ignore_errors' => true,
        ]]);
        $response = @file_get_contents($url, false, $ctx);
        $code     = 0;
    }

    if ($response === false) {
        return ['ok' => false, 'error' => 'network'];
    }
    $data = json_decode((string)$response, true);
    if ($code !== 200 || empty($data['ok'])) {
        return ['ok' => false, 'error' => 'telegram: ' . ($data['description'] ?? 'unknown')];
    }
    return ['ok' => true, 'error' => ''];
}

function mail_send(array $lead): bool
{
    $to = cfg('mail_to');
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !function_exists('mail')) {
        return false;
    }

    $from = cfg('mail_from');
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        $host = (string)(parse_url(cfg('app_url'), PHP_URL_HOST) ?: 'castling.online');
        $host = (string)preg_replace('/^www\./i', '', $host);
        $from = 'no-reply@' . $host;
    }
    if (!filter_var($from, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    $subject = '=?UTF-8?B?' . base64_encode('Новая заявка с сайта Castling') . '?=';
    $body    = lead_message($lead);
    $headers = [
        'From: Castling <' . $from . '>',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'MIME-Version: 1.0',
        'X-Mailer: castling-site',
    ];
    if (filter_var(cfg('contact_email'), FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . cfg('contact_email');
    }
    return @mail($to, $subject, $body, implode("\r\n", $headers));
}

/* ------------------------------------------------------------------ *
 *  Мини-шаблонизатор для служебных страниц
 * ------------------------------------------------------------------ */
function render_head(string $title, string $description = '', bool $index = false): void
{
    $GLOBALS['PAGE'] = [
        'title'       => $title,
        'description' => $description,
        'keywords'    => '',
        'canonical'   => '',
        'index'       => $index,
    ];
    require SITE_ROOT . '/partials/head.php';
}
