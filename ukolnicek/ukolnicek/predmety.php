<?php
session_start();
require_once 'config.php';
if (empty($_SESSION['uzivatel'])) { header('Location: prihlasit.php'); exit; }

$pdo = pripojDB();
$uid = (int)$_SESSION['uzivatel']['id'];
$zprava = $_SESSION['zprava'] ?? '';
unset($_SESSION['zprava']);

$stmt = $pdo->prepare("
    SELECT p.*, COUNT(u.id) as pocet_ukolu
    FROM predmety p
    LEFT JOIN ukoly u ON u.predmet_id = p.id
    WHERE p.uzivatel_id = :uid
    GROUP BY p.id
    ORDER BY p.nazev
");
$stmt->execute([':uid' => $uid]);
$predmety = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Předměty – Úkolníček</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="header">
    <a href="index.php" class="logo">📚 Úkolníček</a>
    <nav class="nav-links">
        <span class="user-name">👤 <?= htmlspecialchars($_SESSION['uzivatel']['jmeno']) ?></span>
        <a href="index.php">Úkoly</a>
        <a href="odhlasit.php" class="btn-outline">Odhlásit</a>
    </nav>
</header>
<main class="container">
    <h1 class="page-title">📖 Předměty</h1>
    <?php if ($zprava): ?><div class="alert alert-success"><?= htmlspecialchars($zprava) ?></div><?php endif; ?>

    <div class="main-layout">
        <aside class="sidebar">
            <div class="panel">
                <h3>➕ Nový předmět</h3>
                <form action="akce.php" method="POST">
                    <input type="hidden" name="akce" value="pridat_predmet">
                    <div class="form-group">
                        <input type="text" name="nazev" placeholder="Název předmětu *" required>
                    </div>
                    <div class="form-group">
                        <label>Barva</label>
                        <input type="color" name="barva" value="#4a7c6f" style="width:100%;height:40px;border:1px solid var(--border);border-radius:6px;cursor:pointer">
                    </div>
                    <button type="submit" class="btn-primary btn-full">Přidat předmět</button>
                </form>
            </div>
        </aside>

        <div class="tasks-panel">
            <?php if (empty($predmety)): ?>
                <div class="empty-state"><p>Zatím nemáte žádné předměty.</p></div>
            <?php else: ?>
                <?php foreach ($predmety as $p): ?>
                <div class="predmet-card" style="border-left: 4px solid <?= htmlspecialchars($p['barva']) ?>">
                    <div class="predmet-dot" style="background: <?= htmlspecialchars($p['barva']) ?>"></div>
                    <div class="predmet-info">
                        <h3><?= htmlspecialchars($p['nazev']) ?></h3>
                        <span><?= $p['pocet_ukolu'] ?> úkolů</span>
                    </div>
                    <form action="akce.php" method="POST" onsubmit="return confirm('Smazat předmět a odebrat z úkolů?')">
                        <input type="hidden" name="akce" value="smazat_predmet">
                        <input type="hidden" name="predmet_id" value="<?= (int)$p['id'] ?>">
                        <button type="submit" class="btn-delete">🗑</button>
                    </form>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>
<footer class="footer"><p>© 2025 Úkolníček</p></footer>
<script src="js/script.js"></script>
</body>
</html>
