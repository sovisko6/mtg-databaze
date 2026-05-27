<?php
session_start();
require_once __DIR__ . '/vendor/autoload.php';

try {
    $client = new MongoDB\Client("mongodb://admin:admin@mongo:27017/kockyDB?authSource=admin");
    $db = $client->kockyDB; 

    $kolekce = $db->kocky;
    $kolekce_karty = $db->Karty;
    $moje_karty = $db->MujBalicek;
} catch (Exception $e) {
    die("Chyba připojení k MongoDB: " . $e->getMessage());
}

try {
    $redis = new Redis();
    $redis->connect('redis', 6379);
} catch (Exception $e) {
    $redis = new class {
        public function incr($k) {}
        public function get($k) { return 0; }
    };
}

if (!isset($_SESSION["navstivel"])) {
    $redis->incr("celkovy_pocet_navstev");
    $_SESSION["navstivel"] = true;
}