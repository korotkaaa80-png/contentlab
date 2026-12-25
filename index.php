<?php
require __DIR__ . '/src/bootstrap.php';

$halls   = Hall::all();
$reviews = Review::approvedLatest(6);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ContentLab</title>
  <link rel="stylesheet" href="CSS/style.css">
</head>
<body>
  <header class="site-header">
    <a href="index.php" class="logo">ContentLab</a>
    <nav>
      <a href="#halls">Залы</a>
      <a href="#reviews">Отзывы</a>
      <a href="#benefits">Преимущества</a>
      <a href="login.php" id="loginLink">Войти</a>
    </nav>
  </header>

  <section class="container" id="halls" style="padding:2rem 1rem;">
    <h2>Наши залы</h2>
    <div class="grid-3" style="margin-top:1.5rem;">
      <?php foreach ($halls as $h): ?>
        <article class="card">
          <img src="<?= htmlspecialchars($h['photo']) ?>" alt="<?= htmlspecialchars($h['name']) ?>"
               style="border-radius:10px;height:200px;object-fit:cover;margin-bottom:1rem;">
          <h3><?= htmlspecialchars($h['name']) ?></h3>
          <p style="color:var(--muted);"><?= htmlspecialchars($h['description']) ?></p>
          <p><b><?= (int)$h['base_price'] ?> ₽/час</b></p>
          <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.75rem;">
            <a class="btn btn-primary" href="booking.php?hall=<?= (int)$h['id'] ?>">Забронировать</a>
            <button class="btn" type="button"
              onclick='openHallModal(<?= json_encode($h, JSON_UNESCAPED_UNICODE|JSON_HEX_APOS|JSON_HEX_QUOT) ?>)'>Подробнее</button>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section id="benefits" class="container benefits">
    <h2>Почему выбирают ContentLab</h2>
    <div class="grid-3">
      <div class="card"><h3>🎬 Оборудование</h3><p>Профессиональный свет и дым-машины.</p></div>
      <div class="card"><h3>⚡ Быстро</h3><p>Подтверждение в течение часа.</p></div>
      <div class="card"><h3>💳 Оплата</h3><p>Очно или по СБП.</p></div>
    </div>
  </section>

  <section id="reviews" class="container" style="padding:2rem 1rem;">
    <h2>Отзывы</h2>
    <div class="grid-3" style="margin-top:1.5rem;">
      <?php if (!$reviews): ?>
        <p style="color:var(--muted);">Пока нет отзывов.</p>
      <?php else: foreach ($reviews as $r): ?>
        <article class="card">
          <h3><?= htmlspecialchars($r['hall_name']) ?></h3>
          <p style="color:#f1c40f;"><?= str_repeat('★', (int)$r['rating']) . str_repeat('☆', 5 - (int)$r['rating']) ?></p>
          <p><?= nl2br(htmlspecialchars($r['comment'] ?? '')) ?></p>
          <small style="color:var(--muted);">— <?= htmlspecialchars($r['author_name']) ?></small>
        </article>
      <?php endforeach; endif; ?>
    </div>
  </section>

  <footer class="container" style="padding:2rem 1rem;text-align:center;color:#636e72;font-size:.9rem;">
    <p>© ContentLab, 2024. Работаем ежедневно с 09:00 до 22:00.</p>
  </footer>

  <dialog id="hallModal" class="modal">
    <h2 id="mName"></h2>
    <p id="mDesc" style="color:var(--muted);"></p>
    <p><b>Площадь:</b> <span id="mArea"></span></p>
    <p><b>Высота:</b> <span id="mHeight"></span></p>
    <p><b>Оборудование:</b> <span id="mEquip"></span></p>
    <p><b>Правила:</b> <span id="mRules"></span></p>
    <p><b>Цена:</b> <span id="mPrice"></span> ₽/час</p>
    <div id="mGallery" style="display:grid;grid-template-columns:repeat(3,1fr);gap:.5rem;margin:.75rem 0;"></div>
    <div class="modal-actions">
      <button class="btn" type="button" onclick="document.getElementById('hallModal').close()">Закрыть</button>
      <a id="mBook" class="btn btn-primary" href="#">Забронировать</a>
    </div>
  </dialog>

  <script>
    function openHallModal(h) {
      document.getElementById('mName').textContent   = h.name || '';
      document.getElementById('mDesc').textContent   = h.description || '';
      document.getElementById('mArea').textContent   = h.area || '—';
      document.getElementById('mHeight').textContent = h.height || '—';
      document.getElementById('mEquip').textContent  = h.equipment || '—';
      document.getElementById('mRules').textContent  = h.rules || '—';
      document.getElementById('mPrice').textContent  = h.base_price || 0;
      document.getElementById('mBook').href          = 'booking.php?hall=' + h.id;

      const g = document.getElementById('mGallery');
      g.innerHTML = '';
      let gal = h.gallery;
      if (typeof gal === 'string') {
        try { gal = JSON.parse(gal); } catch (e) { gal = []; }
      }
      (gal || []).forEach(src => {
        const img = document.createElement('img');
        img.src = src;
        img.style.cssText = 'border-radius:8px;height:80px;object-fit:cover;width:100%;';
        g.appendChild(img);
      });

      document.getElementById('hallModal').showModal();
    }
  </script>
</body>
</html>