<?php
require_once 'db.php';

$pocet = $redis->incr("pocet_navstev");  
$celkovy_pocet = $redis->get("celkovy_pocet_navstev") ?: 0;

include 'hlavicka.php'; 
?>

<hgroup>
    <h1>Vítej v NoSQL aplikaci</h1>
    <p style="color: #888;">Návštěv této stránky: <?= (int)$pocet ?> | Celkem návštěv celého webu: <?= (int)$celkovy_pocet ?></p>
</hgroup>

<p style="margin-top: 20px; color: #bbb; max-width: 800px;">
    Tento projekt kombinuje bleskovou cache paměť <strong>Redis</strong> (pro počítání návštěv) a dokumentovou databázi <strong>MongoDB</strong> (pro správu Magic karet a kočičího útulku). Vyber si níže, do které sekce chceš přejít.
</p>

<div class="karty-grid" style="margin-top: 40px;">

    <div class="karta" style="text-align: center;">
        <div style="font-size: 3.5rem; margin-bottom: 15px;">🔍</div>
        <h3 style="margin-bottom: 10px;">Hledat karty</h3>
        <p style="flex-grow: 1;">Vyhledávej karty Magic: The Gathering pomocí regulárních výrazů přímo v databázi MongoDB.</p>
        <a href="hledat.php" class="form-odstranit" style="text-decoration: none;">
            <button style="background-color: #0275d8; color: white;">Otevřít hledání</button>
        </a>
    </div>

    <div class="karta" style="text-align: center;">
        <div style="font-size: 3.5rem; margin-bottom: 15px;">⚔️</div>
        <h3 style="margin-bottom: 10px;">Můj balíček</h3>
        <p style="flex-grow: 1;">Tvůj osobní decklist. Můžeš zde upravovat názvy jednotlivých karet nebo je z balíčku mazat.</p>
        <a href="deck.php" class="form-odstranit" style="text-decoration: none;">
            <button style="background-color: #5cb85c; color: white;">Zobrazit balíček</button>
        </a>
    </div>

    <div class="karta" style="text-align: center;">
        <div style="font-size: 3.5rem; margin-bottom: 15px;">🐱</div>
        <h3 style="margin-bottom: 10px;">Adopce koček</h3>
        <p style="flex-grow: 1;">Druhá kolekce v MongoDB. Přidávej nové kočky do systému nebo je kliknutím adoptuj (smaž).</p>
        <a href="kocky.php" class="form-odstranit" style="text-decoration: none;">
            <button style="background-color: #f0ad4e; color: white;">Útulek koček</button>
        </a>
    </div>

</div>