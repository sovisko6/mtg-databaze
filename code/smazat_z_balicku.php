<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['karta_id'])) {
    try {
        $moje_karty->deleteOne(['_id' => new MongoDB\BSON\ObjectId(trim($_POST['karta_id']))]);
    } catch (Exception $e) {
        die("Chyba při mazání karty: " . $e->getMessage());
    }
}

header('Location: deck.php');
exit;