<?php
session_start();
require __DIR__ . '/src/bootstrap.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$uid = (int)$_SESSION['user_id'];
$pdo = Database::pdo();

$stU = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stU->execute([$uid]);
$user = $stU->fetch();
if (!$user) { session_destroy(); header('Location: login.php'); exit; }
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Личный кабинет — ContentLab</title>
  <link rel="stylesheet" href="CSS/style.css">
</head>
<body>
  <header class="site-header">
    <a href="index.php" class="logo">ContentLab</a>
    <nav>
      <a href="booking.php" class="btn btn-primary">+ Новая заявка</a>
      <a href="logout.php">Выйти</a>
    </nav>
  </header>

  <main class="container" style="padding:2rem 1rem;">
    <h1>Здравствуйте, <?= htmlspecialchars($user['full_name']) ?></h1>

    <div class="tabs" style="display:flex;gap:.5rem;margin-bottom:1.5rem;flex-wrap:wrap;">
      <button class="btn tab-btn btn-primary" data-tab="bookings">Мои заявки</button>
      <button class="btn tab-btn" data-tab="reviews">Мои отзывы</button>
      <button class="btn tab-btn" data-tab="profile">Профиль</button>
    </div>

    <section id="tab-bookings">
      <div id="bookingsList" class="grid-3"></div>
    </section>

    <section id="tab-reviews" style="display:none;">
      <div id="reviewsList" class="grid-3"></div>
    </section>

    <section id="tab-profile" style="display:none;">
      <form id="profileForm" class="card-form" style="max-width:520px;" novalidate>
        <label>ФИО <input name="fullName" readonly value="<?= htmlspecialchars($user['full_name']) ?>" style="background:#f5f6fa;"></label>
        <label>Логин <input name="login" readonly value="<?= htmlspecialchars($user['login']) ?>" style="background:#f5f6fa;"></label>
        <label>Телефон <input name="phone" value="<?= htmlspecialchars($user['phone']) ?>"></label>
        <label>Email <input name="email" type="email" value="<?= htmlspecialchars($user['email']) ?>"></label>
        <fieldset style="border:none;padding:0;margin:1rem 0;">
          <legend style="font-weight:600;margin-bottom:.5rem;">Смена пароля</legend>
          <label>Новый пароль <input name="newPassword" type="password"></label>
          <label>Повторите <input name="confirmPassword" type="password"></label>
        </fieldset>
        <button class="btn btn-primary" type="submit">Сохранить</button>
      </form>
    </section>
  </main>

  <dialog id="reviewDialog" class="modal">
    <form method="dialog" id="reviewForm">
      <h2 id="reviewTitle">Оставить отзыв</h2>
      <label>Оценка
        <select name="rating">
          <option value="5">5</option>
          <option value="4">4</option>
          <option value="3">3</option>
          <option value="2">2</option>
          <option value="1">1</option>
        </select>
      </label>
      <label>Комментарий <textarea name="comment" rows="4"></textarea></label>
      <div class="modal-actions">
        <button value="cancel" class="btn">Отмена</button>
        <button value="save" class="btn btn-primary">Отправить</button>
      </div>
    </form>
  </dialog>

  <script src="js/common.js"></script>
  <script>
    document.querySelectorAll('.tab-btn').forEach(btn => {
      btn.onclick = () => {
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('btn-primary'));
        btn.classList.add('btn-primary');
        ['bookings','reviews','profile'].forEach(t => {
          document.getElementById('tab-' + t).style.display = t === btn.dataset.tab ? '' : 'none';
        });
      };
    });

    const statusLabels = {
      new: 'Новая',
      scheduled: 'Съёмка назначена',
      done: 'Завершено',
      cancelled: 'Отменено'
    };

    let currentBookingId = null;

    async function loadBookings() {
      const r = await fetch('public/api/user_bookings.php');
      const rows = await r.json();
      const box = document.getElementById('bookingsList');
      if (!rows.length) {
        box.innerHTML = '<p>Пока нет заявок. <a href="booking.php">Создать первую</a></p>';
        return;
      }

      box.innerHTML = rows.map(b => {
        const statusClass = 'status-' + (b.status === 'new' ? 'new' : b.status === 'scheduled' ? 'ok' : b.status === 'done' ? 'done' : 'cancel');
        return `
        <article class="card">
          <h3>${escapeHTML(b.hall_name)}</h3>
          <p>${escapeHTML(b.date_start)} · ${b.duration} ч.</p>
          <p><b>${b.total_price} ₽</b></p>
          <span class="status ${statusClass}">${statusLabels[b.status] || b.status}</span>
          <div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.75rem;">
            ${b.status === 'new' ? `<button class="btn" data-cancel="${b.id}">Отменить</button>` : ''}
            ${b.status === 'done' ? `<button class="btn btn-primary" data-review="${b.id}">Оставить отзыв</button>` : ''}
          </div>
        </article>`;
      }).join('');

      box.querySelectorAll('[data-cancel]').forEach(btn => {
        btn.onclick = async () => {
          const r = await fetch('public/api/user_bookings.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'cancel', id: +btn.dataset.cancel })
          });
          const d = await r.json();
          if (d.ok) { showToast('Заявка отменена', 'success'); loadBookings(); }
          else showToast(d.error || 'Ошибка', 'error');
        };
      });

      box.querySelectorAll('[data-review]').forEach(btn => {
        btn.onclick = () => {
          currentBookingId = +btn.dataset.review;
          document.getElementById('reviewForm').reset();
          document.getElementById('reviewDialog').showModal();
        };
      });
    }

    document.getElementById('reviewForm').addEventListener('submit', async e => {
      e.preventDefault();
      const dlg = document.getElementById('reviewDialog');
      if (e.submitter && e.submitter.value === 'cancel') { dlg.close(); return; }
      const f = e.target;
      const r = await fetch('public/api/reviews.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({
          booking_id: currentBookingId,
          rating: +f.elements.rating.value,
          comment: f.elements.comment.value.trim()
        })
      });
      const d = await r.json();
      dlg.close();
      if (!d.ok) return showToast(d.error || 'Ошибка', 'error');
      showToast('Отзыв отправлен на модерацию', 'success');
      loadBookings();
      loadReviews();
    });

    async function loadReviews() {
      const r = await fetch('public/api/user_reviews.php');
      const rows = await r.json();
      const box = document.getElementById('reviewsList');
      if (!rows.length) { box.innerHTML = '<p>У вас пока нет отзывов.</p>'; return; }
      const revStatus = { pending: 'На модерации', approved: 'Опубликован', hidden: 'Скрыт' };
      box.innerHTML = rows.map(x => `
        <article class="card">
          <h3>${escapeHTML(x.hall_name)}</h3>
          <p style="color:#f1c40f;">${'★'.repeat(x.rating)}</p>
          <p>${escapeHTML(x.comment || '')}</p>
          <small style="color:var(--muted);">Статус: ${revStatus[x.status] || x.status}</small>
        </article>
      `).join('');
    }

    document.getElementById('profileForm').addEventListener('submit', async e => {
      e.preventDefault();
      const f = e.target;
      const payload = {
        phone: f.elements.phone.value.trim(),
        email: f.elements.email.value.trim(),
        newPassword: f.elements.newPassword.value,
        confirmPassword: f.elements.confirmPassword.value
      };
      if (payload.newPassword && payload.newPassword !== payload.confirmPassword) {
        return showToast('Пароли не совпадают', 'error');
      }
      const r = await fetch('public/api/profile.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
      });
      const d = await r.json();
      if (!d.ok) return showToast(d.error || 'Ошибка', 'error');
      showToast('Профиль обновлён', 'success');
      f.elements.newPassword.value = '';
      f.elements.confirmPassword.value = '';
    });

    loadBookings();
    loadReviews();
  </script>
</body>
</html>