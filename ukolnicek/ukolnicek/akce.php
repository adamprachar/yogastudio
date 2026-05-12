<?php
session_start();
require_once 'config.php';

if (empty($_SESSION['uzivatel'])) { header('Location: prihlasit.php'); exit; }

$pdo = pripojDB();
$uid = (int)$_SESSION['uzivatel']['id'];
$akce = $_POST['akce'] ?? '';

if ($akce === 'pridat') {
    $nazev    = trim(htmlspecialchars($_POST['nazev'] ?? ''));
    $popis    = trim(htmlspecialchars($_POST['popis'] ?? ''));
    $termin   = !empty($_POST['termin']) ? $_POST['termin'] : null;
    $priorita = in_array($_POST['priorita'] ?? '', ['nizka','stredni','vysoka']) ? $_POST['priorita'] : 'stredni';
    $predmetId = !empty($_POST['predmet_id']) ? (int)$_POST['predmet_id'] : null;

    if ($nazev) {
        // Ověř že předmět patří uživateli
        if ($predmetId) {
            $chk = $pdo->prepare("SELECT id FROM predmety WHERE id=:id AND uzivatel_id=:uid");
            $chk->execute([':id'=>$predmetId,':uid'=>$uid]);
            if (!$chk->fetch()) $predmetId = null;
        }
        $stmt = $pdo->prepare("INSERT INTO ukoly (uzivatel_id, predmet_id, nazev, popis, termin, priorita) VALUES (:uid,:pid,:n,:p,:t,:pr)");
        $stmt->execute([':uid'=>$uid,':pid'=>$predmetId,':n'=>$nazev,':p'=>$popis,':t'=>$termin,':pr'=>$priorita]);
        $_SESSION['zprava'] = 'Úkol přidán!';
    }
    header('Location: index.php'); exit;
}

if ($akce === 'splnit') {
    $id      = (int)($_POST['ukol_id'] ?? 0);
    $splneno = (int)($_POST['splneno'] ?? 0);
    $stmt = $pdo->prepare("UPDATE ukoly SET splneno=:s WHERE id=:id AND uzivatel_id=:uid");
    $stmt->execute([':s'=>$splneno,':id'=>$id,':uid'=>$uid]);
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php')); exit;
}

if ($akce === 'smazat') {
    $id = (int)($_POST['ukol_id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM ukoly WHERE id=:id AND uzivatel_id=:uid");
    $stmt->execute([':id'=>$id,':uid'=>$uid]);
    $_SESSION['zprava'] = 'Úkol smazán.';
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php')); exit;
}

// Předměty
if ($akce === 'pridat_predmet') {
    $nazev = trim(htmlspecialchars($_POST['nazev'] ?? ''));
    $barva = $_POST['barva'] ?? '#4a7c6f';
    if ($nazev) {
        $stmt = $pdo->prepare("INSERT INTO predmety (uzivatel_id, nazev, barva) VALUES (:uid,:n,:b)");
        $stmt->execute([':uid'=>$uid,':n'=>$nazev,':b'=>$barva]);
        $_SESSION['zprava'] = 'Předmět přidán!';
    }
    header('Location: predmety.php'); exit;
}

if ($akce === 'smazat_predmet') {
    $id = (int)($_POST['predmet_id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM predmety WHERE id=:id AND uzivatel_id=:uid");
    $stmt->execute([':id'=>$id,':uid'=>$uid]);
    $_SESSION['zprava'] = 'Předmět smazán.';
    header('Location: predmety.php'); exit;
}

header('Location: index.php'); exit;
