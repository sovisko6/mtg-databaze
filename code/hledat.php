<?php
require_once 'db.php';

$vysledky = [];
$chyba = null;
$odeslano = false;

$pocet = $redis->incr("pocet_navstev_hledat");
$celkovy_pocet = $redis->get("celkovy_pocet_navstev") ?: 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['nazev'])) {
    $odeslano = true;

    try {
        $kurzor = $kolekce_karty->find(['name' => new MongoDB\BSON\Regex(trim($_POST['nazev']), 'i')]);
        $docasne_vysledky = [];

        foreach ($kurzor as $dokument) {
            $karta = (array)$dokument;
            $nazev = $karta['name'];
            $jazyk = $karta['lang'] ?? $karta['language'] ?? 'en';

            if (!isset($docasne_vysledky[$nazev]) || ($jazyk === 'en' && ($docasne_vysledky[$nazev]['lang'] ?? $docasne_vysledky[$nazev]['language'] ?? '') !== 'en')) {
                $karta['_id'] = (string)$karta['_id'];
                $docasne_vysledky[$nazev] = $karta;
            }
        }
        $vysledky = array_values($docasne_vysledky);

    } catch (Exception $e) {
        $chyba = "Chyba při komunikaci s databází: " . $e->getMessage();
    }
}

include 'hlavicka.php';
?>

<hgroup>
    <h1>Vyhledávač karet</h1>
    <p style="color: #888;">Návštěv zde: <?= (int)$pocet ?> | Celkem na webu: <?= (int)$celkovy_pocet ?></p>
</hgroup>

<div style="max-width: 500px; background-color: #2b2b2b; padding: 25px; border-radius: 10px; border: 1px solid #444; margin-top: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.3);">
    <h3 style="margin-top: 0; color: #fff; border-bottom: 1px solid #444; padding-bottom: 10px;">Hledání karty podle názvu</h3>
    <form action="hledat.php" method="POST" style="margin-bottom: 0;">
        <label style="display: block; margin-bottom: 5px; font-size: 0.9rem; color: #bbb;">Zadej název karty nebo jeho část:</label>
        <input type="text" name="nazev" placeholder="Např. Black Lotus, Ajani..." required>
        <button type="submit" style="background-color: #0275d8; color: white; margin-top: 10px;">🔍 Vyhledat kartu</button>
    </form>
</div>

<?php if ($chyba): ?>
    <div style="background-color: #d9534f; color: white; padding: 15px; border-radius: 5px; margin-top: 20px;">
        <strong>CHYBA:</strong> <?= htmlspecialchars($chyba) ?>
    </div>
<?php endif; ?>

<?php if (!empty($vysledky)): ?>
    <h2 style="margin-top: 40px; border-bottom: 1px solid #333; padding-bottom: 10px;">Nalezené karty:</h2>
    
    <div class="karty-grid">
        <?php foreach ($vysledky as $index => $karta): ?>
            <div class="karta">
                <h3 style="font-size: 1.2rem; margin-bottom: 5px;"><?= htmlspecialchars($karta['name'] ?? '') ?></h3>
                <p style="font-size: 0.8rem; color: #666; margin-bottom: 12px;">Výsledek č. <?= $index + 1 ?></p>

                <?php if (!empty($karta['image_url'])): ?>
                    <img src="<?= htmlspecialchars($karta['image_url']) ?>" alt="<?= htmlspecialchars($karta['name'] ?? '') ?>">
                <?php endif; ?>

                <div style="background: #1e1e1e; padding: 12px; border-radius: 6px; margin-bottom: 15px; font-size: 0.9rem; flex-grow: 1; display: flex; flex-direction: column; gap: 6px;">
                    <div><strong>Typ:</strong> <?= htmlspecialchars($karta['type_line'] ?? '') ?></div>
                    <div><strong>Mana cost:</strong> <?= htmlspecialchars($karta['mana_cost'] ?? 'Zdarma') ?></div>
                    
                    <?php if (!empty($karta['power']) && !empty($karta['toughness'])): ?>
                        <div><strong>P/T (Síla/Odolnost):</strong> <?= htmlspecialchars($karta['power']) ?> / <?= htmlspecialchars($karta['toughness']) ?></div>
                    <?php endif; ?>
                    
                    <div><strong>Edice:</strong> <?= htmlspecialchars($karta['set_name'] ?? '-') ?> (<span style="color: #aaa; font-size: 0.8rem; font-weight: bold;"><?= htmlspecialchars(strtoupper($karta['rarity'] ?? '')) ?></span>)</div>
                    
                    <div style="margin-top: 5px; flex-grow: 1;">
                        <strong style="font-size: 0.85rem; color: #888;">Schopnosti (Oracle Text):</strong>
                        <?php if (!empty($karta['oracle_text'])): ?>
                            <pre style="white-space: pre-wrap; font-style: italic; background-color: #2b2b2b; color: #ccc; padding: 8px; border-radius: 4px; font-size: 0.8rem; margin: 4px 0 0 0; border: 1px solid #333; max-height: 150px; overflow-y: auto;"><?= htmlspecialchars($karta['oracle_text']) ?></pre>
                        <?php else: ?>
                            <p style="font-style: italic; color: #555; margin: 4px 0 0 0; font-size: 0.8rem;">Tato karta nemá žádný speciální text.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <form action="ulozit.php" method="POST" class="form-odstranit" style="margin: 0;">
                    <input type="hidden" name="karta_id" value="<?= (string)$karta['_id'] ?>">
                    <input type="hidden" name="karta_name" value="<?= htmlspecialchars($karta['name'] ?? '') ?>">
                    <button type="submit" style="background-color: #5cb85c; color: white;">
                        💚 Uložit do balíčku
                    </button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>

<?php elseif ($odeslano): ?>
    <div style="text-align: center; margin-top: 40px; padding: 40px; background: #222; border-radius: 10px;">
        <h3 style="color: #666; margin: 0;">Karta nebyla nalezena.</h3>
        <p style="color: #444; margin: 5px 0 0 0;">Zkuste zadat méně znaků nebo zkontrolujte překlepy.</p>
    </div>
<?php endif; ?>

<?php include 'paticka.php'; ?>