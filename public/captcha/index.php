<?php
session_start();
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = strtoupper(trim($_POST['code'] ?? ''));
    $right = $_SESSION['captcha'] ?? '';
    $msg = $right !== '' && hash_equals($right, $input) ? 'Корректно!' : 'Некорректно, попробуйте еще раз.';
    unset($_SESSION['captcha']);
}
?>
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>CAPTCHA</title><link rel="stylesheet" href="../style.css"></head><body><main>
<a href="../">На главную</a><h1>Проверка CAPTCHA</h1><section class="box">
<img src="image.php?v=<?= time() ?>" width="260" height="85" alt="Картинка с проверочным кодом">
<p>Введите символы с картинки.</p>
<form method="post"><label>Код <input name="code" maxlength="6" required autocomplete="off"></label><button>Проверить</button></form>
<p class="msg" role="status"><?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?></p><a href="index.php">Другая картинка</a></section></main></body></html>
