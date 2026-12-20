<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

$PAGE = [
    'title'       => 'Заявка отправлена — Castling',
    'description' => 'Спасибо! Заявка на пробный урок получена.',
    'keywords'    => '',
    'canonical'   => '',
    'index'       => false,
];
require __DIR__ . '/partials/head.php';
?>
<main class="wrap" style="max-width:720px;margin:0 auto;padding:96px 24px 64px">
  <span class="eyebrow"><span class="tiny-checker"></span> ГОТОВО</span>
  <h1 style="font-size:clamp(32px,5vw,52px);line-height:1.1;margin:16px 0 20px">Спасибо! Заявка у нас.</h1>
  <p class="lead" style="font-size:18px;color:var(--muted);margin-bottom:32px">
    Мы свяжемся с вами в ближайшее время, чтобы ответить на вопросы,
    подобрать формат и удобное время занятий.
  </p>
  <p style="display:flex;gap:12px;flex-wrap:wrap">
    <a class="button dark" href="/">Вернуться на сайт</a>
    <a class="button outline" href="/#prices">Посмотреть тарифы</a>
  </p>
</main>
</body>
</html>
