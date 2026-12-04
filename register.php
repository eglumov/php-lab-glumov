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
    } else {
        $errors = $auth->register(
            trim((string)($_POST['login'] ?? '')),
            (string)($_POST['password'] ?? ''),
            (string)($_POST['password2'] ?? ''),
            (string)($_POST['bg_color'] ?? ''),
            (string)($_POST['font_color'] ?? '')
        );
        if (!$errors) {
            header('Location: login.php?registered=1');
            exit;
        }
    }
}

[$bg, $fg] = Settings::fromCookies();
View::header('Регистрация', $bg, $fg);
View::errors($errors);
?>
<form method="post" action="register.php">
    <input type="hidden" name="csrf" value="<?= View::e($auth->csrfToken()) ?>">
    <label for="login">Логин (латиница, цифры, _)</label>
    <input type="text" id="login" name="login" required value="<?= View::e((string)($_POST['login'] ?? '')) ?>">
    <label for="password">Пароль (не короче 6 символов)</label>
    <input type="password" id="password" name="password" required>
    <label for="password2">Повторите пароль</label>
    <input type="password" id="password2" name="password2" required>
    <label for="bg">Цвет фона страницы</label>
    <input type="color" id="bg" name="bg_color" value="<?= View::e((string)($_POST['bg_color'] ?? Settings::DEFAULT_BG)) ?>">
    <label for="fg">Цвет шрифта</label>
    <input type="color" id="fg" name="font_color" value="<?= View::e((string)($_POST['font_color'] ?? Settings::DEFAULT_FG)) ?>">
    <button type="submit">Зарегистрироваться</button>
</form>
<p>Уже есть аккаунт? <a href="login.php">Войти в аккаунт</a></p>
<?php View::footer();
