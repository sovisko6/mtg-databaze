<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['jmeno'], $_POST['barva'], $_POST['vek'])) {
    $kolekce->insertOne([
        "jmeno" => trim($_POST['jmeno']),
        "barva" => trim($_POST['barva']),
        "vek"   => (int)$_POST['vek']
    ]);
    
    header("Location: kocky.php");
    exit;
}

$kocky = $kolekce->find([], ['projection' => ['jmeno' => 1, 'barva' => 1, 'vek' => 1]])->toArray();

$pocet = $redis->incr("pocet_navstev_kocky");
$celkovy_pocet = $redis->get("celkovy_pocet_navstev") ?: 0;

include 'hlavicka.php'; 
?>

<hgroup>
    <h1>Seznam koček k adopci</h1>
    <p style="color: #888;">Návštěv zde: <?= (int)$pocet ?> | Celkem na webu: <?= (int)$celkovy_pocet ?></p>
</hgroup>

<div style="max-width: 500px; background-color: #2b2b2b; padding: 25px; border-radius: 10px; border: 1px solid #444; margin-top: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.3);">
    <h3 style="margin-top: 0; color: #fff; border-bottom: 1px solid #444; padding-bottom: 10px;">Přidat kočku k adopci</h3>
    <form action="kocky.php" method="POST" style="margin-bottom: 0;">
        <label style="display: block; margin-bottom: 5px; font-size: 0.9rem; color: #bbb;">Jméno kočky:</label>
        <input type="text" name="jmeno" placeholder="Např. Micka" required>
        
        <label style="display: block; margin-bottom: 5px; font-size: 0.9rem; color: #bbb;">Barva srsti:</label>
        <input type="text" name="barva" placeholder="Např. Černobílá" required>
        
        <label style="display: block; margin-bottom: 5px; font-size: 0.9rem; color: #bbb;">Věk (v letech):</label>
        <input type="number" name="vek" placeholder="Např. 3" required>
        
        <button type="submit" style="background-color: #5cb85c; color: white; margin-top: 10px;">Přidat kočku</button>
    </form>
</div>

<h2 style="margin-top: 40px; border-bottom: 1px solid #333; padding-bottom: 10px;">Aktuální nabídka</h2>

<?php if (!empty($kocky)): ?>
    <div class="karty-grid">
        <?php foreach ($kocky as $kocka): ?>
            <div class="karta">
                <div style="font-size: 3rem; text-align: center; margin-bottom: 10px;">🐱</div>
                
                <h3 style="text-align: center; margin-bottom: 15px;"><?= htmlspecialchars($kocka['jmeno']) ?></h3>
                
                <div style="background: #1e1e1e; padding: 10px; border-radius: 6px; margin-bottom: 20px; font-size: 0.9rem;">
                    <p style="margin: 0 0 5px 0;"><strong>Barva:</strong> <?= htmlspecialchars($kocka['barva']) ?></p>
                    <p style="margin: 0;"><strong>Věk:</strong> <?= (int)$kocka['vek'] ?> <?= $kocka['vek'] == 1 ? 'rok' : ($kocka['vek'] >= 2 && $kocka['vek'] <= 4 ? 'roky' : 'let') ?></p>
                </div>
                
                <form action="odstranit.php" method="POST" class="form-odstranit" style="margin: 0;">
                    <input type="hidden" name="id" value="<?= (string)$kocka['_id'] ?>">
                    <button type="submit" class="btn-odstranit" onclick="return confirm('Opravdu chcete adoptovat kočku <?= htmlspecialchars($kocka['jmeno'], ENT_QUOTES) ?>?')">
                        💝 Adoptovat (smazat)
                    </button>
                </form>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div style="text-align: center; margin-top: 30px; padding: 40px; background: #222; border-radius: 10px;">
        <h3 style="color: #666; margin: 0;">Zatím žádné kočky k adopci.</h3>
        <p style="color: #444; margin: 5px 0 0 0;">Buďte první, kdo nějakou do systému přidá!</p>
    </div>
<?php endif; ?>

<?php include 'paticka.php'; ?>