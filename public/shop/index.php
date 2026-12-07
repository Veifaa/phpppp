<?php
session_start();
require __DIR__ . '/../../lib/db.php';
require __DIR__ . '/../../lib/Basket.php';
$db = getDb();
$basket = new Basket();
$page = $_GET['page'] ?? 'catalog';
if (!in_array($page, ['catalog','basket','admin'], true)) $page = 'catalog';
if (!isset($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function token() { echo '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">'; }
function admin() { return isset($_SESSION['admin']); }
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(400); exit('Ошибка формы'); }
    $act = $_POST['act'] ?? '';
    $id = (int)($_POST['id'] ?? 0);
    try {
        if ($act === 'add') {
            $q = $db->prepare('SELECT id FROM books WHERE id=?'); $q->execute([$id]);
            if ($q->fetch()) { $basket->add($id); $msg = 'Добавлено в корзину'; }
        } elseif ($act === 'remove') { $basket->remove($id); }
        elseif ($act === 'count') { $basket->change($id, (int)($_POST['n'] ?? 1)); }
        elseif ($act === 'order') {
            $name = trim($_POST['name'] ?? ''); $items = $basket->items($db);
            if (!$items || $name === '') $msg = 'Заполните имя и корзину';
            else {
                $total = array_sum(array_column($items, 'sum'));
                $q = $db->prepare('INSERT INTO orders(customer,items,total,created) VALUES (?,?,?,?)');
                $q->execute([$name,json_encode($items,JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),$total,date('Y-m-d H:i:s')]);
                $msg = 'Заказ №'.$db->lastInsertId().' сохранен'; $basket->clear();
            }
        } elseif ($act === 'login') {
            $q=$db->prepare('SELECT * FROM admins WHERE name=?'); $q->execute([trim($_POST['name']??'')]); $a=$q->fetch();
            if ($a && password_verify($_POST['pass']??'', $a['password'])) { session_regenerate_id(true); $_SESSION['admin']=$a['id']; $msg='Вход выполнен'; }
            else $msg='Неверный логин или пароль';
        } elseif ($act === 'logout') { unset($_SESSION['admin']); session_regenerate_id(true); }
        elseif (admin() && $act === 'newbook') {
            $title=trim($_POST['title']??''); $author=trim($_POST['author']??''); $price=(int)($_POST['price']??0);
            if (!$title || !$author || $price<=0) $msg='Проверьте данные книги';
            else { $q=$db->prepare('INSERT INTO books(title,author,price) VALUES (?,?,?)'); $q->execute([$title,$author,$price]); $msg='Книга добавлена'; }
        } elseif (admin() && $act === 'newadmin') {
            $name=trim($_POST['name']??''); $pass=$_POST['pass']??'';
            if (!$name || strlen($pass)<6) $msg='Пароль должен быть не короче 6 символов';
            else { $q=$db->prepare('INSERT INTO admins(name,password) VALUES (?,?)'); $q->execute([$name,password_hash($pass,PASSWORD_DEFAULT)]); $msg='Админ добавлен'; }
        } elseif (admin() && $act === 'deladmin' && $id !== (int)$_SESSION['admin']) {
            $q=$db->prepare('DELETE FROM admins WHERE id=?'); $q->execute([$id]); $msg='Админ удален';
        } else { $msg = 'Действие недоступно'; }
    } catch (Throwable $e) { $msg = 'Ошибка при выполнении операции'; }
}
?>
<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Книжный магазин</title><link rel="stylesheet" href="../style.css"></head><body>
<header><strong>Книжный магазин</strong><a href="?page=catalog">Каталог</a><a href="?page=basket">Корзина</a><a href="?page=admin">Админка</a><a href="../">Все практики</a></header>
<main><p class="msg" role="status"><?= h($msg) ?></p>
<?php if ($page === 'catalog'): ?>
<h1>Каталог книг</h1><section class="grid">
<?php foreach ($db->query('SELECT * FROM books ORDER BY id') as $b): ?>
<article class="card"><h2><?= h($b['title']) ?></h2><p><?= h($b['author']) ?></p><p><strong><?= h($b['price']) ?> руб.</strong></p><form method="post"><?php token(); ?><input type="hidden" name="id" value="<?= h($b['id']) ?>"><button name="act" value="add">В корзину</button></form></article>
<?php endforeach; ?></section>
<?php elseif ($page === 'basket'): ?>
<h1>Корзина</h1><?php $items=$basket->items($db); if (!$items): ?><p>Корзина пустая</p><?php else: ?>
<?php foreach ($items as $b): ?><article class="box"><strong><?= h($b['title']) ?></strong><p><?= h($b['sum']) ?> руб.</p><form method="post" class="row"><?php token(); ?><input type="hidden" name="id" value="<?= h($b['id']) ?>"><label>Количество <input type="number" name="n" min="1" max="99" value="<?= h($b['count']) ?>"></label><button name="act" value="count">Изменить</button><button name="act" value="remove">Удалить</button></form></article><?php endforeach; ?>
<p>Итого: <strong><?= array_sum(array_column($items,'sum')) ?> руб.</strong></p><form method="post" class="box"><?php token(); ?><label>Имя покупателя <input name="name" required maxlength="100"></label><button name="act" value="order">Оформить заказ</button></form><?php endif; ?>
<?php elseif ($page === 'admin'): ?><h1>Админка</h1>
<?php if (!admin()): ?><form method="post" class="box"><?php token(); ?><label>Логин <input name="name" required></label><label>Пароль <input type="password" name="pass" required></label><button name="act" value="login">Войти</button></form>
<?php else: ?><form method="post"><?php token(); ?><button name="act" value="logout">Выйти</button></form>
<h2>Добавить книгу</h2><form method="post" class="box"><?php token(); ?><label>Название <input name="title" required></label><label>Автор <input name="author" required></label><label>Цена <input type="number" name="price" min="1" required></label><button name="act" value="newbook">Добавить</button></form>
<h2>Заказы</h2><?php foreach ($db->query('SELECT * FROM orders ORDER BY id DESC') as $o): ?><article class="box"><p>№<?= h($o['id']) ?> от <?= h($o['created']) ?>, <?= h($o['customer']) ?>, <?= h($o['total']) ?> руб.</p><ul><?php foreach (json_decode($o['items'],true) as $item): ?><li><?= h($item['title']) ?> × <?= h($item['count']) ?></li><?php endforeach; ?></ul></article><?php endforeach; ?>
<h2>Администраторы</h2><?php foreach($db->query('SELECT id,name FROM admins') as $user): ?><form method="post" class="row"><?php token(); ?><input type="hidden" name="id" value="<?= h($user['id']) ?>"><span><?= h($user['name']) ?></span><?php if ((int)$user['id'] !== (int)$_SESSION['admin']): ?><button name="act" value="deladmin">Удалить</button><?php endif; ?></form><?php endforeach; ?>
<form method="post" class="box"><?php token(); ?><label>Логин нового админа <input name="name" required></label><label>Пароль <input name="pass" type="password" minlength="6" required></label><button name="act" value="newadmin">Добавить админа</button></form><?php endif; ?>
<?php endif; ?></main></body></html>
