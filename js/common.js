<<<<<<< HEAD
// Общие утилиты + XSS-защита + центр уведомлений + кастомные алерты
window.escapeHTML = function(str) {
  if (str === null || str === undefined) return '';
  return String(str).replace(/[&<>'"]/g, tag => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    "'": '&#39;',
    '"': '&quot;'
  }[tag] || tag));
};

// ===== Кастомные уведомления (Toast) =====
window.showToast = function(message, type = 'info') {
  const container = document.getElementById('toast-container');
  if (!container) return;

  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.textContent = message;
  container.appendChild(toast);

  // Анимация появления
  setTimeout(() => toast.classList.add('show'), 10);

  // Удаление через 3.5 секунды
  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 300);
  }, 3500);
};

// ===== Кастомный confirm =====
window.showConfirm = function(message, onConfirm) {
  const overlay = document.createElement('div');
  overlay.className = 'confirm-overlay';
  overlay.innerHTML = `
    <div class="confirm-box">
      <h3>Подтвердите действие</h3>
      <p>${escapeHTML(message)}</p>
      <div class="confirm-actions">
        <button class="btn" id="confCancel">Отмена</button>
        <button class="btn btn-primary" id="confOk">Да, продолжить</button>
      </div>
    </div>
  `;
  document.body.appendChild(overlay);
  
  // Принудительный рендер для анимации
  requestAnimationFrame(() => overlay.classList.add('is-active'));

  overlay.querySelector('#confCancel').onclick = () => {
    overlay.classList.remove('is-active');
    setTimeout(() => overlay.remove(), 200);
  };

  overlay.querySelector('#confOk').onclick = () => {
    overlay.classList.remove('is-active');
    setTimeout(() => overlay.remove(), 200);
    if (onConfirm) onConfirm();
  };
};

// ===== Основная инициализация =====
document.addEventListener('DOMContentLoaded', () => {
  // 1. Создаем контейнер для тостов, если его нет
  if (!document.getElementById('toast-container')) {
    const container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }

  const user = Auth.current();

  // 2. Кнопка "Выйти"
=======
// Общие утилиты
document.addEventListener('DOMContentLoaded', () => {
  const user = Auth.current();
>>>>>>> c8facae14dbe8518b882f100a2349812390cd2f6
  const logoutBtn = document.getElementById('logoutBtn');
  if (logoutBtn) {
    logoutBtn.onclick = e => { e.preventDefault(); Auth.logout(); };
  }

<<<<<<< HEAD
  // 3. Ссылка в шапке (Личный кабинет / Админ-панель)
=======
  // На главной: если вошёл — показываем «Личный кабинет»
>>>>>>> c8facae14dbe8518b882f100a2349812390cd2f6
  const loginLink = document.getElementById('loginLink');
  if (loginLink && user) {
    loginLink.textContent = user.role === 'admin' ? 'Админ-панель' : 'Личный кабинет';
    loginLink.href = user.role === 'admin' ? 'admin.html' : 'cabinet.html';
  }
<<<<<<< HEAD

  // 4. Центр уведомлений (колокольчик)
  if (user && user.role === 'user') {
    const nav = document.querySelector('.site-header nav');
    if (nav) {
      const bell = document.createElement('a');
      bell.href = '#';
      bell.id = 'notifBell';
      bell.style.cssText = 'position:relative;font-size:1.2rem;text-decoration:none;';
      bell.innerHTML = '🔔';

      const badge = document.createElement('span');
      badge.id = 'notifBadge';
      badge.style.cssText = 'position:absolute;top:-4px;right:-10px;background:#e74c3c;color:#fff;border-radius:50%;padding:1px 6px;font-size:10px;font-weight:bold;display:none;';
      bell.appendChild(badge);

      const dropdown = document.createElement('div');
      dropdown.id = 'notifDropdown';
      dropdown.style.cssText = 'display:none;position:fixed;top:64px;right:20px;background:#fff;border:1px solid #dfe6e9;box-shadow:0 4px 16px rgba(0,0,0,.12);padding:12px;width:320px;max-width:90vw;z-index:1000;border-radius:10px;max-height:400px;overflow-y:auto;';

      const updateNotifs = () => {
        const notifs = DB.get('notifications').filter(n => n.userId === user.id);
        const unread = notifs.filter(n => !n.isRead);
        badge.textContent = unread.length;
        badge.style.display = unread.length ? 'block' : 'none';

        dropdown.innerHTML = '<h4 style="margin:0 0 10px;">Уведомления</h4>' +
          (notifs.length
            ? notifs.slice().reverse().map(n => `
                <div style="padding:8px 0;border-bottom:1px solid #eee;font-size:.9rem;${n.isRead ? 'color:#999;' : 'font-weight:600;'}">
                  ${escapeHTML(n.text)}<br>
                  <small style="color:#aaa;">${new Date(n.createdAt).toLocaleString('ru-RU')}</small>
                </div>`).join('')
            : '<p style="font-size:.9rem;color:#777;">Нет уведомлений</p>');
      };

      bell.onclick = e => {
        e.preventDefault();
        e.stopPropagation();
        const open = dropdown.style.display === 'block';
        dropdown.style.display = open ? 'none' : 'block';
        if (!open) {
          const notifs = DB.get('notifications');
          notifs.forEach(n => { if (n.userId === user.id) n.isRead = true; });
          DB.set('notifications', notifs);
          updateNotifs();
        }
      };

      document.addEventListener('click', e => {
        if (!bell.contains(e.target) && !dropdown.contains(e.target)) {
          dropdown.style.display = 'none';
        }
      });

      nav.insertBefore(bell, nav.firstChild);
      document.body.appendChild(dropdown);
      updateNotifs();
    }
  }
});
=======
});
// ===== Функция для красивых всплывающих уведомлений =====
function showToast(message, type = 'success') {
  // Создаем контейнер, если его еще нет
  let container = document.querySelector('.toast-container');
  if (!container) {
    container = document.createElement('div');
    container.className = 'toast-container';
    document.body.appendChild(container);
  }

  // Иконки для разных типов
  const icons = {
    success: '✅',
    error: '❌',
    warning: '⚠️',
    info: 'ℹ️'
  };

  // Создаем само уведомление
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.innerHTML = `
    <span class="toast-icon">${icons[type] || icons.success}</span>
    <span class="toast-text">${message}</span>
    <button class="toast-close">&times;</button>
  `;

  container.appendChild(toast);

  // Плавное появление (срабатывает небольшая задержка для анимации)
  setTimeout(() => toast.classList.add('show'), 10);

  // Функция удаления
  const removeToast = () => {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 300);
  };

  // Закрытие по клику на крестик
  toast.querySelector('.toast-close').onclick = removeToast;

  // Автоматическое скрытие через 4 секунды
  setTimeout(removeToast, 4000);
}
>>>>>>> c8facae14dbe8518b882f100a2349812390cd2f6
