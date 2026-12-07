<?php
class Basket {
    public function __construct() {
        if (!isset($_SESSION['basket'])) $_SESSION['basket'] = [];
    }
    public function add($id) {
        $_SESSION['basket'][$id] = min(99, ($_SESSION['basket'][$id] ?? 0) + 1);
    }
    public function remove($id) { unset($_SESSION['basket'][$id]); }
    public function change($id, $n) {
        if (!isset($_SESSION['basket'][$id])) return;
        if ($n <= 0) $this->remove($id);
        else $_SESSION['basket'][$id] = min(99, $n);
    }
    public function clear() { $_SESSION['basket'] = []; }
    public function items($db) {
        $out = [];
        $q = $db->prepare('SELECT * FROM books WHERE id=?');
        foreach ($_SESSION['basket'] as $id=>$n) {
            $q->execute([$id]);
            $book = $q->fetch();
            if ($book) {
                $book['count'] = $n;
                $book['sum'] = $n * $book['price'];
                $out[] = $book;
            }
        }
        return $out;
    }
}
