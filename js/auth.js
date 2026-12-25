const Auth = {
  current() {
    const id = localStorage.getItem('cl_session');
    if (!id) return null;
    return DB.get('users').find(u => u.id === id) || null;
  },
  logout() {
    localStorage.removeItem('cl_session');
    location.href = 'index.html';
  },
  register(data) {
    const users = DB.get('users');
    if (users.some(u => u.login.toLowerCase() === data.login.toLowerCase()))
      throw new Error('Логин уже занят');
    const user = {
      id: DB.id(),
      login: data.login,
      passwordHash: hashPassword(data.password),
      fullName: data.fullName,
      phone: data.phone,
      email: data.email,
      role: 'user',
      consentPD: true,
      createdAt: new Date().toISOString()
    };
    users.push(user);
    DB.set('users', users);
    return user;
  },
  login(login, password) {
    const hash = hashPassword(password);
    const user = DB.get('users').find(
      u => u.login.toLowerCase() === login.toLowerCase() && u.passwordHash === hash
    );
    if (!user) throw new Error('Неверный логин или пароль');
    localStorage.setItem('cl_session', user.id);
    return user;
  }
};