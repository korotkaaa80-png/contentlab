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

// ===== ХЕШИРОВАНИЕ =====
function hashPassword(str) {
  let h = 5381;
  for (let i = 0; i < str.length; i++) {
    h = ((h << 5) + h) ^ str.charCodeAt(i);
  }
  return (h >>> 0).toString(16).padStart(8, '0');
}

// ===== ИНИЦИАЛИЗАЦИЯ СУЩНОСТЕЙ =====
(function initDatabase() {
  const defaults = {
    halls: [
      { id: 'h1', name: 'Зал с циклорамой', basePrice: 2500, description: 'Идеален для предметной и fashion-съёмки', area: '60 м²', height: '3.5 м', equipment: 'Софтбоксы, циклорама 5×6, импульсный свет', rules: 'Без обуви на циклораме. Переобувка обязательна.', photo: 'images/photo_2026-12-04_08-51-14.jpg' },
      { id: 'h2', name: 'Неоновая комната', basePrice: 3000, description: 'RGB-свет и дым-машина', area: '45 м²', height: '3 м', equipment: 'RGB-панели, дым-машина, вентилятор', rules: 'Использование дым-машины строго по согласованию.', photo: 'images/photo_2026-12-04_08-51-24.jpg' },
      { id: 'h3', name: 'Интерьерный зал', basePrice: 2200, description: 'Уютные фотозоны и мягкий свет', area: '50 м²', height: '3.2 м', equipment: 'Постоянный свет, декорации, диван', rules: 'Можно передвигать мебель, возвращать на место.', photo: 'images/photo_2026-12-04_08-51-32.jpg' }
    ],
    services: [
      { id: 's1', name: 'Базовый свет', price: 0 },
      { id: 's2', name: 'Цветной свет RGB', price: 500 },
      { id: 's3', name: 'Дым-машина', price: 1000 }
    ],
    promoCodes: [
      { id: 'p1', code: 'START10', discount: 10, type: 'percent', validUntil: '2027-12-31', limit: 100, used: 0 }
    ],
    notifications: [],
    reviews: []
  };

  for (const [key, val] of Object.entries(defaults)) {
    if (localStorage.getItem('cl_' + key) === null) {
      DB.set(key, val);
    }
  }
})();

// ===== СОЗДАНИЕ АДМИНА =====
(function initAdmin() {
  const users = DB.get('users');
  const hasAdmin = users.some(u => u.role === 'admin' && u.login === 'admin');
  if (!hasAdmin) {
    users.push({
      id: DB.id(),
      login: 'admin',
      passwordHash: hashPassword('admin12345'),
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