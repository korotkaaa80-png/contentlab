<?php
session_start();
require __DIR__ . '/src/bootstrap.php';

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Админ-панель — ContentLab</title>
  <link rel="stylesheet" href="CSS/style.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
  <header class="site-header">
    <a href="index.php" class="logo">ContentLab · Admin</a>
    <nav><a href="logout.php">Выйти</a></nav>
  </header>

  <main class="container" style="padding:1.5rem 1rem;">
    <div class="tabs" style="display:flex;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap;">
      <button class="btn tab-btn btn-primary" data-tab="dashboard">Дашборд</button>
      <button class="btn tab-btn" data-tab="bookings">Заявки</button>
      <button class="btn tab-btn" data-tab="halls">Тарифы залов</button>
      <button class="btn tab-btn" data-tab="services">Оборудование</button>
      <button class="btn tab-btn" data-tab="promos">Промокоды</button>
      <button class="btn tab-btn" data-tab="reviews">Отзывы</button>
    </div>

    <section id="tab-dashboard">
      <h1>Дашборд</h1>
      <section class="kpi-grid">
        <div class="kpi"><span id="kpiTotal">0</span><small>Всего заявок</small></div>
        <div class="kpi"><span id="kpiNew">0</span><small>Новых</small></div>
        <div class="kpi"><span id="kpiRevenue">0 ₽</span><small>Выручка</small></div>
        <div class="kpi"><span id="kpiPopular" style="font-size:1.2rem;">—</span><small>Популярная услуга</small></div>
      </section>
      <section class="charts">
        <div class="chart-card"><canvas id="revenueChart"></canvas></div>
        <div class="chart-card"><canvas id="hallChart"></canvas></div>
      </section>
    </section>

    <section id="tab-bookings" style="display:none;">
      <h1>Заявки</h1>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Клиент</th><th>Зал</th><th>Дата</th><th>Сумма</th><th>Статус</th></tr></thead>
          <tbody id="tbody"></tbody>
        </table>
      </div>
    </section>

    <section id="tab-halls" style="display:none;">
      <h1>Тарифы залов</h1>
      <div id="hallsList" class="grid-3"></div>
    </section>

    <section id="tab-services" style="display:none;">
      <h1>Опции оборудования</h1>
      <div id="servicesList" class="grid-3"></div>
    </section>

    <section id="tab-promos" style="display:none;">
      <h1>Промокоды</h1>
      <form id="promoForm" class="card-form" style="max-width:600px;margin-bottom:1.5rem;">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;">
          <label>Код <input name="code" required></label>
          <label>Тип
            <select name="discount_type">
              <option value="percent">Процент</option>
              <option value="fixed">Фикс. сумма</option>
            </select>
          </label>
          <label>Значение <input name="discount_value" type="number" min="1" required></label>
          <label>Действует до <input name="valid_until" type="date"></label>
          <label>Лимит <input name="usage_limit" type="number" min="1"></label>
        </div>
        <button class="btn btn-primary" type="submit" style="margin-top:1rem;">Создать промокод</button>
      </form>
      <div id="promosList" class="grid-3"></div>
    </section>

    <section id="tab-reviews" style="display:none;">
      <h1>Модерация отзывов</h1>
      <div id="reviewsList" class="grid-3"></div>
    </section>
  </main>

  <script src="js/common.js"></script>
  <script>
    const tabs = document.querySelectorAll('.tab-btn');
    tabs.forEach(btn => {
      btn.onclick = () => {
        tabs.forEach(b => b.classList.remove('btn-primary'));
        btn.classList.add('btn-primary');
        ['dashboard','bookings','halls','services','promos','reviews'].forEach(t => {
          document.getElementById('tab-' + t).style.display = t === btn.dataset.tab ? '' : 'none';
        });
        if (btn.dataset.tab === 'dashboard') loadDashboard();
        if (btn.dataset.tab === 'bookings') loadBookings();
        if (btn.dataset.tab === 'halls') loadHalls();
        if (btn.dataset.tab === 'services') loadServices();
        if (btn.dataset.tab === 'promos') loadPromos();
        if (btn.dataset.tab === 'reviews') loadReviews();
      };
    });

    let revenueChart, hallChart;
    async function loadDashboard() {
      const r = await fetch('public/api/stats.php');
      const d = await r.json();

      document.getElementById('kpiTotal').textContent = d.total;
      document.getElementById('kpiNew').textContent = d.new;
      document.getElementById('kpiRevenue').textContent = d.revenue + ' ₽';
      document.getElementById('kpiPopular').textContent = d.popular || '—';

      revenueChart?.destroy();
      revenueChart = new Chart(document.getElementById('revenueChart'), {
        type: 'bar',
        data: {
          labels: d.revenueByWeek.map(x => x.label),
          datasets: [{ label: 'Выручка, ₽', data: d.revenueByWeek.map(x => x.sum), backgroundColor: '#6c5ce7' }]
        },
        options: { plugins: { legend: { display: false } }, responsive: true }
      });

      hallChart?.destroy();
      hallChart = new Chart(document.getElementById('hallChart'), {
        type: 'doughnut',
        data: {
          labels: d.byHall.map(x => x.name),
          datasets: [{ data: d.byHall.map(x => x.count), backgroundColor: ['#6c5ce7','#00cec9','#fd79a8'] }]
        },
        options: { plugins: { legend: { position: 'bottom' } }, responsive: true }
      });
    }

    async function loadBookings() {
      const r = await fetch('public/api/admin_bookings.php');
      const rows = await r.json();
      const tbody = document.getElementById('tbody');
      const statusMap = { new:'Новая', scheduled:'Съёмка назначена', done:'Завершено', cancelled:'Отменено' };
      tbody.innerHTML = rows.map(b => `
        <tr>
          <td>${escapeHTML(b.full_name || '—')}</td>
          <td>${escapeHTML(b.hall_name)}</td>
          <td>${escapeHTML(b.date_start)}</td>
          <td>${b.total_price} ₽</td>
          <td>
            <select data-id="${b.id}" class="statusSelect">
              ${['new','scheduled','done','cancelled'].map(s =>
                `<option value="${s}" ${s === b.status ? 'selected' : ''}>${statusMap[s]}</option>`
              ).join('')}
            </select>
          </td>
        </tr>
      `).join('');

      document.querySelectorAll('.statusSelect').forEach(sel => {
        sel.onchange = async () => {
          const r = await fetch('public/api/admin_bookings.php', {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'status', id: +sel.dataset.id, status: sel.value })
          });
          const d = await r.json();
          if (d.ok) showToast('Статус обновлён', 'success');
        };
      });
    }

    async function loadHalls() {
      const r = await fetch('public/api/admin_halls.php');
      const rows = await r.json();
      const box = document.getElementById('hallsList');
      box.innerHTML = rows.map(h => `
        <article class="card">
          <h3>${escapeHTML(h.name)}</h3>
          <label>Цена, ₽/час
            <input type="number" min="0" value="${h.base_price}" data-hall-price="${h.id}">
          </label>
          <button class="btn btn-primary" data-save-hall="${h.id}">Сохранить</button>
        </article>
      `).join('');
      box.querySelectorAll('[data-save-hall]').forEach(btn => {
        btn.onclick = async () => {
          const id = +btn.dataset.saveHall;
          const price = +box.querySelector(`[data-hall-price="${id}"]`).value;
          const r = await fetch('public/api/admin_halls.php', {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'price', id, base_price: price })
          });
          const d = await r.json();
          if (d.ok) showToast('Цена обновлена', 'success');
        };
      });
    }

    async function loadServices() {
      const r = await fetch('public/api/admin_services.php');
      const rows = await r.json();
      const box = document.getElementById('servicesList');
      box.innerHTML = rows.map(s => `
        <article class="card">
          <h3>${escapeHTML(s.name)}</h3>
          <label>Цена, ₽
            <input type="number" min="0" value="${s.price}" data-service-price="${s.id}">
          </label>
          <button class="btn btn-primary" data-save-service="${s.id}">Сохранить</button>
        </article>
      `).join('');
      box.querySelectorAll('[data-save-service]').forEach(btn => {
        btn.onclick = async () => {
          const id = +btn.dataset.saveService;
          const price = +box.querySelector(`[data-service-price="${id}"]`).value;
          const r = await fetch('public/api/admin_services.php', {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'price', id, price })
          });
          const d = await r.json();
          if (d.ok) showToast('Цена обновлена', 'success');
        };
      });
    }

    async function loadPromos() {
      const r = await fetch('public/api/admin_promos.php');
      const rows = await r.json();
      const box = document.getElementById('promosList');
      box.innerHTML = rows.map(p => `
        <article class="card">
          <h3>${escapeHTML(p.code)}</h3>
          <p>${p.discount_type === 'percent' ? p.discount_value + '%' : p.discount_value + ' ₽'}</p>
          <p>Использовано: ${p.used_count} / ${p.usage_limit ?? '∞'}</p>
          <p>Действует до: ${p.valid_until || '—'}</p>
          <span class="status ${p.is_active ? 'status-ok' : 'status-cancel'}">${p.is_active ? 'Активен' : 'Отключён'}</span>
        </article>
      `).join('');
    }

    document.getElementById('promoForm').addEventListener('submit', async e => {
      e.preventDefault();
      const f = e.target;
      const payload = {
        code: f.elements.code.value.trim().toUpperCase(),
        discount_type: f.elements.discount_type.value,
        discount_value: +f.elements.discount_value.value,
        valid_until: f.elements.valid_until.value || null,
        usage_limit: f.elements.usage_limit.value ? +f.elements.usage_limit.value : null
      };
      const r = await fetch('public/api/admin_promos.php', {
        method: 'POST', headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
      });
      const d = await r.json();
      if (!d.ok) return showToast(d.error || 'Ошибка', 'error');
      showToast('Промокод создан', 'success');
      f.reset();
      loadPromos();
    });

    async function loadReviews() {
      const r = await fetch('public/api/admin_reviews.php');
      const rows = await r.json();
      const box = document.getElementById('reviewsList');
      if (!rows.length) { box.innerHTML = '<p>Нет отзывов.</p>'; return; }
      box.innerHTML = rows.map(x => `
        <article class="card">
          <h3>${escapeHTML(x.full_name || '—')}</h3>
          <p>${escapeHTML(x.hall_name || '')}</p>
          <p style="color:#f1c40f;">${'★'.repeat(x.rating)}</p>
          <p>${escapeHTML(x.comment || '')}</p>
          <span class="status ${x.status === 'approved' ? 'status-ok' : x.status === 'hidden' ? 'status-cancel' : 'status-new'}">${x.status}</span>
          <div style="display:flex;gap:.5rem;margin-top:.75rem;">
            <button class="btn btn-primary" data-approve="${x.id}">Одобрить</button>
            <button class="btn" data-hide="${x.id}">Скрыть</button>
          </div>
        </article>
      `).join('');

      box.querySelectorAll('[data-approve]').forEach(btn => {
        btn.onclick = async () => {
          await fetch('public/api/admin_reviews.php', {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'approve', id: +btn.dataset.approve })
          });
          loadReviews();
        };
      });
      box.querySelectorAll('[data-hide]').forEach(btn => {
        btn.onclick = async () => {
          await fetch('public/api/admin_reviews.php', {
            method: 'POST', headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'hide', id: +btn.dataset.hide })
          });
          loadReviews();
        };
      });
    }

    loadDashboard();
  </script>
</body>
</html>