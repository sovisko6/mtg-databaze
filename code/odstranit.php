<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['id'])) {
    try {
        $kolekce->deleteOne(['_id' => new MongoDB\BSON\ObjectId(trim($_POST['id']))]);
    } catch (Exception $e) {
        die("Chyba při adopci: " . $e->getMessage());
    }
}

header('Location: kocky.php');
exit;