// Общие утилиты
document.addEventListener('DOMContentLoaded', () => {
  const user = Auth.current();
  const logoutBtn = document.getElementById('logoutBtn');
  if (logoutBtn) {
    logoutBtn.onclick = e => { e.preventDefault(); Auth.logout(); };
  }

  // На главной: если вошёл — показываем «Личный кабинет»
  const loginLink = document.getElementById('loginLink');
  if (loginLink && user) {
    loginLink.textContent = user.role === 'admin' ? 'Админ-панель' : 'Личный кабинет';
    loginLink.href = user.role === 'admin' ? 'admin.html' : 'cabinet.html';
  }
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