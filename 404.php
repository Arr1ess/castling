<?php
declare(strict_types=1);
require __DIR__ . '/config.php';

http_response_code(404);

$PAGE = [
    'title'       => 'Страница не найдена — Castling',
    'description' => '',
    'keywords'    => '',
    'canonical'   => '',
    'index'       => false,
];
require __DIR__ . '/partials/head.php';
?>
<main class="wrap" style="max-width:720px;margin:0 auto;padding:96px 24px 64px">
  <span class="eyebrow"><span class="tiny-checker"></span> 404</span>
  <h1 style="font-size:clamp(30px,5vw,48px);line-height:1.1;margin:16px 0 16px">Такой ход не предусмотрен</h1>
  <p style="color:var(--muted);font-size:18px;margin-bottom:28px">
    Страница потерялась — как фигура вне доски. Вернитесь на главную, там всё на месте.
  </p>
  <p><a class="button dark" href="/">На главную</a></p>
</main>
</body>
</html>
