<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['uzivatel'])) {
    header('Location: prihlasit.php');
    exit;
}

$pdo = pripojDB();
$uid = (int)$_SESSION['uzivatel']['id'];

$zprava = $_SESSION['zprava'] ?? '';
unset($_SESSION['zprava']);

// Filtry
$filtrPredmet = isset($_GET['predmet']) ? (int)$_GET['predmet'] : 0;
$filtrStav    = $_GET['stav'] ?? 'aktivni'; // aktivni | splnene | vse
$filtrPriorita = $_GET['priorita'] ?? '';

// Načtení předmětů uživatele
$stmtP = $pdo->prepare("SELECT * FROM predmety WHERE uzivatel_id = :uid ORDER BY nazev");
$stmtP->execute([':uid' => $uid]);
$predmety = $stmtP->fetchAll();

// Sestavení dotazu na úkoly
$where = ["u.uzivatel_id = :uid"];
$params = [':uid' => $uid];

if ($filtrPredmet > 0) {
    $where[] = "u.predmet_id = :pid";
    $params[':pid'] = $filtrPredmet;
}
if ($filtrStav === 'aktivni') {
    $where[] = "u.splneno = 0";
} elseif ($filtrStav === 'splnene') {
    $where[] = "u.splneno = 1";
}
if ($filtrPriorita) {
    $where[] = "u.priorita = :priorita";
    $params[':priorita'] = $filtrPriorita;
}

$sql = "
    SELECT u.*, p.nazev AS predmet_nazev, p.barva AS predmet_barva
    FROM ukoly u
    LEFT JOIN predmety p ON u.predmet_id = p.id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY u.splneno ASC,
             CASE u.priorita WHEN 'vysoka' THEN 1 WHEN 'stredni' THEN 2 ELSE 3 END,
             u.termin ASC,
             u.datum_vytvoreni DESC
";

$stmtU = $pdo->prepare($sql);
$stmtU->execute($params);
$ukoly = $stmtU->fetchAll();

// Statistiky
$stmtStat = $pdo->prepare("SELECT COUNT(*) as celkem, SUM(splneno) as splneno FROM ukoly WHERE uzivatel_id = :uid");
$stmtStat->execute([':uid' => $uid]);
$stat = $stmtStat->fetch();

$priorityLabel = ['nizka' => '🟢 Nízká', 'stredni' => '🟡 Střední', 'vysoka' => '🔴 Vysoká'];
$priorityClass = ['nizka' => 'low', 'stredni' => 'mid', 'vysoka' => 'high'];
?>
<!DOCTYPE html>
<html lang="cs">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Úkolníček – školní deník</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<header class="header">
    <div class="logo">📚 Úkolníček</div>
    <nav class="nav-links">
        <span class="user-name">👤 <?= htmlspecialchars($_SESSION['uzivatel']['jmeno']) ?></span>
        <a href="predmety.php">Předměty</a>
        <a href="odhlasit.php" class="btn-outline">Odhlásit</a>
    </nav>
</header>

<main class="container">

    <?php if ($zprava): ?>
        <div class="alert alert-success"><?= htmlspecialchars($zprava) ?></div>
    <?php endif; ?>

    <!-- Statistiky -->
    <div class="stats-row">
        <div class="stat-box">
            <span class="stat-num"><?= (int)$stat['celkem'] ?></span>
            <span class="stat-label">Celkem úkolů</span>
        </div>
        <div class="stat-box">
            <span class="stat-num"><?= (int)$stat['celkem'] - (int)$stat['splneno'] ?></span>
            <span class="stat-label">Zbývá splnit</span>
        </div>
        <div class="stat-box">
            <span class="stat-num"><?= (int)$stat['splneno'] ?></span>
            <span class="stat-label">Splněno</span>
        </div>
        <?php if ($stat['celkem'] > 0): ?>
        <div class="stat-box">
            <span class="stat-num"><?= round($stat['splneno'] / $stat['celkem'] * 100) ?>%</span>
            <span class="stat-label">Úspěšnost</span>
        </div>
        <?php endif; ?>
    </div>

    <div class="main-layout">
        <!-- Levý panel: přidat úkol + filtry -->
        <aside class="sidebar">
            <div class="panel">
                <h3>➕ Nový úkol</h3>
                <form action="akce.php" method="POST">
                    <input type="hidden" name="akce" value="pridat">
                    <div class="form-group">
                        <input type="text" name="nazev" placeholder="Název úkolu *" required>
                    </div>
                    <div class="form-group">
                        <select name="predmet_id">
                            <option value="">– Předmět –</option>
                            <?php foreach ($predmety as $p): ?>
                                <option value="<?= (int)$p['id'] ?>"><?= htmlspecialchars($p['nazev']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <input type="date" name="termin" placeholder="Termín odevzdání">
                    </div>
                    <div class="form-group">
                        <select name="priorita">
                            <option value="nizka">🟢 Nízká priorita</option>
                            <option value="stredni" selected>🟡 Střední priorita</option>
                            <option value="vysoka">🔴 Vysoká priorita</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <textarea name="popis" placeholder="Popis (volitelné)" rows="3"></textarea>
                    </div>
                    <button type="submit" class="btn-primary btn-full">Přidat úkol</button>
                </form>
            </div>

            <div class="panel">
                <h3>🔍 Filtry</h3>
                <div class="filter-group">
                    <label>Stav</label>
                    <div class="filter-links">
                        <a href="?stav=aktivni<?= $filtrPredmet ? '&predmet='.$filtrPredmet : '' ?>" class="<?= $filtrStav==='aktivni'?'active':'' ?>">Aktivní</a>
                        <a href="?stav=splnene<?= $filtrPredmet ? '&predmet='.$filtrPredmet : '' ?>" class="<?= $filtrStav==='splnene'?'active':'' ?>">Splněné</a>
                        <a href="?stav=vse<?= $filtrPredmet ? '&predmet='.$filtrPredmet : '' ?>" class="<?= $filtrStav==='vse'?'active':'' ?>">Vše</a>
                    </div>
                </div>
                <div class="filter-group">
                    <label>Předmět</label>
                    <div class="filter-links">
                        <a href="?stav=<?= $filtrStav ?>" class="<?= !$filtrPredmet?'active':'' ?>">Všechny</a>
                        <?php foreach ($predmety as $p): ?>
                            <a href="?stav=<?= $filtrStav ?>&predmet=<?= $p['id'] ?>"
                               class="<?= $filtrPredmet===$p['id']?'active':'' ?>"
                               style="border-left: 3px solid <?= htmlspecialchars($p['barva']) ?>; padding-left: 6px">
                                <?= htmlspecialchars($p['nazev']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Pravý panel: seznam úkolů -->
        <div class="tasks-panel">
            <?php if (empty($ukoly)): ?>
                <div class="empty-state">
                    <p>Žádné úkoly nenalezeny 🎉</p>
                </div>
            <?php else: ?>
                <?php foreach ($ukoly as $u):
                    $preTermin = $u['termin'] && !$u['splneno'] && $u['termin'] < date('Y-m-d');
                    $dnes = $u['termin'] && $u['termin'] === date('Y-m-d');
                ?>
                <div class="task-card <?= $u['splneno'] ? 'done' : '' ?> <?= $preTermin ? 'overdue' : '' ?>">
                    <div class="task-check">
                        <form action="akce.php" method="POST">
                            <input type="hidden" name="akce" value="splnit">
                            <input type="hidden" name="ukol_id" value="<?= (int)$u['id'] ?>">
                            <input type="hidden" name="splneno" value="<?= $u['splneno'] ? '0' : '1' ?>">
                            <button type="submit" class="check-btn <?= $u['splneno'] ? 'checked' : '' ?>" title="<?= $u['splneno'] ? 'Označit jako nesplněné' : 'Označit jako splněné' ?>">
                                <?= $u['splneno'] ? '✓' : '' ?>
                            </button>
                        </form>
                    </div>
                    <div class="task-body">
                        <div class="task-meta">
                            <?php if ($u['predmet_nazev']): ?>
                                <span class="task-predmet" style="background:<?= htmlspecialchars($u['predmet_barva']) ?>20; color:<?= htmlspecialchars($u['predmet_barva']) ?>; border-color:<?= htmlspecialchars($u['predmet_barva']) ?>40">
                                    <?= htmlspecialchars($u['predmet_nazev']) ?>
                                </span>
                            <?php endif; ?>
                            <span class="task-priorita <?= $priorityClass[$u['priorita']] ?>"><?= $priorityLabel[$u['priorita']] ?></span>
                        </div>
                        <h3 class="task-nazev"><?= htmlspecialchars($u['nazev']) ?></h3>
                        <?php if ($u['popis']): ?>
                            <p class="task-popis"><?= htmlspecialchars($u['popis']) ?></p>
                        <?php endif; ?>
                        <?php if ($u['termin']): ?>
                            <span class="task-termin <?= $preTermin ? 'overdue' : ($dnes ? 'today' : '') ?>">
                                📅 <?= $preTermin ? '⚠️ Po termínu: ' : ($dnes ? 'Dnes: ' : '') ?>
                                <?= date('j. n. Y', strtotime($u['termin'])) ?>
                            </span>
                        <?php endif; ?>
                    </div>
                    <div class="task-actions">
                        <form action="akce.php" method="POST" onsubmit="return confirm('Opravdu smazat?')">
                            <input type="hidden" name="akce" value="smazat">
                            <input type="hidden" name="ukol_id" value="<?= (int)$u['id'] ?>">
                            <button type="submit" class="btn-delete" title="Smazat">🗑</button>
                        </form>
                    </div>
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
