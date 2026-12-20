<?php
/* Разметка главной страницы. Плейсхолдеры вида [[ИМЯ]] заполняются данными
   владельца; блоки на неизвестных данных скрыты атрибутом hidden и помечены
   комментариями TODO (план доработки, части 0 и 8–13). */

$recommended  = $GLOBALS['RECOMMENDED_PACKAGE'];
$minPerLesson = min_per_lesson_price();

/* Тексты из настроек админки (Directus → settings). Если настройка не
   заполнена, остаётся плейсхолдер [[ИМЯ]] (план: не выдумывать факты). */
$trialDuration = setting('trial_duration') ?? '[[ДЛИТЕЛЬНОСТЬ_ПРОБНОГО]]';
$platformText  = setting('platform') ?? '[[ПЛАТФОРМА_ЗАНЯТИЙ]]';
$reschedText   = setting('reschedule_rule') ?? '[[ПРАВИЛО_ПЕРЕНОСА]]';
$paymentText   = setting('payment_methods');
$responseSched  = setting('response_schedule') ?? '[[ГРАФИК_ОТВЕТОВ]]';

/* Контакты для блока «На связи» (шаг 12): скрываем те, для которых нет данных. */
$socialContacts = [];
if (preg_match('~^https?://~i', cfg('telegram_url'))) {
    $socialContacts[] = '<a href="' . e(cfg('telegram_url')) . '" target="_blank" rel="noopener noreferrer">Telegram</a>';
}
if (cfg('contact_phone') !== '') {
    $socialContacts[] = '<a href="tel:' . e((string)preg_replace('/[^0-9+]/', '', cfg('contact_phone'))) . '">' . e(cfg('contact_phone')) . '</a>';
}
if (filter_var(cfg('contact_email'), FILTER_VALIDATE_EMAIL)) {
    $socialContacts[] = '<a href="mailto:' . e(cfg('contact_email')) . '">' . e(cfg('contact_email')) . '</a>';
}
$socialStatusText = 'Остались вопросы?'
    . ($socialContacts !== [] ? ' Напишите нам: ' . implode(', ', $socialContacts) . '.' : '')
    . ' Отвечаем ' . $responseSched . '.';

/* Реквизиты юрлица и оферта (шаг 13): скрыты, пока нет данных. */
$hasLegal = cfg('legal_name') !== '' && cfg('legal_details') !== '';
$hasOffer = cfg('offer_url') !== '';
?>
<svg class="doodle-library" xmlns="http://www.w3.org/2000/svg" aria-hidden="true"><defs>
<symbol id="doodle-crown" viewBox="0 0 100 85"><path d="M13 25 31 43 48 10 65 42 88 23 78 68 Q48 75 23 67Z M26 78Q52 83 77 76"/></symbol>
<symbol id="doodle-star" viewBox="0 0 100 100"><path d="M49 8 56 37 88 21 67 46 94 57 62 61 74 89 51 71 30 94 36 62 7 56 35 45 21 20 44 36Z"/></symbol>
<symbol id="doodle-heart" viewBox="0 0 100 100"><path d="M49 85C25 70 3 48 12 27 21 8 45 17 51 33 60 7 91 17 91 37 91 62 64 77 49 85Z"/></symbol>
<symbol id="doodle-smile" viewBox="0 0 100 100"><path d="M87 49C91 21 68 8 44 10 19 12 5 35 12 63 18 89 49 97 71 83 86 74 88 62 87 49Z M26 42Q33 49 41 40 M58 40Q65 47 73 38 M34 60Q54 79 70 57"/></symbol>
<symbol id="doodle-rays" viewBox="0 0 100 100"><path d="M49 34 51 5 M65 38 81 13 M74 51 97 41 M72 66 96 75 M60 75 66 97 M37 74 27 95 M27 61 3 66 M28 43 9 23"/></symbol>
<symbol id="doodle-loop" viewBox="0 0 150 100"><path d="M8 80C45 77 103 47 90 18 78-7 32 19 42 45 51 69 102 83 141 56"/></symbol>
</defs></svg>
<header class="header"><a class="brand" href="/" aria-label="Castling — на главную"><span class="brand-icon" aria-hidden="true">♞</span>castling<span class="brand-dot">.</span></a><nav id="navigation" aria-label="Основная навигация"><a href="#about">О подходе</a><a href="#programs">Программа</a><a href="#team">Тренеры</a><a href="#prices">Абонементы</a><a href="#faq">Вопросы</a></nav><?php if (preg_match('~^https?://~i', cfg('telegram_url'))): ?>
<a class="header-tg" href="<?= e(cfg('telegram_url')) ?>" target="_blank" rel="noopener noreferrer">Написать в Telegram</a>
<?php endif; ?><button class="button small dark" data-enroll>Записаться на пробный</button><button class="menu-toggle" aria-label="Открыть меню" aria-expanded="false" aria-controls="navigation"><span></span><span></span></button></header>
<main>
<section class="hero wrap"><div class="hero-copy"><span class="eyebrow"><span class="tiny-checker"></span> ОНЛАЙН-ШКОЛА ШАХМАТ · ИНДИВИДУАЛЬНЫЕ ЗАНЯТИЯ</span><h1>Шахматы онлайн<br> для детей от 5 лет<br> и взрослых</h1><p class="hero-motto">Большие победы начинаются с первого хода</p><p class="lead">Индивидуальные занятия с тренером: по 25 или 55 минут,<br class="desktop"> из любой точки мира. Первый урок — бесплатно.</p><?php if ($minPerLesson !== null): ?>
<p class="hero-price">Абонементы от <?= e(format_price($minPerLesson)) ?> ₽ за урок</p>
<?php else: ?>
<!-- TODO: показать, когда будут заполнены цены в config.php ($PRICES) -->
<p class="hero-price" hidden>Абонементы от {минимальная цена за урок} ₽ за урок</p>
<?php endif; ?><div class="hero-actions"><button class="button lime hero-try" data-enroll>Записаться на бесплатный урок <span class="mascot mascot-pawn button-mascot" aria-hidden="true"></span></button><span class="action-caption">Пробный урок <?= e($trialDuration) ?> · без оплаты и обязательств</span></div><span class="handwritten hero-note" aria-hidden="true">Смелее, это твой ход! <svg class="doodle"><use href="#doodle-star"/></svg></span><div class="audience" aria-label="Для кого обучение"><button class="active" data-audience="children" aria-pressed="true">Для детей от 5 лет</button><button data-audience="adults" aria-pressed="false">Для взрослых</button></div></div><div class="hero-visual"><div class="scene scene-hero" role="img" aria-label="Рисованные конь и пешка играют в шахматы и дают друг другу пять"></div><svg class="doodle hero-sketch" aria-hidden="true"><use href="#doodle-loop"/></svg><div class="photo-top"><span>О ШКОЛЕ</span></div><div class="photo-caption">У каждой партии —<br> новая история.</div><span class="photo-label">64 клетки. Бесконечно много возможностей.</span></div></section>
<div id="benefits" class="benefit-strip wrap" aria-label="Учиться удобно">
<article class="strip-card strip-pace"><div class="strip-copy"><span class="handwritten strip-note" aria-hidden="true">Два формата урока</span><h3>25 или 55 минут</h3><p>Короткий урок — для первых занятий и маленьких учеников, длинный — для разбора партий</p></div><div class="benefit-art benefit-art-pace" aria-hidden="true"></div></article>
<article class="strip-card strip-world"><div class="strip-copy"><span class="handwritten strip-note" aria-hidden="true">Онлайн</span><h3>Из любой точки мира</h3><p>Нужны компьютер или планшет, микрофон и стабильный интернет</p></div><div class="benefit-art benefit-art-world" aria-hidden="true"></div></article>
<article class="strip-card strip-growth"><div class="strip-copy"><span class="handwritten strip-note" aria-hidden="true">Шаг за шагом</span><h3>От первого хода до уверенной партии</h3><p>Программа по уровням под ваш старт</p></div><div class="benefit-art benefit-art-growth" aria-hidden="true"></div></article>
</div>
<section class="section wrap why-section" id="about">
<div class="why-heading"><span class="eyebrow">ШАХМАТЫ С ЧЕЛОВЕЧЕСКИМ ПОДХОДОМ</span><h2>Как мы учим</h2><p>Когда ребёнку спокойно и интересно, учиться проще.<br> Поэтому каждое занятие проходит один на один с тренером:<br class="desktop"> внимание, поддержка и удовольствие от маленьких открытий.</p></div>
<div class="why-grid">
<article class="why-card why-start"><svg class="doodle start-rays" aria-hidden="true"><use href="#doodle-rays"/></svg><span class="card-label">БОЛЬШИЕ ОТКРЫТИЯ С МАЛЫХ ЛЕТ</span><h3>Первый ход.<br> Большое<br> любопытство.</h3><p>Знакомимся с шахматами с 5 лет — через игру, истории и понятные ребёнку задачи.</p><span class="handwritten start-note">Давай попробуем!</span><div class="mascot mascot-knight start-mascot" aria-hidden="true"></div><svg class="doodle start-crown" aria-hidden="true"><use href="#doodle-crown"/></svg><span class="handwritten doodle-number start-number" aria-hidden="true">1. e4!</span></article>
<article class="why-card why-thinking"><span class="handwritten card-scribble">с интересом и заботой</span><svg class="doodle thinking-heart" aria-hidden="true"><use href="#doodle-heart"/></svg><h3>Учим шахматам.<br> И умению<br> думать шире.</h3><p>Находить свои решения, замечать детали и не бояться нового. Навыки, которые остаются за пределами доски.</p><svg class="doodle thinking-loop" aria-hidden="true"><use href="#doodle-loop"/></svg></article>
<article class="why-card why-comfort"><svg class="doodle comfort-smile" aria-hidden="true"><use href="#doodle-smile"/></svg><span class="handwritten comfort-note">У тебя получится!</span><h3>Ошибаться<br> можно.<br> Пробовать — нужно.</h3><p>Тренер разбирает ошибку вместе с учеником: что случилось, почему и как сыграть иначе. Здесь не страшно ошибиться.</p><svg class="doodle comfort-star" aria-hidden="true"><use href="#doodle-star"/></svg></article>
<article class="why-card why-progress"><div class="progress-copy"><span class="handwritten ink-purple">Маленькие шаги. Заметный рост.</span><h3>Вы видите,<br> как всё получается.</h3><p><?= e(setting('report_frequency') ?? '[[ЧАСТОТА_ОТЧЁТА]]') ?> вы получаете короткий отчёт: что уже освоили, что увлекает и над чем работаем дальше.</p></div><div class="progress-visual" aria-hidden="true"><div class="progress-paper"><span class="paper-title">Мои шахматные открытия</span><div><i>✓</i> Знаю, как ходят фигуры</div><div><i>✓</i> Нахожу двойной удар</div><div><i>☆</i> Пробую новый план</div><span class="handwritten">Ещё один шаг вперёд!</span></div><span class="progress-caption">Пример отчёта</span><div class="mascot mascot-pawn progress-mascot"></div><svg class="doodle progress-star"><use href="#doodle-star"/></svg></div></article>
<article class="why-card why-comfortable"><svg class="doodle flexible-loop" aria-hidden="true"><use href="#doodle-loop"/></svg><div><span class="handwritten ink-purple">Шахматы вписываются в жизнь</span><h3>Ваш темп. Ваше удобное место.</h3></div><p>Онлайн-занятия без дороги. Расписание согласуем с вами заранее, с учётом вашего часового пояса.</p></article>
</div></section>
<section class="program-section" id="programs"><div class="wrap section"><div class="section-heading"><div><span class="eyebrow">СВОЙ МАРШРУТ В ШАХМАТАХ</span><h2>Программа под ваш уровень</h2></div></div><div class="program-tabs" role="tablist" aria-label="Программы обучения"><button role="tab" id="tab-start" aria-selected="true" aria-controls="program-panel" data-program="start">Первый ход <span>С нуля</span></button><button role="tab" id="tab-growth" aria-selected="false" aria-controls="program-panel" data-program="growth" tabindex="-1">Уверенная игра <span>Уже умею</span></button><button role="tab" id="tab-sport" aria-selected="false" aria-controls="program-panel" data-program="sport" tabindex="-1">Новый уровень <span>Хочу побеждать</span></button></div><div class="program-panel" id="program-panel" role="tabpanel" aria-labelledby="tab-start"><div class="program-art" data-level="start"><svg class="doodle board-crown" aria-hidden="true"><use href="#doodle-crown"/></svg><span class="handwritten board-note" id="program-art-note" aria-hidden="true">Всё начинается с интереса</span><div class="scene scene-program scene-start" id="program-illustration" role="img" aria-label="Пешка с карандашом изучает шахматную книгу"></div><span class="board-tag" id="program-art-caption">Каждый мастер когда-то начинал с правил.</span></div><div class="program-content"><span class="pill" id="program-label">ДЛЯ НАЧИНАЮЩИХ</span><h3 id="program-title">Подружиться с фигурами.<br> Полюбить саму игру.</h3><p id="program-text">Знакомимся с доской через истории и небольшие задачи. Уже на первых занятиях собираем знания в настоящую партию.</p><ul class="check-list" id="program-list"><li>Как ходят фигуры и чем они отличаются</li><li>Шах, мат и первые тактические приёмы</li><li>Первые партии с поддержкой тренера</li></ul><?php $resultLevel = setting('result_level_1'); ?>
<?php if ($resultLevel !== null): ?>
<p class="program-result" id="program-result">Результат: <?= e($resultLevel) ?></p>
<?php else: ?>
<!-- TODO: нужны данные от владельца: результат программы «С нуля»; задать в админке (settings → result_level_1) -->
<p class="program-result" id="program-result" hidden>Результат: [[РЕЗУЛЬТАТ_УРОВНЯ_1]]</p>
<?php endif; ?><button class="button dark" data-enroll>Записаться на бесплатный урок</button></div></div></div></section>
<section class="section wrap process"><div><span class="eyebrow">ПОНЯТНО, УДОБНО, С ИНТЕРЕСОМ</span><h2>Урок, которого<br> хочется ждать.</h2><p class="section-intro">Нужны компьютер или планшет, микрофон, стабильный интернет и немного любопытства. Уроки проходят на платформе <?= e($platformText) ?>.</p><div class="lesson-card"><svg class="doodle lesson-doodle" aria-hidden="true"><use href="#doodle-rays"/></svg><div class="lesson-top"><span>ВАШ ШАХМАТНЫЙ УРОК</span><span>25 или 55 мин</span></div><div class="lesson-track"><i></i><i></i><i></i></div><div class="lesson-labels"><span>Разминка</span><span>Новая идея</span><span>Практика</span></div><p>Меньше лекций. Больше ваших ходов.</p></div></div><div class="steps"><article><span class="step-number handwritten" aria-hidden="true">1</span><div><h3>Знакомимся и выбираем цель</h3><p>На пробном уроке узнаём интересы, смотрим уровень и вместе выбираем цель и длительность занятий: 25 или 55 минут.</p></div></article><article><span class="step-number handwritten" aria-hidden="true">2</span><div><h3>Играем, обсуждаем, пробуем</h3><p>Разбираем позиции на интерактивной доске. Тренер помогает найти решение, а не просто даёт ответ.</p></div></article><article><span class="step-number handwritten" aria-hidden="true">3</span><div><h3>Замечаем каждый шаг вперёд</h3><p>Возвращаемся к сложным моментам, обсуждаем прогресс и постепенно усложняем задачи. После занятия вы получаете обратную связь от тренера.</p></div></article></div></section>
<?php
/* Карточки тренеров — слайдер (на ПК и на мобильном): рендерятся из Directus
   (коллекция teachers); при недоступности — резервные данные config.php.
   Оттенок фолбэка-портрета чередуется по индексу карточки. */
$teamTints = ['a', 'b', 'c'];
$teamTeachers = teachers_list();
?>
<section class="section wrap team" id="team"><div class="section-heading"><div><span class="eyebrow">ЛЮДИ, КОТОРЫЕ РЯДОМ</span><h2>Сначала увлечь.<br> Потом научить.</h2></div><p>Тренер — наставник и партнёр по игре.<br> Тот, кто поддержит и объяснит ещё раз.<br> <span class="demo-note">Каждый объясняет по-своему, но всегда — через интерес к игре.</span></p></div>
<div class="team-slider" data-team-slider>
<div class="team-track" tabindex="0" role="group" aria-label="Карточки тренеров"><?php foreach ($teamTeachers as $teamIndex => $teamTeacher): $teamName = teacher_display_name($teamTeacher); $teamPhoto = teacher_photo_url($teamTeacher); ?>
<article class="teacher-card">
<div class="teacher-portrait teacher-tint-<?= e($teamTints[$teamIndex % 3]) ?>"><?php if ($teamPhoto !== null): ?>
<img src="<?= e($teamPhoto) ?>" alt="Портрет тренера: <?= e($teamName) ?>" loading="lazy">
<?php else: ?>
<span class="teacher-portrait-initials" aria-hidden="true"><?= e(mb_substr($teamTeacher['first_name'] !== '' ? $teamTeacher['first_name'] : 'Т', 0, 1)) ?></span>
<?php endif; ?></div>
<h3 class="teacher-name"><?= e($teamName) ?></h3><?php $teamFacts = teacher_card_facts($teamTeacher); if ($teamFacts !== []): ?>
<ul class="teacher-facts-list"><?php foreach ($teamFacts as $teamFact): ?>
<li><span><?= e($teamFact[0]) ?></span><strong><?= e($teamFact[1]) ?></strong></li><?php endforeach; ?></ul>
<?php endif; ?><?php if ($teamTeacher['quote'] !== ''): ?>
<p class="teacher-quote handwritten">«<?= e($teamTeacher['quote']) ?>»</p>
<?php endif; ?><?php if ($teamTeacher['achievements'] !== []): ?>
<div class="teacher-achievements"><h4>Достижения</h4><ul><?php foreach ($teamTeacher['achievements'] as $teamAchievement): ?>
<li><?= e($teamAchievement) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?></article>
<?php endforeach; ?></div>
<div class="team-controls">
<button type="button" class="team-arrow" data-team-prev aria-label="Предыдущий тренер">&larr;</button>
<div class="team-dots" data-team-dots></div>
<button type="button" class="team-arrow" data-team-next aria-label="Следующий тренер">&rarr;</button>
</div>
</div>
<p class="team-note">Тренера подберём вместе с вами на пробном уроке: по возрасту и уровню ученика</p></section>
<!-- TODO: нужны данные от владельца: отзывы. Когда блок станет видимым, добавить в меню пункт «Отзывы» -->
<?php
/* Отзывы: карточка показывается, если в админке (settings) заполнены и текст,
   и автор. Пока отзывов нет — блок скрыт целиком. */
$reviews = [];
for ($i = 1; $i <= 3; $i++) {
    $reviewText   = setting("review_{$i}_text");
    $reviewAuthor = setting("review_{$i}_author");
    if ($reviewText !== null && $reviewAuthor !== null) {
        $reviews[] = ['text' => $reviewText, 'author' => $reviewAuthor];
    }
}
$safetyRules = setting('safety_rules');
?>
<?php if ($reviews !== []): ?>
<section class="section wrap reviews" id="reviews"><div class="section-heading"><div><h2>Что говорят родители</h2></div></div><div class="reviews-grid"><?php foreach ($reviews as $review): ?>
<article class="review-card"><p><?= e($review['text']) ?></p><span><?= e($review['author']) ?></span></article><?php endforeach; ?></div></section>
<?php else: ?>
<!-- TODO: нужны данные от владельца: отзывы; задать в админке (settings → review_N_text / review_N_author) -->
<section class="section wrap reviews" id="reviews" hidden><div class="section-heading"><div><h2>Что говорят родители</h2></div></div><div class="reviews-grid"><article class="review-card"><p>[[текст отзыва]]</p><span>[[имя]], родитель ученика [[N]] лет</span></article><article class="review-card"><p>[[текст отзыва]]</p><span>[[имя]], родитель ученика [[N]] лет</span></article><article class="review-card"><p>[[текст отзыва]]</p><span>[[имя]], родитель ученика [[N]] лет</span></article></div></section>
<?php endif; ?>
<?php if ($safetyRules !== null): ?>
<section class="section wrap safety" id="safety"><div class="section-heading"><div><h2>Безопасность ребёнка на занятиях</h2></div></div><p class="safety-text"><?= e($safetyRules) ?></p></section>
<?php else: ?>
<!-- TODO: нужны данные от владельца: правила безопасности; задать в админке (settings → safety_rules) -->
<section class="section wrap safety" id="safety" hidden><div class="section-heading"><div><h2>Безопасность ребёнка на занятиях</h2></div></div><p class="safety-text">[[ПРАВИЛА_БЕЗОПАСНОСТИ]]</p></section>
<?php endif; ?>
<section class="price-section" id="prices"><div class="wrap section"><div class="section-heading"><div><span class="eyebrow">АБОНЕМЕНТЫ</span><h2>Выберите абонемент</h2></div></div><p class="prices-intro">Сначала бесплатный пробный урок. После него вы выбираете абонемент на 4, 8, 12 или 16 уроков. Цена зависит от длительности урока.</p>
<!-- TODO (владелец, 18.12.2026): карточка пробного урока скрыта, не удалена —
     показать по запросу владельца (убрать атрибут hidden). -->
<article class="price-card" hidden><span class="plan-kicker">ЗНАКОМСТВО</span><h3>Первый ход</h3><p>Попробовать и понять,<br> подходят ли вам шахматы.</p><div class="price">Бесплатно</div><span class="price-detail">Один пробный урок · <?= e($trialDuration) ?></span><ul class="check-list"><li>Знакомство с тренером</li><li>Оценка уровня и интересов</li><li>Рекомендации по программе и абонементу</li></ul><button class="button outline" data-enroll>Записаться на бесплатный урок</button></article>
<?php
/* Табы по числу уроков: в каждой панели — карточки обеих длительностей
   (25 и 55 минут) сразу. Таб активен по умолчанию у первой ступени. */
$packageCounts = package_lesson_counts();
?>
<div class="package-tabs-wrap">
<div class="package-tabs" role="tablist" aria-label="Количество уроков в абонементе"><?php foreach ($packageCounts as $index => $lessons): $isSelected = $index === 0; ?>
<button type="button" role="tab" id="package-tab-<?= $lessons ?>" aria-controls="package-panel-<?= $lessons ?>" aria-selected="<?= $isSelected ? 'true' : 'false' ?>" tabindex="<?= $isSelected ? '0' : '-1' ?>" data-package="<?= $lessons ?>"><?= e(subscription_lesson_word($lessons)) ?></button><?php endforeach; ?></div>
</div>
<?php foreach ($packageCounts as $lessons): ?>
<div class="package-panel" id="package-panel-<?= $lessons ?>" role="tabpanel" aria-labelledby="package-tab-<?= $lessons ?>">
<div class="package-grid"><?php
/* Карточки рендерятся из матрицы $PRICES (config.php): карточка с ценой null
   не публикуется. Бейдж «Рекомендуем» и класс featured — для абонемента
   из $RECOMMENDED_PACKAGE (число уроков). */
foreach (array_keys($GLOBALS['PRICES']) as $duration):
    $card = subscription_card((int)$duration, $lessons);
    if ($card === null) {
        continue;
    }
    $isRecommended = $recommended !== null && (int)$recommended === $lessons;
?>
<article class="price-card subscription-card<?= $isRecommended ? ' featured' : '' ?>" data-lessons="<?= $lessons ?>"><?= $isRecommended ? '<span class="popular">Рекомендуем</span>' : '' ?><span class="plan-kicker">АБОНЕМЕНТ · <?= $card['duration'] ?> МИН</span><h3><?= e(subscription_lesson_word($lessons)) ?></h3><div class="price"><span data-role="total"><?= e(format_price($card['total'])) ?></span> ₽</div><span class="price-detail"><span data-role="per">≈ <?= e(format_price($card['perLesson'])) ?> ₽ за урок</span> · уроки по <?= $card['duration'] ?> минут</span><ul class="check-list"><li>Индивидуальные занятия с тренером</li><li>Программа под ваш уровень</li><li>Разбор партий и обратная связь</li><li>Срок действия: <?= e(subscription_validity($lessons)) ?></li></ul><button class="button lime" type="button" data-subscription="<?= $lessons ?>" data-duration="<?= $card['duration'] ?>">Выбрать абонемент</button></article>
<?php endforeach; ?></div>
</div>
<?php endforeach; ?>
<div class="prices-notes"><?php
/* Каждая строка показывается, когда значение известно: в настройках админки
   (settings) или в .env (оферта). Иначе — скрыта с плейсхолдером. */
$refundText = setting('refund_rule');
?>
<?php if ($paymentText !== null): ?>
<p>Оплата абонемента — после бесплатного пробного урока. <?= e($paymentText) ?>.</p>
<?php else: ?>
<!-- TODO: задать в админке (settings → payment_methods) -->
<p hidden>Оплата абонемента — после бесплатного пробного урока. [[СПОСОБЫ_ОПЛАТЫ]].</p>
<?php endif; ?>
<?php if (setting('reschedule_rule') !== null): ?>
<p>Перенос занятия: <?= e($reschedText) ?>.</p>
<?php else: ?>
<p hidden>Перенос занятия: [[ПРАВИЛО_ПЕРЕНОСА]].</p>
<?php endif; ?>
<?php if ($refundText !== null): ?>
<p>Возврат: <?= e($refundText) ?>.</p>
<?php else: ?>
<!-- TODO: задать в админке (settings → refund_rule) -->
<p hidden>Возврат: [[ПРАВИЛО_ВОЗВРАТА]].</p>
<?php endif; ?>
<?php if ($hasOffer): ?>
<p><a href="<?= e(cfg('offer_url')) ?>" target="_blank" rel="noopener noreferrer">Договор-оферта</a></p>
<?php else: ?>
<p hidden><a href="[[ОФЕРТА_URL]]">Договор-оферта</a></p>
<?php endif; ?>
</div></div></section>
<section class="section wrap faq" id="faq"><div><span class="eyebrow">ЕЩЁ НЕМНОГО ЯСНОСТИ</span><h2>Хорошие вопросы.<br> Простые ответы.</h2><div class="faq-art" aria-hidden="true"><div class="mascot mascot-king faq-mascot"></div><span class="handwritten faq-note">Хороший вопрос!</span><svg class="doodle faq-star"><use href="#doodle-star"/></svg></div></div><div class="faq-list"><?= faq_html() ?></div></section>
<section class="wrap final-cta" id="trial">
  <div class="cta-copy"><span class="eyebrow">САМОЕ СЛОЖНОЕ — НАЧАТЬ</span><h2>Следующий ход —<br> <span>ваш.</span></h2><p>Запишитесь на бесплатный пробный урок. Мы свяжемся с вами в течение <?= e(setting('response_time') ?? '[[ВРЕМЯ_ОТВЕТА]]') ?> в рабочее время и подберём удобное время.</p><div class="cta-art" aria-hidden="true"><div class="mascot mascot-rook cta-mascot"></div><span class="handwritten cta-note">Начнём?</span><svg class="doodle cta-heart"><use href="#doodle-heart"/></svg></div></div>
  <div class="cta-form-col">
  <p id="subscription-choice" class="subscription-choice" hidden role="status" aria-live="polite"></p>
  <form id="enrollment-form" action="/send.php" method="post">
    <h3>Начнём со знакомства?</h3>
    <p class="form-intro">Пробный урок для детей и взрослых</p>
    <label for="student-name">Имя и фамилия</label>
    <input id="student-name" name="name" type="text" placeholder="Иван Петров" autocomplete="name" autocapitalize="words" required minlength="2" maxlength="80">
    <label for="contact">Телефон или Telegram</label>
    <input id="contact" name="contact" type="text" placeholder="+7… или @username" autocomplete="tel" required minlength="5" maxlength="100">
    <input id="subscription" name="subscription" type="hidden" value="">
    <input id="duration" name="duration" type="hidden" value="">
    <input id="utm-source" name="utm_source" type="hidden" value="">
    <input id="utm-medium" name="utm_medium" type="hidden" value="">
    <input id="utm-campaign" name="utm_campaign" type="hidden" value="">
    <input id="page-url" name="page_url" type="hidden" value="">
    <label class="consent" for="consent"><input type="checkbox" id="consent" name="consent" value="1" required> Я согласен(на) на обработку персональных данных</label>
    <input id="website" name="website" type="text" class="hp-field" tabindex="-1" autocomplete="off" aria-hidden="true">
    <?= form_token_fields() ?>
    <button class="button dark submit" type="submit">Записаться на бесплатный урок</button>
    <p class="form-note">Мы свяжемся с вами, чтобы согласовать время пробного урока. Нажимая кнопку, вы соглашаетесь с <a href="/privacy.php">политикой обработки персональных данных</a>.</p>
    <div id="form-result" hidden role="status" aria-live="polite" tabindex="-1"></div>
  </form>
  </div>
</section>
</main><footer class="site-footer" id="contacts"><div class="wrap footer-layout">
<div class="footer-contact"><span class="eyebrow">НА СВЯЗИ И ВНЕ ШАХМАТНОЙ ДОСКИ</span><h2>Хорошая партия<br>начинается <span class="handwritten ink-purple">с разговора.</span></h2><button class="button outline" data-enroll>Записаться на бесплатный урок</button><svg class="doodle footer-heart" aria-hidden="true"><use href="#doodle-heart"/></svg></div>
<div class="footer-social"><span class="handwritten footer-social-caption">Обсудим вашу первую партию?</span><div class="social-grid" aria-label="Способы связаться со школой">
<a class="social-link" href="#trial"><span>Записаться на бесплатный урок</span><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M7 25 25 7M10 7h15v15"/></svg></a>
<?php if (preg_match('~^https?://~i', cfg('telegram_url'))): ?>
<a class="social-link" href="<?= e(cfg('telegram_url')) ?>" target="_blank" rel="noopener noreferrer"><span>Telegram</span><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M3 14 29 4 23 28 15 21 10 25 11 18 24 9 10 17Z"/></svg></a>
<?php endif; ?>
<?php if (cfg('contact_phone') !== ''): ?>
<a class="social-link" href="tel:<?= e((string)preg_replace('/[^0-9+]/', '', cfg('contact_phone'))) ?>"><span>Позвонить</span><svg viewBox="0 0 32 32" aria-hidden="true"><path d="M9 4 5 8c-2 12 11 23 22 19l3-5-7-4-3 3c-5-1-9-5-10-10l3-3Z"/></svg></a>
<?php endif; ?>
<?php if (filter_var(cfg('contact_email'), FILTER_VALIDATE_EMAIL)): ?>
<a class="social-link" href="mailto:<?= e(cfg('contact_email')) ?>"><span>Написать</span><svg viewBox="0 0 32 32" aria-hidden="true"><rect x="3" y="6" width="26" height="20" rx="3"/><path d="m4 8 12 10L28 8"/></svg></a>
<?php endif; ?>
</div><p class="social-status"><?= $socialStatusText ?></p></div>
<div class="footer-identity"><a class="brand" href="/" aria-label="Castling — на главную"><span class="brand-icon" aria-hidden="true">♞</span>castling<span class="brand-dot">.</span></a><p>Большие победы начинаются с первого хода</p><span class="handwritten footer-signature" aria-hidden="true">Увидимся за доской!</span></div>
<div class="footer-navigation"><nav aria-label="Навигация в подвале"><a href="#about">О подходе</a><a href="#programs">Программа</a><a href="#team">Тренеры</a><a href="#prices">Абонементы</a><a href="#faq">Вопросы</a></nav><p>Онлайн-школа шахмат: индивидуальные занятия для детей и взрослых.</p><div class="footer-meta"><span>© <?= date('Y') ?> Castling</span><?php if ($hasLegal): ?>
<span><?= e(cfg('legal_name')) ?>, ИНН <?= e(cfg('legal_details')) ?></span>
<?php else: ?>
<!-- TODO: нужны данные от владельца: [[ЮРЛИЦО]], [[ИНН]] -->
<span hidden>[[ЮРЛИЦО]], ИНН [[ИНН]]</span>
<?php endif; ?><a href="/privacy.php">Политика конфиденциальности</a><?php if ($hasOffer): ?>
<a href="<?= e(cfg('offer_url')) ?>" target="_blank" rel="noopener noreferrer">Договор-оферта</a>
<?php else: ?>
<!-- TODO: нужна ссылка на договор-оферту ([[ОФЕРТА_URL]]) -->
<a href="[[ОФЕРТА_URL]]" hidden>Договор-оферта</a>
<?php endif; ?><span>Занимаемся онлайн из любой точки мира.</span></div></div>
</div></footer>
<script src="<?= e(asset('app.js')) ?>" defer></script>