<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['karta_id']) && !empty($_POST['nove_jmeno'])) {
    try {
        $moje_karty->updateOne(
            ['_id' => new MongoDB\BSON\ObjectId(trim($_POST['karta_id']))],
            ['$set' => ['name' => trim($_POST['nove_jmeno'])]]
        );
    } catch (Exception $e) {
        die("Chyba při přejmenování karty: " . $e->getMessage());
    }
}

header('Location: deck.php');
exit;