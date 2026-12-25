window.escapeHTML = function(str) {
  if (str === null || str === undefined) return '';
  return String(str).replace(/[&<>'"]/g, tag => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;'
  }[tag] || tag));
};

window.showToast = function(message, type = 'info') {
  const container = document.getElementById('toast-container');
  if (!container) return;
  const toast = document.createElement('div');
  toast.className = `toast toast-${type}`;
  toast.textContent = message;
  container.appendChild(toast);
  setTimeout(() => toast.classList.add('show'), 10);
  setTimeout(() => {
    toast.classList.remove('show');
    setTimeout(() => toast.remove(), 300);
  }, 3500);
};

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

document.addEventListener('DOMContentLoaded', () => {
  if (!document.getElementById('toast-container')) {
    const container = document.createElement('div');
    container.id = 'toast-container';
    document.body.appendChild(container);
  }
});