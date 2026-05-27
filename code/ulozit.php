<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['karta_id'])) {
    try {
        if ($karta = $kolekce_karty->findOne(['_id' => trim($_POST['karta_id'])])) {
            $karta = (array) $karta;
            unset($karta['_id']);
            $moje_karty->insertOne($karta);
        }
    } catch (Exception $e) {
        die("Chyba při ukládání do balíčku: " . $e->getMessage());
    }
}

header('Location: deck.php');
exit;