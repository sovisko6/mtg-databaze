<?php
require_once 'db.php';

// incr vrací novou hodnotu rovnou, není potřeba dělat get()
$pocet = $redis->incr("pocet_navstev_deck"); 
$celkovy_pocet = $redis->get("celkovy_pocet_navstev") ?: 0;

// Získá rovnou pole všech dokumentů
$karty = $moje_karty->find()->toArray();

include 'hlavicka.php'; 
?>

<h1>Můj bojový balíček</h1>
<p style="color: #888;">Návštěv zde: <?= (int)$pocet ?> | Celkem na webu: <?= (int)$celkovy_pocet ?></p>

<?php if (!empty($karty)): ?>
    <div class="karty-grid">
        <?php foreach ($karty as $karta): ?>
            
            <div class="karta">
                <h3><?= htmlspecialchars($karta['name'] ?? '') ?></h3>
                
                <?php if (!empty($karta['image_url'])): ?>
                    <img src="<?= htmlspecialchars($karta['image_url']) ?>" alt="Obrázek karty">
                <?php endif; ?>

                <p><strong>Typ:</strong> <?= htmlspecialchars($karta['type_line'] ?? '') ?></p>
                
                <form action="upravit_nazev_karty.php" method="POST">
                    <input type="hidden" name="karta_id" value="<?= (string)$karta['_id'] ?>">
                    <input type="text" name="nove_jmeno" placeholder="Nové jméno" required>
                    <button type="submit" class="btn-prejmenovat">Přejmenovat</button>
                </form>

                <form action="smazat_z_balicku.php" method="POST" class="form-odstranit">
                    <input type="hidden" name="karta_id" value="<?= (string)$karta['_id'] ?>">
                    <button type="submit" class="btn-odstranit">Odstranit z balíčku</button>
                </form>
            </div>

        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div style="text-align: center; margin-top: 50px; padding: 40px; background: #222; border-radius: 10px;">
        <h2 style="color: #666;">Tvůj balíček je zatím prázdný.</h2>
        <a href="hledat.php" style="color: #d9534f; font-size: 1.2rem; text-decoration: none; font-weight: bold;">⚔️ Běž najít nějaké karty!</a>
    </div>
<?php endif; ?>

<?php include 'paticka.php'; ?>