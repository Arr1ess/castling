# Castling — сайт онлайн-школы шахмат

Сайт написан на PHP без сторонних PHP-библиотек. Заявки с формы хранятся в **Directus** (headless CMS) поверх **PostgreSQL**. Локальная окружение поднимается через Docker Compose и приближена к боевому серверу (cooper): nginx 1.30.7 + PHP-FPM 8.3.

Старая файловая админка (`admin.php`) и хранение заявок в `data/leads.php` удалены — единственная админка теперь Directus.

**Цены абонементов** (с 18.12.2026) хранятся не в Directus, а в матрице `$PRICES` в `config.php`:
ключ — длительность урока (25/55 минут), вложенный ключ — число уроков (4/8/12/16),
значение — итоговая цена в рублях или `null` (карточка с `null` не публикуется).
Базовая цена урока: 25 мин — 1 000 ₽, 55 мин — 2 000 ₽; за опт −50 ₽ за урок
на каждой следующей ступени (25 мин: 1000/950/900/850 ₽ за урок).
Срок действия абонемента вычисляется из темпа занятий (`$LESSONS_PER_MONTH`,
4 занятия в месяц): 4 урока — 1 месяц, 8 уроков — 2 месяца, 12 уроков — 3 месяца,
16 уроков — 4 месяца. Отдельного поля для срока действия нет.
Блок абонементов на странице — табы по числу уроков; в каждой табе карточки
обеих длительностей (25 и 55 минут) видны сразу.
Коллекция `prices` в Directus осталась, но сайтом больше не читается.

**Тексты сайта** (пробный урок, платформа, правила, отзывы, имена тренеров и т.д.)
правятся без программиста: Directus → коллекция `settings` (одна запись). Пустое поле =
плейсхолдер `[[ИМЯ]]` или скрытый блок на странице. Подробнее — в разделе «Админка Directus».

## Быстрый старт

Требования: Docker с Docker Compose v2.

```bash
# 1. Конфигурация
cp .env.example .env
#    Заполните минимум: POSTGRES_PASSWORD, DIRECTUS_SECRET,
#    DIRECTUS_ADMIN_EMAIL, DIRECTUS_ADMIN_PASSWORD.
#    Секреты удобно генерировать: openssl rand -hex 32

# 2. Поднять стек (nginx :8080, Directus :8055, PostgreSQL)
docker compose up -d

# 3. Первичная настройка Directus (идемпотентна, можно повторять)
docker compose run --rm directus-setup
```

После этого:

- сайт — http://localhost:8080
- админка Directus — http://localhost:8055 (вход: `DIRECTUS_ADMIN_EMAIL` / `DIRECTUS_ADMIN_PASSWORD` из `.env`)

`directus-setup` создаёт коллекции `leads`, `prices` и `settings` (с первой записью текстов),
заполняет начальные цены
(trial=0, individual=1500, group=900), политику `Castling site`, роль `site`,
пользователя `site-api` и сохраняет его учётные данные в
`data/directus-api-credentials.json` (этот файл читает сайт, если
`DIRECTUS_EMAIL`/`DIRECTUS_PASSWORD` в `.env` пусты).

## Настройка (.env)

| Переменная | Назначение |
|---|---|
| `APP_URL` | URL сайта (canonical, sitemap). На проде: `https://castling.online` |
| `CONTACT_EMAIL`, `CONTACT_PHONE`, `TELEGRAM_URL` | Контакты на сайте; пустые скрываются |
| `LEGAL_NAME`, `LEGAL_DETAILS` | Данные оператора для политики ПДн |
| `FORM_SECRET` | Длинная случайная строка — подпись anti-replay токенов формы |
| `BOT_TOKEN`, `CHAT_ID` | Уведомления о заявках в Telegram (опционально) |
| `MAIL_TO`, `MAIL_FROM` | E-mail-дубль заявок (опционально) |
| `GOOGLE_VERIFICATION`, `YANDEX_VERIFICATION` | Коды подтверждения SEO |
| `DIRECTUS_URL` | Адрес API Directus (в docker-сети: `http://directus:8055`) |
| `DIRECTUS_EMAIL`, `DIRECTUS_PASSWORD` | Учётные данные site-api; пусто = брать из `data/directus-api-credentials.json` |
| `OFFER_URL` | Ссылка на договор-оферту; пустая = ссылка скрыта на сайте |
| `POSTGRES_DB`, `POSTGRES_USER`, `POSTGRES_PASSWORD` | PostgreSQL для Directus |
| `DIRECTUS_SECRET` | Секрет Directus (длинная случайная строка) |
| `DIRECTUS_ADMIN_EMAIL`, `DIRECTUS_ADMIN_PASSWORD` | Первый администратор Directus |

`.env`, `data/` (кеш цен, токены, учётные данные site-api) и логи не попадают в git — см. `.gitignore`.

## Админка Directus

**Язык админки — русский.** Bootstrap (`directus-setup`) задаёт язык проекта:
`directus_settings.default_language` = `ru-RU` — русскую локаль поставляет сам Directus 12.7,
дополнительные пакеты не нужны. Личное переопределение — в профиле пользователя
(`directus_users.language`, пусто = язык проекта); в интерфейсе это профиль пользователя
и Settings → Project Settings → Default language. Русские подсказки полей заданы bootstrap'ом
через `meta.note` у полей коллекций `settings`, `teachers`, `leads`, `prices` — видны
в админке под названиями полей. Технические имена полей остаются английскими: на них
ссылаются код сайта и bootstrap.

**Коллекция `settings` — тексты сайта.** Одна запись с текстовыми полями, которые
выводятся на главной: `trial_duration`, `platform`, `reschedule_rule` (заполнены),
а также ожидающие данных владельца: `payment_methods`,
`report_frequency`, `response_time`, `response_schedule`, `refund_rule`,
`safety_rules`, `result_level_1`, `review_1_text`/`review_1_author`…`review_3_text`/`review_3_author`.
Пустое поле = плейсхолдер `[[ИМЯ]]` (или скрытый блок: отзывы, безопасность,
строки под карточками цен). Значения кешируются сайтом в `data/settings.json` на 10 минут —
после правки в админке обновление на странице появится не сразу. Значения по умолчанию
зашиты в `$SETTINGS_DEFAULTS` в `config.php` и работают, даже если Directus недоступен.
Срок действия абонемента здесь не правится — он вычисляется из темпа
`$LESSONS_PER_MONTH` (4 занятия в месяц), см. блок про цены выше.
Контакты (телефон, Telegram, e-mail) и реквизиты юрлица настраиваются через `.env`, не здесь.

**Коллекция `teachers` — тренеры.** Одна запись = один тренер (количество динамическое):
`first_name`/`last_name` (пустая фамилия = плейсхолдер `[[фамилия]]`), `experience` (стаж
работы в годах, число), `min_age` (возраст учеников: от скольки лет, число), `rank` (разряд,
например КМС), `quote` (цитата), `achievements` (достижения — по одному в строке),
`photo` (портрет на карточке; браузер получает его через прокси `photo.php`, а не напрямую
из Directus; без фото — инициалы на пастельном фоне), `sort` (порядок вывода) и `active`
(показывать на сайте). Карточка тренера выводится **слайдером** и на ПК, и на мобильном
(стрелки, точки, свайп; без JavaScript трек остаётся обычным скролл-контейнером); все данные
рендерятся сервером, отдельного диалога профиля больше нет. Если Directus недоступен —
резервные данные `$TEACHERS_DEFAULTS` в `config.php`. Кеш — `data/teachers.json` на 10 минут.

**Коллекция `prices` — легаси.** Раньше из неё сайтом читались тарифы (trial/individual/group).
С 18.12.2026 цены абонементов живут в `$PRICES` в `config.php` (25/55 минут × 4/8/12/16 уроков),
а Directus их не читает. Коллекция оставлена для совместимости со старыми записями.

**Коллекция `leads` — заявки с формы:** имя, контакт (телефон/Telegram), тип, выбранный
абонемент (`subscription` — 4/8/12/16) и его длительность (`duration` — 25/55), UTM-метки
(`utm_source`/`utm_medium`/`utm_campaign`), адрес страницы (`page_url`), согласие на обработку
ПДн (`consent`), IP, User-Agent, Referer, дата (`created_at` — человекочитаемая, `date_created` —
timestamp для сортировки) и `delivery` (JSON-статусы доставки в Telegram/e-mail: `sent`/`skipped`/ошибка).
Форма собирает только имя, контакт и согласие — все остальные детали менеджер обсуждает при контакте.
Поля `plan`/`package`, а также `audience`/`age`/`level`/`city`/`convenient_time`/`duration_pref`
сохранены только для старых записей — новые заявки их не заполняют.

**Пользователь `site-api`** (роль `site`, политика `Castling site`) — им сайт пишет заявки и читает настройки (`settings`), тренеров (`teachers`) и файлы (`directus_files`, для прокси фото `photo.php`). В лицензионном ядре Directus 12 поэлементные разрешения на поля недоступны (`custom_permission_rules_enabled=false`), поэтому доступ выдан на все поля коллекций `leads`, `prices`, `settings`, `teachers` и `directus_files`; учётная запись используется только серверной стороной сайта и в браузеры не передаётся. Если файл `data/directus-api-credentials.json` утерян — повторный запуск `directus-setup` сбросит пароль site-api и перезапишет файл.

## Как это работает

- **Заявки.** `send.php`: honeypot → подпись `ts`/`sig` → валидация полей → rate limit (5 заявок/10 мин с IP) → проверка дубля (тот же контакт за 60 секунд — `GET /items/leads` с фильтром по contact) → уведомления (Telegram/e-mail, если настроены) → `POST /items/leads`. Без JavaScript форма отправляется обычным POST и получает редирект на `/thanks.php?sent=1`.
- **Токены.** Static tokens в Directus 12 удалены: сайт входит через `POST /auth/login` (access 15 мин / refresh 7 дней), кешит пару токенов в `data/directus-token.json` и продлевает через `/auth/refresh`, при неудаче логинится заново.
- **Цены.** Матрица `$PRICES` в `config.php` (25/55 минут × 4/8/12/16 уроков) — единственный источник. Блок абонементов — табы по числу уроков (4/8/12/16): в каждой табе карточки обеих длительностей видны сразу; все карточки рендерятся сервером, `app.js` только переключает табы (без JavaScript видны все панели). Цена за урок считается автоматически: итоговая цена ÷ число уроков, округление до рубля. Срок действия — из темпа `$LESSONS_PER_MONTH` (4 занятия в месяц), округление до месяца вверх. Карточка с ценой `null` не публикуется. Карточка пробного урока скрыта по просьбе владельца (разметка сохранена в `partials/body.php`).
- **Настройки.** Тексты из коллекции `settings` подставляются через `setting('ключ')` в `config.php`; кеш `data/settings.json` на 10 минут, при недоступном Directus — устаревший кеш или значения по умолчанию из `$SETTINGS_DEFAULTS` (страница не ломается).
- **Если Directus недоступен**, форма возвращает ошибку 500 — заявка не теряется молча.

## Локальное окружение (Docker)

| Сервис | Образ | Порт |
|---|---|---|
| nginx | `nginx:1.30.7-alpine` (как на cooper) | 8080 → 80 |
| php | `php:8.3-fpm-alpine` | — (fastcgi) |
| postgres | `postgres:16-alpine` | — (том `pgdata`) |
| directus | `directus/directus:12.7.0` | 8055 |
| directus-setup | `curlimages/curl` (одноразовый) | — |

Конфигурация nginx (`docker/nginx/default.conf`) зеркалирует `.htaccess`: 404 для `/data` и `/partials`, `sitemap.xml` → `sitemap.php`, 301 для прямых запросов `index.php`/`index.html`, security-заголовки (`docker/nginx/security-headers.conf`), кеширование статики, `error_page 404 → /404.php`.

Полезные команды:

```bash
docker compose up -d          # поднять всё
docker compose down           # остановить (данные в томах сохранятся)
docker compose logs -f directus
docker compose run --rm directus-setup   # повторить настройку Directus
docker compose exec php php -l /var/www/html/config.php   # проверка синтаксиса PHP
```

## Публикация на боевом сервере (nginx + PHP-FPM)

1. Тот же стек: nginx 1.30.x + PHP-FPM 8.3 (`mbstring`) + PostgreSQL 16 + Directus 12.7.0 — можно тем же `docker compose`, изменив порты/домены.
2. В `.env` боевого окружения: `APP_URL=https://castling.online`, `DIRECTUS_URL` — реальный адрес API Directus, надёжные пароли и секреты.
3. NGINX: server-блок из `docker/nginx/default.conf` (слушать 443 с сертификатом); редиректы HTTPS и `www` → основной домен, которые на Apache давал `.htaccess`, в nginx оформляются отдельным server-блоком.
4. Запустить `docker compose run --rm directus-setup` (или вручную повторяющие его шаги) на боевом Directus.
5. Файл `.htaccess` оставлен в репозитории для совместимости со старым Apache-хостингом до полного переезда.

## Особенности API Directus 12 (важно при доработках)

- Вход: `POST /auth/login` (не `/auth/authenticate`), статические токены удалены.
- Тело `POST/PUT /items/{collection}` — «сырое» (массив или объект), **без** обёртки `{"data": ...}`; ответ, наоборот, приходит в обёртке `data`.
- Массовое обновление `PATCH /items/{collection}` (по ключам) — наоборот, требует обёртку:
  `{"keys": [...], "data": {...}}`; без `data` сервер отвечает 400 «"data" is required».
- `DELETE /items/{collection}` принимает тело `{keys: [...]}` или `{query: {...}}` — без фильтров запрещено.
- Фильтры: работает `filter[field][_eq]`; устаревший `filter[field][equals]` в 12.7.0 ломается (parser трактует `equals` как имя поля → 403).
- Создание коллекции с полями — один `POST /collections` с `schema` + `fields`. Поле типа `json` обязательно должно иметь объект `meta` (иначе 400 из-за бага с флагом `cast-json`).
- Полям `date_created`/`date_updated` нет автозаполнения — значение должно передаваться явно.
- Права принадлежат политикам (`/policies` + `/permissions`), роль связывается с политикой через `/access`; в core-лицензии доступны только разрешения без ограничения полей (`fields: ["*"]`).

## Проверка формы

- Отправьте заявку с корректным телефоном или Telegram (`@username`).
- Убедитесь, что появилось подтверждение, а запись появилась в Directus → `leads`.
- Проверьте неверный контакт, повторную отправку (дубль за минуту отклоняется) и обычную отправку формы с отключённым JavaScript (редирект на `/thanks.php?sent=1`).
- Если Telegram и почта не настроены, заявка всё равно сохраняется, а в поле `delivery` каналы отмечаются как `skipped`.

## SEO

Что уже настроено:

- уникальные `title` и `description` на каждой странице, `canonical`;
- `noindex` для страниц заявок (`thanks.php`) и ошибок (404);
- Open Graph и Twitter Cards, изображение превью `assets/og-cover.png` (1200×630);
- микроразметка schema.org: `EducationalOrganization`, `WebSite`, `WebPage`, `FAQPage`;
- `robots.txt` и динамический `sitemap.xml` (генерирует `sitemap.php`; правило internal rewrite — в `.htaccess` для Apache и в `docker/nginx/default.conf` для nginx).

Что нужно сделать при публикации:

1. Зарегистрировать сайт в [Яндекс.Вебмастере](https://webmaster.yandex.ru) и [Google Search Console](https://search.google.com/search-console).
2. Право владения подтверждают файлы в корне проекта:
   `yandex_17088db94b9411d6.html` и `google2fd7b44aa61c3f46.html`.
   Их нужно загрузить в корень сайта на сервере и **не удалять** — панели
   могут перепроверять владение. Правила веб-сервера им не мешают.
   Альтернатива — мета-теги: заполнить `YANDEX_VERIFICATION` / `GOOGLE_VERIFICATION`
   в `.env`, и нужные `<meta>` появятся в `<head>` автоматически.
3. В панели обеих систем добавить сайт и карту сайта `https://castling.online/sitemap.xml`.
4. Проверить карточку в Яндекс.Вебмастере («Безопасность и рекомендации») и отчёты Search Console после индексации.

Рекомендации по ускорению (Core Web Vitals):

- `assets/chess-scenes.png` (~840 КБ) и `assets/chess-mascots.png` (~465 КБ) — большие PNG-спрайты. Конвертация в WebP/AVIF или уменьшение заметно ускорит загрузку главной (hero-изображение — главный LCP-элемент).
- Шрифты Manrope и Caveat подключены с Google Fonts с `display=swap`; при желании их можно захостить локально, убрав внешние запросы.