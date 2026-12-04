<?php
require 'vendor/autoload.php';

use App\Auth;

$auth = new Auth();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $auth->checkCsrf($_POST['csrf'] ?? null)) {
    $auth->logout();
}

header('Location: login.php');
exit;
