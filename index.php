<?php
require 'vendor/autoload.php';

use App\Auth;
use App\View;

$auth = new Auth();
$user = $auth->user();

if ($user === null) {
    header('Location: login.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->checkCsrf($_POST['csrf'] ?? null)) {
        $errors[] = 'Ошибка формы (CSRF). Обновите страницу и повторите.';
    } else {
        $errors = $auth->updateSettings(
            (int)$user['id'],
            (string)($_POST['bg_color'] ?? ''),
            (string)($_POST['font_color'] ?? '')
        );
        if (!$errors) {
            header('Location: index.php?saved=1');
            exit;
        }
    }
}

View::header('Личный кабинет', $user['bg_color'], $user['font_color']);

echo '<p>Здравствуйте, <b>' . View::e($user['login']) . '</b>!</p>';

if ($auth->via() === 'remember') {
    echo '<div class="ok">Вы вошли автоматически: сессия восстановлена по cookie <code>remember</code>.</div>';
}
if (isset($_GET['saved'])) {
    echo '<div class="ok">Настройки сохранены в БД и переданы в cookie.</div>';
}
View::errors($errors);
?>
<form method="post" action="index.php">
    <h3>Настройки страницы</h3>
    <input type="hidden" name="csrf" value="<?= View::e($auth->csrfToken()) ?>">
    <label for="bg">Цвет фона</label>
    <input type="color" id="bg" name="bg_color" value="<?= View::e($user['bg_color']) ?>">
    <label for="fg">Цвет шрифта</label>
    <input type="color" id="fg" name="font_color" value="<?= View::e($user['font_color']) ?>">
    <div><button type="submit">Сохранить настройки</button></div>
</form>

<form method="post" action="logout.php">
    <input type="hidden" name="csrf" value="<?= View::e($auth->csrfToken()) ?>">
    <button type="submit">Выйти</button>
</form>

<h3>Cookie, пришедшие в этом запросе (видит сервер)</h3>
<table>
    <tr><th>Имя</th><th>Значение</th></tr>
    <?php foreach ($_COOKIE as $name => $value): ?>
        <tr>
            <td><?= View::e((string)$name) ?></td>
            <td><?= View::e($name === Auth::COOKIE_REMEMBER ? substr((string)$value, 0, 8) . '… (скрыто)' : (string)$value) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<h3>Cookie, доступные JavaScript на клиенте</h3>
<p><code id="js-cookies"></code></p>
<p><small>Сессионная cookie и <code>remember</code> помечены HttpOnly, поэтому JavaScript их не видит; цвета — видит.</small></p>
<script>
    document.getElementById('js-cookies').textContent = document.cookie || '(пусто)';
</script>
<?php View::footer();
