<?php
session_start();
require __DIR__ . '/src/bootstrap.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$halls    = Hall::all();
$services = Service::all();
$preselect = (int)($_GET['hall'] ?? 0);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Новая заявка — ContentLab</title>
  <link rel="stylesheet" href="CSS/style.css">
</head>
<body>
  <header class="site-header">
    <a href="index.php" class="logo">ContentLab</a>
    <nav>
      <a href="cabinet.php">Личный кабинет</a>
      <a href="logout.php">Выйти</a>
    </nav>
  </header>

  <main class="container" style="max-width:900px;padding-top:2rem;">
    <h1>Оформить заявку</h1>
    <div class="grid-3" style="grid-template-columns:2fr 1fr;gap:2rem;align-items:start;">
      <form id="bookingForm" class="card-form" novalidate style="margin:0;">
        <label>Съемочный зал
          <select name="hall" id="hallSelect" required>
            <option value="">— выберите зал —</option>
            <?php foreach ($halls as $h): ?>
              <option value="<?= (int)$h['id'] ?>" <?= $preselect === (int)$h['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($h['name']) ?> — <?= (int)$h['base_price'] ?> ₽/ч
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <div id="calendarContainer" style="display:none;">
          <p><b>Выберите дату и время:</b></p>
          <div class="calendar-grid" id="calendarGrid" style="display:grid;grid-template-columns:repeat(7,1fr);gap:5px;margin-bottom:1rem;"></div>
          <div id="timeSlots" class="time-slots" style="display:grid;grid-template-columns:repeat(4,1fr);gap:5px;margin-bottom:1rem;"></div>
        </div>

        <label>Продолжительность (часы)
          <input type="number" name="duration" id="durationInput" min="1" max="12" value="1" required>
        </label>

        <label>Дополнительные опции
          <select name="options" id="optionsSelect" multiple size="4">
            <?php foreach ($services as $s): ?>
              <option value="<?= (int)$s['id'] ?>">
                <?= htmlspecialchars($s['name']) ?> (+<?= (int)$s['price'] ?>₽)
              </option>
            <?php endforeach; ?>
          </select>
        </label>

        <label>Промокод
          <input type="text" id="promoInput" placeholder="Например, START10">
          <small id="promoStatus" style="color:var(--muted);"></small>
        </label>

        <fieldset>
          <legend>Способ оплаты</legend>
          <label class="radio-row"><input type="radio" name="payment" value="onsite" checked> Очно при посещении</label>
          <label class="radio-row"><input type="radio" name="payment" value="sbp"> Перевод по СБП</label>
        </fieldset>

        <button type="submit" class="btn btn-primary" style="width:100%;">Отправить заявку</button>
      </form>

      <aside class="card" style="position:sticky;top:80px;">
        <h3>Стоимость</h3>
        <div style="margin-bottom:1rem;font-size:1.2rem;">Итого: <strong id="totalPrice" style="color:var(--primary);">0</strong> ₽</div>
        <div id="priceBreakdown" style="font-size:.9rem;color:var(--muted);"></div>
      </aside>
    </div>
  </main>

  <script src="js/common.js"></script>
  <script>
    const state = { hallId: null, date: null, time: null, services: new Set(), promo: null, price: null };

    const hallSelect    = document.getElementById('hallSelect');
    const durationInput = document.getElementById('durationInput');
    const optionsSelect = document.getElementById('optionsSelect');
    const promoInput    = document.getElementById('promoInput');
    const promoStatus   = document.getElementById('promoStatus');

    let currentDate = new Date();
    let selectedDateStr = null, selectedTimeStr = null;

    hallSelect.addEventListener('change', () => {
      state.hallId = hallSelect.value ? +hallSelect.value : null;
      selectedDateStr = null; selectedTimeStr = null;
      if (state.hallId) {
        document.getElementById('calendarContainer').style.display = 'block';
        selectedDateStr = new Date().toISOString().slice(0, 10);
        renderCalendar();
        loadOccupied();
      } else {
        document.getElementById('calendarContainer').style.display = 'none';
      }
      refreshPrice();
    });

    function renderCalendar() {
      const grid = document.getElementById('calendarGrid');
      grid.innerHTML = '';
      ['Пн','Вт','Ср','Чт','Пт','Сб','Вс'].forEach(d => {
        const div = document.createElement('div');
        div.textContent = d;
        div.style.cssText = 'font-weight:bold;text-align:center;font-size:.8rem;color:var(--muted);';
        grid.appendChild(div);
      });

      const year = currentDate.getFullYear(), month = currentDate.getMonth();
      const firstDay = new Date(year, month, 1), lastDay = new Date(year, month + 1, 0);
      for (let i = 0; i < (firstDay.getDay() + 6) % 7; i++) grid.appendChild(document.createElement('div'));

      const todayStr = new Date().toISOString().slice(0, 10);
      for (let d = 1; d <= lastDay.getDate(); d++) {
        const dateStr = `${year}-${String(month+1).padStart(2,'0')}-${String(d).padStart(2,'0')}`;
        const btn = document.createElement('button');
        btn.type = 'button'; btn.className = 'btn'; btn.textContent = d;
        btn.style.padding = '0.5rem';
        if (dateStr < todayStr) { btn.disabled = true; btn.style.opacity = '0.35'; }
        else if (dateStr === selectedDateStr) btn.classList.add('btn-primary');
        btn.onclick = () => {
          selectedDateStr = dateStr; selectedTimeStr = null;
          renderCalendar(); loadOccupied(); refreshPrice();
        };
        grid.appendChild(btn);
      }
    }

    let occupied = [];
    async function loadOccupied() {
      if (!state.hallId || !selectedDateStr) return;
      const r = await fetch(`public/api/slots.php?hall_id=${state.hallId}&date=${selectedDateStr}`);
      occupied = await r.json();
      renderTimeSlots();
    }

    function renderTimeSlots() {
      if (!state.hallId || !selectedDateStr) return;
      const box = document.getElementById('timeSlots');
      box.innerHTML = '';
      for (let h = 9; h <= 21; h++) {
        const timeStr = String(h).padStart(2, '0') + ':00';
        const busy = occupied.some(o => {
          const bStart = new Date(o.date_start.replace(' ', 'T')).getHours();
          return h >= bStart && h < bStart + (o.duration || 1);
        });
        const btn = document.createElement('button');
        btn.type = 'button'; btn.textContent = timeStr; btn.className = 'btn';
        if (busy) { btn.disabled = true; btn.style.opacity = '0.5'; btn.style.textDecoration = 'line-through'; }
        else if (timeStr === selectedTimeStr) btn.classList.add('btn-primary');
        btn.onclick = () => {
          selectedTimeStr = timeStr;
          state.time = timeStr;
          renderTimeSlots(); refreshPrice();
        };
        box.appendChild(btn);
      }
    }

    durationInput.addEventListener('input', refreshPrice);
    optionsSelect.addEventListener('change', refreshPrice);

    promoInput.addEventListener('input', () => {
      const code = promoInput.value.trim().toUpperCase();
      state.promo = code || null;
      if (!code) { promoStatus.textContent = ''; refreshPrice(); return; }
      promoStatus.textContent = 'Проверка...';
      promoStatus.style.color = 'var(--muted)';
      refreshPrice();
    });

    async function refreshPrice() {
      if (!state.hallId || !selectedDateStr || !selectedTimeStr) return;
      const res = await fetch('public/api/price.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
          hall_id: state.hallId,
          date_start: `${selectedDateStr} ${selectedTimeStr}`,
          duration: +durationInput.value || 1,
          services: [...optionsSelect.selectedOptions].map(o => +o.value),
          promo: state.promo
        })
      });
      const p = await res.json();
      if (p.error) { return; }
      document.getElementById('totalPrice').textContent = p.total;

      const b = p.breakdown;
      document.getElementById('priceBreakdown').innerHTML = `
        <p>Зал: ${b.hall_price} ₽ × ${b.duration} ч. × ${b.hour_coef} (время) × ${b.weekend_coef} (день)</p>
        <p>Опции: ${b.options} ₽</p>
        ${b.discount ? `<p style="color:var(--success);">Скидка: −${b.discount} ₽</p>` : ''}
      `;

      if (state.promo) {
        if (b.promo) {
          promoStatus.textContent = `Применён: −${b.discount}₽`;
          promoStatus.style.color = 'var(--success)';
        } else {
          promoStatus.textContent = 'Не найден / истёк / лимит';
          promoStatus.style.color = 'var(--error)';
        }
      } else {
        promoStatus.textContent = '';
      }
    }

    document.getElementById('bookingForm').addEventListener('submit', async e => {
      e.preventDefault();
      if (!state.hallId) return showToast('Выберите зал', 'error');
      if (!selectedDateStr || !selectedTimeStr) return showToast('Выберите время', 'error');

      const res = await fetch('public/api/bookings.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
          hall_id: state.hallId,
          date_start: `${selectedDateStr} ${selectedTimeStr}`,
          duration: +durationInput.value || 1,
          services: [...optionsSelect.selectedOptions].map(o => +o.value),
          promo: state.promo,
          payment: document.querySelector('input[name="payment"]:checked').value
        })
      });
      const data = await res.json();
      if (!data.ok) return showToast(data.error || 'Ошибка', 'error');
      showToast('Заявка отправлена!', 'success');
      setTimeout(() => location.href = 'cabinet.php', 1500);
    });

    if (hallSelect.value) hallSelect.dispatchEvent(new Event('change'));
  </script>
</body>
</html>