<?php
session_start();
require __DIR__ . '/src/bootstrap.php';
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin.php' : 'cabinet.php'));
    exit;
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Вход — ContentLab</title>
  <link rel="stylesheet" href="CSS/style.css">
</head>
<body class="auth-page">
  <main class="auth-card">
    <h1>Вход в систему</h1>
    <form id="loginForm" novalidate>
      <label>Логин
        <input name="login" autocomplete="username">
        <span class="error" data-for="login"></span>
      </label>
      <label>Пароль
        <input name="password" type="password" autocomplete="current-password">
        <span class="error" data-for="password"></span>
      </label>
      <button class="btn btn-primary" type="submit" style="width:100%;">Войти</button>
      <a class="auth-switch" href="register.php">Еще не зарегистрированы? Регистрация</a>
    </form>
  </main>

  <script src="js/common.js"></script>
  <script>
    document.getElementById('loginForm').addEventListener('submit', async e => {
      e.preventDefault();
      const f = e.target;
      f.querySelectorAll('.error').forEach(x => x.textContent = '');

      const login    = f.elements.login.value.trim();
      const password = f.elements.password.value;

      if (!login)    { f.querySelector('[data-for="login"]').textContent = 'Введите логин'; return; }
      if (!password) { f.querySelector('[data-for="password"]').textContent = 'Введите пароль'; return; }

      const res = await fetch('public/api/auth.php?action=login', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({login, password})
      });
      const data = await res.json();
      if (!data.ok) {
        f.querySelector('[data-for="login"]').textContent = data.error || 'Ошибка входа';
        return;
      }
      location.href = data.redirect;
    });
  </script>
</body>
</html>