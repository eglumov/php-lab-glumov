<?php
require 'vendor/autoload.php';

use App\Auth;
use App\Settings;
use App\View;

$auth = new Auth();

if ($auth->user() !== null) {
    header('Location: index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->checkCsrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Ошибка формы (CSRF). Обновите страницу и повторите.';
    } elseif ($auth->attempt(trim((string)($_POST['login'] ?? '')), (string)($_POST['password'] ?? ''))) {
        header('Location: index.php');
        exit;
    } else {
        $errors[] = 'Неверный логин или пароль.';
    }
}

[$bg, $fg] = Settings::fromCookies();
View::header('Вход', $bg, $fg);

if (isset($_GET['registered'])) {
    echo '<div class="ok">Регистрация прошла успешно. Теперь войдите.</div>';
}
View::errors($errors);
?>
<form method="post" action="login.php">
    <input type="hidden" name="csrf" value="<?= View::e($auth->csrfToken()) ?>">
    <label for="login">Логин</label>
    <input type="text" id="login" name="login" required value="<?= View::e((string)($_POST['login'] ?? '')) ?>">
    <label for="password">Пароль</label>
    <input type="password" id="password" name="password" required>
    <button type="submit">Войти</button>
</form>
<p>Нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
<?php View::footer();
