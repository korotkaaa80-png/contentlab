<?php
session_start();
require __DIR__ . '/src/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Регистрация — ContentLab</title>
  <link rel="stylesheet" href="CSS/style.css">
</head>
<body class="auth-page">
  <main class="auth-card">
    <h1>Создать аккаунт</h1>
    <form id="regForm" novalidate>
      <label>Логин (латиница и цифры, ≥ 6)
        <input name="login" autocomplete="username" required>
      </label>
      <label>Пароль (≥ 8 символов)
        <input name="password" type="password" autocomplete="new-password" required>
      </label>
      <label>ФИО
        <input name="fullName" required>
      </label>
      <label>Телефон
        <input name="phone" placeholder="+7(999)123-45-67" required>
      </label>
      <label>Email
        <input name="email" type="email" required>
      </label>
      <label class="checkbox-row">
        <input type="checkbox" name="consentPD">
        <span>Я даю согласие на обработку персональных данных</span>
      </label>
      <button class="btn btn-primary" type="submit" style="width:100%;">Создать пользователя</button>
      <a class="auth-switch" href="login.php">Уже зарегистрированы? Войти</a>
    </form>
  </main>

  <script src="js/common.js"></script>
  <script>
    document.getElementById('regForm').addEventListener('submit', async e => {
      e.preventDefault();
      const f = e.target;
      const payload = {
        login:     f.elements.login.value.trim(),
        password:  f.elements.password.value,
        fullName:  f.elements.fullName.value.trim(),
        phone:     f.elements.phone.value.trim(),
        email:     f.elements.email.value.trim(),
        consentPD: f.elements.consentPD.checked
      };

      const res = await fetch('public/api/auth.php?action=register', {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(payload)
      });
      const data = await res.json();
      if (!data.ok) { showToast(data.error || 'Ошибка', 'error'); return; }
      showToast('Пользователь успешно создан!', 'success');
      setTimeout(() => location.href = 'login.php', 1500);
    });
  </script>
</body>
</html>