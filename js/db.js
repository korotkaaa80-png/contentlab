// «База данных» на localStorage
const DB = {
  get(key, fallback = []) {
    try {
      const raw = localStorage.getItem('cl_' + key);
      return raw ? JSON.parse(raw) : fallback;
    } catch { return fallback; }
  },
  set(key, value) {
    localStorage.setItem('cl_' + key, JSON.stringify(value));
  },
  id() {
    return Date.now().toString(36) + Math.random().toString(36).slice(2, 7);
  }
};

// ===== ФУНКЦИЯ ХЕШИРОВАНИЯ (синхронная, работает везде) =====
function hashPassword(str) {
  let h = 5381;
  for (let i = 0; i < str.length; i++) {
    h = ((h << 5) + h) ^ str.charCodeAt(i);
  }
  return (h >>> 0).toString(16).padStart(8, '0');
}

// ===== СОЗДАНИЕ АДМИНА ПРИ ПЕРВОМ ЗАПУСКЕ =====
(function initAdmin() {
  const users = DB.get('users');
  const hasAdmin = users.some(u => u.role === 'admin' && u.login === 'admin');
  if (!hasAdmin) {
    users.push({
      id: DB.id(),
      login: 'admin',
      passwordHash: hashPassword('admin12345'), // ← хеш считается здесь же
      fullName: 'Администратор',
      phone: '+7(900)000-00-00',
      email: 'admin@contentlab.ru',
      role: 'admin',
      consentPD: true,
      createdAt: new Date().toISOString()
    });
    DB.set('users', users);
    console.log('[ContentLab] Админ создан. Логин: admin, пароль: admin12345');
  }
})();