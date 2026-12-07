<?php
function getDb() {
    $db = new PDO('sqlite:' . __DIR__ . '/shop.sqlite');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $db->exec('CREATE TABLE IF NOT EXISTS books (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT NOT NULL, author TEXT NOT NULL, price INTEGER NOT NULL)');
    $db->exec('CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY AUTOINCREMENT, customer TEXT NOT NULL, items TEXT NOT NULL, total INTEGER NOT NULL, created TEXT NOT NULL)');
    $db->exec('CREATE TABLE IF NOT EXISTS admins (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT UNIQUE, password TEXT NOT NULL)');
    $db->exec('CREATE TABLE IF NOT EXISTS setup (id INTEGER PRIMARY KEY)');
    if (!$db->query('SELECT id FROM setup WHERE id=1')->fetch()) {
        $db->beginTransaction();
        try {
            $q = $db->prepare('INSERT INTO books(title,author,price) VALUES (?,?,?)');
            foreach ([['1984','Джордж Оруэлл',550],['Мастер и Маргарита','М. Булгаков',690],['Хоббит','Дж. Р. Р. Толкин',800]] as $b) $q->execute($b);
            $q = $db->prepare('INSERT INTO admins(name,password) VALUES (?,?)');
            $q->execute(['admin', password_hash(getenv('SHOP_ADMIN_PASSWORD') ?: 'admin123', PASSWORD_DEFAULT)]);
            $db->exec('INSERT INTO setup VALUES (1)');
            $db->commit();
        } catch (Throwable $e) { $db->rollBack(); throw $e; }
    }
    return $db;
}
