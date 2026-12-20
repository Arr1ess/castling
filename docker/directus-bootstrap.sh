#!/bin/sh
# Идемпотентная настройка Directus 12 для сайта Castling.
#
# Создаёт (только если чего-то ещё нет):
#   - первого администратора (если setup ещё не пройден);
#   - коллекции "leads" (заявки с формы), "prices" (тарифы, легаси),
#     "settings" (тексты сайта) и "teachers" (профили тренеров);
#   - начальные цены в "prices": trial=0, individual=1500, group=900;
#   - политику "Castling site" с разрешениями:
#       leads          — create, read;
#       prices         — read;
#       settings       — read;
#       teachers       — read;
#       directus_files — read (фото тренеров отдаёт прокси photo.php).
#     В ядре Directus 12 (без лицензии) поля ограничивать нельзя
#     (custom_permission_rules_enabled=false), поэтому fields=["*"]:
#     доступ site-api только на серверной стороне, это приемлемо.
#   - роль "site", привязанную к политике, и пользователя site-api;
#   - учётные данные пользователя site-api -> /site/data/directus-api-credentials.json
#     (сайт читает их, если DIRECTUS_EMAIL/DIRECTUS_PASSWORD в .env пусты).
#
# Также (идемпотентно):
#   - язык интерфейса админки — русский: directus_settings.default_language=ru-RU
#     (переопределение для отдельного пользователя — поле language в его профиле);
#   - русские подсказки (meta.note) у полей коллекций сайта — видны в админке
#     под названиями полей; технические имена полей остаются английскими,
#     на них ссылается код сайта.
#
# Запуск: docker compose run --rm directus-setup
set -u

API="${DIRECTUS_URL:-http://directus:8055}"
ADMIN_EMAIL="${ADMIN_EMAIL:?ADMIN_EMAIL is not set}"
ADMIN_PASSWORD="${ADMIN_PASSWORD:?ADMIN_PASSWORD is not set}"
SITE_EMAIL="site-api@castling.online"
SITE_EMAIL_URL=$(printf '%s' "$SITE_EMAIL" | sed 's/@/%40/g')
CRED_FILE="/site/data/directus-api-credentials.json"

RESP_BODY=""
RESP_CODE=""

log() { echo "[bootstrap] $*"; }

fail() {
    log "ERROR: $*"
    log "Directus response: $RESP_BODY"
    exit 1
}

ok() {
    case "$RESP_CODE" in
        200|201|204) return 0 ;;
        *) return 1 ;;
    esac
}

req() { # req METHOD PATH [TOKEN] [JSON_FILE]
    _m=$1; _p=$2; _t=${3:-}; _b=${4:-}
    if [ -n "$_t" ]; then
        _auth_hdr="Authorization: Bearer $_t"
    else
        _auth_hdr="Accept: application/json"
    fi
    if [ -n "$_b" ]; then
        RESP_CODE=$(curl -sg -o /tmp/resp.json -w '%{http_code}' -X "$_m" "$API$_p" \
            -H "$_auth_hdr" -H 'Content-Type: application/json' --data-binary @"$_b")
    else
        RESP_CODE=$(curl -sg -o /tmp/resp.json -w '%{http_code}' -X "$_m" "$API$_p" -H "$_auth_hdr")
    fi
    RESP_BODY=$(cat /tmp/resp.json)
}

json_body() { # json_body JSON_STRING -> файл /tmp/body.json
    printf '%s' "$1" > /tmp/body.json
    echo /tmp/body.json
}

json_str() { # json_str KEY -> первое строковое значение KEY в ответе
    printf '%s' "$RESP_BODY" | sed -n "s/.*\"$1\":\"\\([^\"]*\\)\".*/\\1/p" | head -n 1
}

# --- Ждём доступности Directus ---
i=0
while [ "$i" -lt 90 ]; do
    req GET /server/ping
    [ "$RESP_CODE" = "200" ] && break
    i=$((i + 1))
    sleep 2
done
[ "$RESP_CODE" = "200" ] || fail "Directus не отвечает на $API"
log "Directus доступен"

# --- Первый запуск: создаём администратора через /server/setup ---
_b=$(json_body "{\"admin\":{\"email\":\"$ADMIN_EMAIL\",\"password\":\"$ADMIN_PASSWORD\",\"first_name\":\"Admin\",\"last_name\":\"User\"}}")
req POST /server/setup "" "$_b"
case "$RESP_CODE" in
    200|201|204) log "администратор создан" ;;
    403)         log "администратор уже существует" ;;
    *)           fail "не удалось создать администратора ($RESP_CODE)" ;;
esac

# --- Вход под администратором (с повторами: сразу после setup возможна задержка) ---
ADMIN_TOKEN=""
i=0
while [ "$i" -lt 30 ]; do
    _b=$(json_body "{\"email\":\"$ADMIN_EMAIL\",\"password\":\"$ADMIN_PASSWORD\"}")
    req POST /auth/login "" "$_b"
    if ok; then
        ADMIN_TOKEN=$(json_str access_token)
        [ -n "$ADMIN_TOKEN" ] && break
    fi
    i=$((i + 1))
    sleep 2
done
[ -n "$ADMIN_TOKEN" ] || fail "не удалось войти как $ADMIN_EMAIL"
log "вход администратора выполнен"

# --- Язык интерфейса админки: русский ---
# Directus 12 поставляет ru-локаль в составе релиза; язык выбирается настройкой
# проекта (directus_settings.default_language) и переопределяется в профиле
# пользователя (directus_users.language, пусто = языку проекта).
req GET /settings "$ADMIN_TOKEN"
ok || fail "не удалось прочитать настройки Directus"
CUR_LANG=$(json_str default_language)
if [ "$CUR_LANG" = "ru-RU" ]; then
    log "default_language: уже ru-RU"
else
    _b=$(json_body '{"default_language":"ru-RU"}')
    req PATCH /settings "$ADMIN_TOKEN" "$_b"
    ok || fail "не удалось установить язык интерфейса ru-RU"
    log "default_language: ${CUR_LANG:-пусто} -> ru-RU"
fi

# --- Вспомогательные функции ---
has_data() { # has_data -> 0, если в ответе есть непустой массив data
    case "$RESP_BODY" in
        *'"data":[{'*) return 0 ;;
        *) return 1 ;;
    esac
}

ensure_field() { # ensure_field COLLECTION FIELD_NAME FIELD_JSON
    req GET "/fields/$1/$2" "$ADMIN_TOKEN"
    if ok; then
        log "field $1.$2: уже существует"
        return 0
    fi
    _b=$(json_body "$3")
    req POST "/fields/$1" "$ADMIN_TOKEN" "$_b"
    ok || fail "не удалось создать поле $1.$2"
    log "field $1.$2: создано"
}

# Русская подсказка поля (meta.note): Directus мержит meta при PATCH, поэтому
# достаточно передать только note. Текст подсказки не должен содержать ".
set_field_note() { # set_field_note COLLECTION FIELD NOTE
    req GET "/fields/$1/$2" "$ADMIN_TOKEN"
    ok || { log "field $1.$2: поля нет — подсказка пропущена"; return 0; }
    _b=$(json_body "{\"meta\":{\"note\":\"$3\"}}")
    req PATCH "/fields/$1/$2" "$ADMIN_TOKEN" "$_b"
    ok || fail "не удалось установить подсказку поля $1.$2"
    # Directus на неизвестные ключи тела отвечает 200 без изменений — проверяем факт сохранения.
    req GET "/fields/$1/$2" "$ADMIN_TOKEN"
    printf '%s' "$RESP_BODY" | grep -qF "\"note\":\"$3\"" || fail "подсказка поля $1.$2 не сохранилась"
    log "field $1.$2: подсказка установлена"
}

# В Directus 12 коллекция создаётся одним POST /collections c schema + fields.
# GET /fields/{collection} успешен только если таблица существует, поэтому
# функция заодно чинит битые мета-записи без таблицы (остатки старых версий).
ensure_collection() { # ensure_collection NAME FULL_COLLECTION_JSON
    req GET "/fields/$1" "$ADMIN_TOKEN"
    if ok; then
        log "collection $1: уже создана"
        return 0
    fi
    req DELETE "/collections/$1" "$ADMIN_TOKEN"
    _b=$(json_body "$2")
    req POST /collections "$ADMIN_TOKEN" "$_b"
    ok || fail "не удалось создать коллекцию $1"
    log "collection $1: создана с полями"
}

# --- Коллекция prices: тарифы ---
ensure_collection prices '{"collection":"prices","schema":{},"meta":{"icon":"local_offer","note":"Тарифы сайта"},"fields":[{"field":"key","type":"string","schema":{"is_nullable":false},"meta":{"interface":"input"}},{"field":"title","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"price","type":"integer","schema":{"is_nullable":false},"meta":{"interface":"input"}}]}'

req GET "/items/prices?limit=1" "$ADMIN_TOKEN"
ok || fail "не удалось прочитать prices"
if has_data; then
    log "prices: уже заполнены"
else
    _b=$(json_body '[{"key":"trial","title":"Пробный урок","price":0},{"key":"individual","title":"Индивидуальные занятия","price":1500},{"key":"group","title":"Мини-группа","price":900}]')
    req POST /items/prices "$ADMIN_TOKEN" "$_b"
    ok || fail "не удалось заполнить prices"
    log "prices: заполнены (trial=0, individual=1500, group=900)"
fi

set_field_note prices key 'Ключ тарифа. Легаси: сайтом не читается'
set_field_note prices title 'Название тарифа'
set_field_note prices price 'Цена в рублях'

# --- Коллекция leads: заявки с формы ---
# Поля plan/package, audience/age/level/city/convenient_time/duration_pref сохранены
# для старых записей; упрощённая форма (имя, контакт, согласие) их не заполняет.
ensure_collection leads '{"collection":"leads","schema":{},"meta":{"icon":"inbox","note":"Заявки с формы сайта"},"fields":[{"field":"name","type":"string","schema":{"is_nullable":false},"meta":{"interface":"input"}},{"field":"contact","type":"string","schema":{"is_nullable":false},"meta":{"interface":"input"}},{"field":"contact_type","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"audience","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"audience_label","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"age","type":"integer","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"level","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"city","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"convenient_time","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"duration_pref","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"subscription","type":"integer","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"duration","type":"integer","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"utm_source","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"utm_medium","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"utm_campaign","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"page_url","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"consent","type":"boolean","schema":{"is_nullable":true},"meta":{}},{"field":"plan","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"package","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"ip","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"user_agent","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"referer","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"created_at","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"date_created","type":"timestamp","schema":{"is_nullable":true}},{"field":"delivery","type":"json","schema":{"is_nullable":true},"meta":{}}]}'

# Поля новых заявок для уже созданной коллекции (идемпотентно).
ensure_field leads age '{"field":"age","type":"integer","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field leads level '{"field":"level","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field leads city '{"field":"city","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field leads convenient_time '{"field":"convenient_time","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field leads duration_pref '{"field":"duration_pref","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field leads subscription '{"field":"subscription","type":"integer","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field leads duration '{"field":"duration","type":"integer","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field leads utm_source '{"field":"utm_source","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field leads utm_medium '{"field":"utm_medium","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field leads utm_campaign '{"field":"utm_campaign","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field leads page_url '{"field":"page_url","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field leads consent '{"field":"consent","type":"boolean","schema":{"is_nullable":true},"meta":{}}'

set_field_note leads name 'Имя, указанное в форме заявки'
set_field_note leads contact 'Контакт: телефон или Telegram'
set_field_note leads contact_type 'Тип контакта: phone или telegram'
set_field_note leads subscription 'Выбранный абонемент: 4, 8, 12 или 16 уроков'
set_field_note leads duration 'Длительность урока: 25 или 55 минут'
set_field_note leads utm_source 'Метка рекламы: источник'
set_field_note leads utm_medium 'Метка рекламы: среда'
set_field_note leads utm_campaign 'Метка рекламы: кампания'
set_field_note leads page_url 'Страница сайта, с которой отправлена заявка'
set_field_note leads consent 'Согласие на обработку персональных данных'
set_field_note leads ip 'Служебное: IP-адрес отправителя'
set_field_note leads user_agent 'Служебное: строка User-Agent браузера'
set_field_note leads referer 'Служебное: страница-источник перехода'
set_field_note leads created_at 'Дата заявки в человекочитаемом виде'
set_field_note leads date_created 'Дата заявки для сортировки'
set_field_note leads delivery 'Статусы доставки уведомления в Telegram и e-mail'
set_field_note leads plan 'Легаси: старый тариф заявки'
set_field_note leads package 'Легаси: старый тариф заявки'
set_field_note leads audience 'Легаси: аудитория ученика'
set_field_note leads audience_label 'Легаси: подпись аудитории'
set_field_note leads age 'Легаси: возраст ученика'
set_field_note leads level 'Легаси: уровень ученика'
set_field_note leads city 'Легаси: город или часовой пояс'
set_field_note leads convenient_time 'Легаси: удобное время занятий'
set_field_note leads duration_pref 'Легаси: предпочтительная длительность урока'

# --- Коллекция settings: тексты сайта, правятся владельцем без программиста ---
# Пустое поле = на сайте остаётся плейсхолдер [[ИМЯ]] или скрытый блок.
ensure_collection settings '{"collection":"settings","schema":{},"meta":{"icon":"settings","note":"Тексты сайта"},"fields":[{"field":"trial_duration","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"platform","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"reschedule_rule","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"payment_methods","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"report_frequency","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"response_time","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"response_schedule","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"refund_rule","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"safety_rules","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"result_level_1","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"review_1_text","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"review_1_author","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"review_2_text","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"review_2_author","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"review_3_text","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"review_3_author","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}]}'

# Поля для уже созданной коллекции (идемпотентно).
ensure_field settings trial_duration '{"field":"trial_duration","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings platform '{"field":"platform","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings reschedule_rule '{"field":"reschedule_rule","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings payment_methods '{"field":"payment_methods","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings report_frequency '{"field":"report_frequency","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings response_time '{"field":"response_time","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings response_schedule '{"field":"response_schedule","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings refund_rule '{"field":"refund_rule","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings safety_rules '{"field":"safety_rules","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings result_level_1 '{"field":"result_level_1","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings review_1_text '{"field":"review_1_text","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings review_1_author '{"field":"review_1_author","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings review_2_text '{"field":"review_2_text","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings review_2_author '{"field":"review_2_author","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings review_3_text '{"field":"review_3_text","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field settings review_3_author '{"field":"review_3_author","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'

set_field_note settings trial_duration 'Длительность пробного урока (текст на сайте)'
set_field_note settings platform 'Платформа занятий, например Zoom'
set_field_note settings reschedule_rule 'Правило переноса занятия'
set_field_note settings payment_methods 'Способы оплаты; пусто — блок на сайте скрыт'
set_field_note settings report_frequency 'Частота отчётов о занятиях родителям'
set_field_note settings response_time 'За сколько времени менеджеры отвечают на заявку'
set_field_note settings response_schedule 'График работы менеджеров'
set_field_note settings refund_rule 'Условия возврата'
set_field_note settings safety_rules 'Правила безопасности онлайн-занятий'
set_field_note settings result_level_1 'Результат ученика после первого уровня занятий'
set_field_note settings review_1_text 'Текст первого отзыва; пусто — отзыв скрыт'
set_field_note settings review_1_author 'Автор первого отзыва'
set_field_note settings review_2_text 'Текст второго отзыва; пусто — отзыв скрыт'
set_field_note settings review_2_author 'Автор второго отзыва'
set_field_note settings review_3_text 'Текст третьего отзыва; пусто — отзыв скрыт'
set_field_note settings review_3_author 'Автор третьего отзыва'

# Первая запись с подтверждёнными владельцем значениями (если пуста).
req GET "/items/settings?limit=1" "$ADMIN_TOKEN"
ok || fail "не удалось прочитать settings"
if has_data; then
    log "settings: запись уже есть"
else
    _b=$(json_body '{"trial_duration":"25 минут","platform":"Zoom","reschedule_rule":"за сутки до начала"}')
    req POST /items/settings "$ADMIN_TOKEN" "$_b"
    ok || fail "не удалось создать запись settings"
    log "settings: запись с базовыми значениями создана"
fi

# --- Зачистка legacy-полей тренеров в settings ---
# Данные тренеров переехали в коллекцию teachers; единственное место правки —
# она. Поля удаляем, чтобы в админке не было двух источников (идемпотентно).
drop_field() { # drop_field COLLECTION FIELD_NAME
    req GET "/fields/$1/$2" "$ADMIN_TOKEN"
    if ok; then
        req DELETE "/fields/$1/$2" "$ADMIN_TOKEN"
        ok || fail "не удалось удалить поле $1.$2"
        log "field $1.$2: legacy-поле удалено"
    else
        log "field $1.$2: поля нет"
    fi
}

drop_field settings teacher_1_name
drop_field settings teacher_2_name
drop_field settings teacher_3_name
drop_field settings teacher_1_meta
drop_field settings teacher_2_meta
drop_field settings teacher_3_meta

# --- Коллекция teachers: профили тренеров ---
# photo — M2O-связь с directus_files (создаётся отдельным шагом ниже).
ensure_collection teachers '{"collection":"teachers","schema":{},"meta":{"icon":"face","note":"Профили тренеров"},"fields":[{"field":"sort","type":"integer","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"active","type":"boolean","schema":{"is_nullable":true},"meta":{"interface":"boolean"}},{"field":"first_name","type":"string","schema":{"is_nullable":false},"meta":{"interface":"input"}},{"field":"last_name","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"experience","type":"integer","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"min_age","type":"integer","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"rank","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"quote","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}},{"field":"achievements","type":"text","schema":{"is_nullable":true},"meta":{"interface":"textarea"}},{"field":"photo","type":"uuid","schema":{"is_nullable":true},"meta":{"interface":"file-image","special":["m2o"]}}]}'

# Поле photo и M2O-связь с directus_files для уже созданной коллекции.
ensure_field teachers photo '{"field":"photo","type":"uuid","schema":{"is_nullable":true},"meta":{"interface":"file-image","special":["m2o"]}}'

# Поля редизайна карточки тренера от 18.12.2026 (для уже созданной коллекции).
ensure_field teachers experience '{"field":"experience","type":"integer","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field teachers min_age '{"field":"min_age","type":"integer","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field teachers rank '{"field":"rank","type":"string","schema":{"is_nullable":true},"meta":{"interface":"input"}}'
ensure_field teachers achievements '{"field":"achievements","type":"text","schema":{"is_nullable":true},"meta":{"interface":"textarea"}}'

# Поля, убравшиеся в редизайне карточки (идемпотентно). Данные award и meta
# перенесены в achievements/rank/experience одноразовой миграцией ДО удаления.
drop_field teachers speciality
drop_field teachers card_line
drop_field teachers meta
drop_field teachers direction
drop_field teachers audience
drop_field teachers description
drop_field teachers award
drop_field teachers skills

req GET "/relations/teachers/photo" "$ADMIN_TOKEN"
if ok; then
    log "relation teachers.photo: уже существует"
else
    _b=$(json_body '{"collection":"teachers","field":"photo","related_collection":"directus_files","meta":{"sort_field":null,"one_field":null},"schema":{"on_delete":"SET NULL"}}')
    req POST /relations "$ADMIN_TOKEN" "$_b"
    ok || fail "не удалось создать relation teachers.photo"
    log "relation teachers.photo: создана"
fi

# Сид: три профиля-заготовки, если коллекция пуста; стаж, разряд, возраст и
# достижения заполнит владелец в админке (факты не выдумываем).
req GET "/items/teachers?limit=1" "$ADMIN_TOKEN"
ok || fail "не удалось прочитать teachers"
if has_data; then
    log "teachers: записи уже есть"
else
    _b=$(json_body '[{"sort":1,"active":true,"first_name":"Анна","quote":"А что, если попробовать иначе?"},{"sort":2,"active":true,"first_name":"Михаил","quote":"Самый интересный ход ты найдёшь сам."},{"sort":3,"active":true,"first_name":"Елена","quote":"Каждая партия — маленькое открытие."}]')
    req POST /items/teachers "$ADMIN_TOKEN" "$_b"
    ok || fail "не удалось заполнить teachers"
    log "teachers: три профиля созданы (Анна, Михаил, Елена)"
fi

set_field_note teachers sort 'Порядок вывода карточек тренеров на сайте'
set_field_note teachers active 'Показывать тренера на сайте'
set_field_note teachers first_name 'Имя тренера'
set_field_note teachers last_name 'Фамилия тренера; пусто — на сайте плейсхолдер'
set_field_note teachers experience 'Стаж работы в годах: число, например 4'
set_field_note teachers min_age 'Возраст учеников: с скольки лет занимается тренер, число, например 5'
set_field_note teachers rank 'Разряд тренера, например КМС; пусто — не показывается'
set_field_note teachers quote 'Цитата тренера на карточке'
set_field_note teachers achievements 'Достижения тренера: по одному в строке'
set_field_note teachers photo 'Портрет тренера для карточки на сайте'

# --- Политика "Castling site" ---
req GET "/policies?filter%5Bname%5D%5B_eq%5D=Castling%20site" "$ADMIN_TOKEN"
ok || fail "не удалось прочитать policies"
if has_data; then
    POLICY_ID=$(printf '%s' "$RESP_BODY" | sed -n 's/.*"id":"\([^"]*\)".*/\1/p' | head -n 1)
    log "policy Castling site: уже существует"
else
    _b=$(json_body '{"name":"Castling site","icon":"public","admin_access":false,"app_access":false,"description":"Доступ сайта: заявки и тарифы"}')
    req POST /policies "$ADMIN_TOKEN" "$_b"
    ok || fail "не удалось создать политику"
    POLICY_ID=$(json_str id)
    [ -n "$POLICY_ID" ] || fail "пустой id политики"
    log "policy Castling site: создана"
fi

# --- Разрешения политики ---
ensure_permission() { # ensure_permission COLLECTION ACTION FIELDS_JSON
    req GET "/permissions?filter%5Bpolicy%5D%5B_eq%5D=$POLICY_ID&filter%5Bcollection%5D%5B_eq%5D=$1&filter%5Baction%5D%5B_eq%5D=$2" "$ADMIN_TOKEN"
    if has_data; then
        log "permission $2 на $1: уже есть"
        return 0
    fi
    _b=$(json_body "{\"policy\":\"$POLICY_ID\",\"collection\":\"$1\",\"action\":\"$2\",\"fields\":$3,\"permissions\":{}}")
    req POST /permissions "$ADMIN_TOKEN" "$_b"
    ok || fail "не удалось создать permission $2 на $1"
    log "permission $2 на $1: создано"
}

ensure_permission leads create '["*"]'
ensure_permission leads read '["*"]'
ensure_permission prices read '["*"]'
ensure_permission settings read '["*"]'
ensure_permission teachers read '["*"]'
# Фото тренеров сайт отдаёт сам (photo.php), поэтому site-api нужно
# разрешить чтение файлов Directus.
ensure_permission directus_files read '["*"]'

# --- Роль site ---
req GET "/roles?filter%5Bname%5D%5B_eq%5D=site" "$ADMIN_TOKEN"
ok || fail "не удалось прочитать roles"
if has_data; then
    ROLE_ID=$(printf '%s' "$RESP_BODY" | sed -n 's/.*"id":"\([^"]*\)".*/\1/p' | head -n 1)
    log "role site: уже существует"
else
    _b=$(json_body '{"name":"site","icon":"public","description":"Роль сайта Castling"}')
    req POST /roles "$ADMIN_TOKEN" "$_b"
    ok || fail "не удалось создать роль site"
    ROLE_ID=$(json_str id)
    [ -n "$ROLE_ID" ] || fail "пустой id роли"
    log "role site: создана"
fi

# --- Связь роль <-> политика ---
req GET "/access?filter%5Brole%5D%5B_eq%5D=$ROLE_ID&filter%5Bpolicy%5D%5B_eq%5D=$POLICY_ID" "$ADMIN_TOKEN"
ok || fail "не удалось прочитать access"
if has_data; then
    log "access role->policy: уже есть"
else
    _b=$(json_body "{\"role\":\"$ROLE_ID\",\"policy\":\"$POLICY_ID\"}")
    req POST /access "$ADMIN_TOKEN" "$_b"
    ok || fail "не удалось связать роль и политику"
    log "access role->policy: создано"
fi

# --- Пользователь site-api ---
rand_hex() { # 32 символа hex
    _h=$(od -vN16 -An -tx1 /dev/urandom 2>/dev/null | tr -d ' \n')
    if [ -z "$_h" ]; then
        _h=$(printf '%s%s' "$(date +%s)" "$RANDOM$RANDOM" | sha256sum | cut -c1-32)
    fi
    printf '%s' "$_h"
}

req GET "/users?filter%5Bemail%5D%5B_eq%5D=$SITE_EMAIL_URL" "$ADMIN_TOKEN"
ok || fail "не удалось прочитать users"
if has_data; then
    log "user $SITE_EMAIL: уже существует"
    if [ ! -f "$CRED_FILE" ]; then
        # Пароль утерян — задаём новый и сохраняем учётные данные.
        SITE_PASS=$(rand_hex)
        _b=$(json_body "{\"password\":\"$SITE_PASS\"}")
        USER_ID=$(printf '%s' "$RESP_BODY" | sed -n 's/.*"id":"\([^"]*\)".*/\1/p' | head -n 1)
        req PATCH "/users/$USER_ID" "$ADMIN_TOKEN" "$_b"
        ok || fail "не удалось обновить пароль site-api"
        mkdir -p /site/data
        printf '{"email":"%s","password":"%s"}' "$SITE_EMAIL" "$SITE_PASS" > "$CRED_FILE"
        # 644, а не 600: файл создаёт пользователь контейнера настройки (UID 100),
        # а сайт читает его процессом php-fpm (www-data). Каталог /data закрыт
        # от HTTP правилами nginx/.htaccess, учётные данные — локальные.
        chmod 644 "$CRED_FILE" 2>/dev/null || true
        log "пароль site-api сброшен, учётные данные записаны в $CRED_FILE"
    fi
else
    SITE_PASS=$(rand_hex)
    _b=$(json_body "{\"email\":\"$SITE_EMAIL\",\"password\":\"$SITE_PASS\",\"role\":\"$ROLE_ID\",\"first_name\":\"Site\",\"last_name\":\"API\",\"status\":\"active\"}")
    req POST /users "$ADMIN_TOKEN" "$_b"
    ok || fail "не удалось создать пользователя site-api"
    mkdir -p /site/data
    printf '{"email":"%s","password":"%s"}' "$SITE_EMAIL" "$SITE_PASS" > "$CRED_FILE"
    # См. комментарий выше: 644 для чтения процессом php-fpm (www-data).
    chmod 644 "$CRED_FILE" 2>/dev/null || true
    log "user $SITE_EMAIL: создан, учётные данные записаны в $CRED_FILE"
fi

# --- Проверка: сайт может войти и читать цены ---
_b="/tmp/site-cred.json"
if [ -f "$CRED_FILE" ]; then
    SITE_PASS=$(sed -n 's/.*"password":"\([^"]*\)".*/\1/p' "$CRED_FILE")
    printf '{"email":"%s","password":"%s"}' "$SITE_EMAIL" "$SITE_PASS" > "$_b"
    req POST /auth/login "" "$_b"
    ok || fail "проверка: site-api не может войти"
    SITE_TOKEN=$(json_str access_token)
    req GET "/items/prices" "$SITE_TOKEN"
    ok || fail "проверка: site-api не может читать цены"
    log "проверка пройдена: site-api входит в API и читает prices"
fi

log "готово"