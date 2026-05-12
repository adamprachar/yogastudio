<?php
// registrace.php
session_start();
require_once 'config.php';
$chyba = ''; $uspech = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jmeno = trim(htmlspecialchars($_POST['jmeno'] ?? ''));
    $email = trim($_POST['email'] ?? '');
    $heslo = $_POST['heslo'] ?? '';
    $heslo2 = $_POST['heslo2'] ?? '';

    if (empty($jmeno)||empty($email)||empty($heslo)) { $chyba='Vyplňte všechna pole.'; }
    elseif (!filter_var($email,FILTER_VALIDATE_EMAIL)) { $chyba='Neplatný e-mail.'; }
    elseif (strlen($heslo)<6) { $chyba='Heslo musí mít alespoň 6 znaků.'; }
    elseif ($heslo!==$heslo2) { $chyba='Hesla se neshodují.'; }
    else {
        $pdo = pripojDB();
        $stmt = $pdo->prepare("SELECT id FROM uzivatele WHERE email=:e");
        $stmt->execute([':e'=>$email]);
        if ($stmt->fetch()) { $chyba='E-mail již existuje.'; }
        else {
            $hash = password_hash($heslo, PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO uzivatele (jmeno,email,heslo) VALUES (:j,:e,:h)")->execute([':j'=>$jmeno,':e'=>$email,':h'=>$hash]);
            $uspech = 'Registrace úspěšná! Přihlaste se.';
        }
    }
}
?>
<!DOCTYPE html><html lang="cs"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Registrace – Úkolníček</title><link rel="stylesheet" href="css/style.css"></head>
<body>
<header class="header"><a href="index.php" class="logo">📚 Úkolníček</a><nav class="nav-links"><a href="prihlasit.php">Přihlásit</a></nav></header>
<main class="container"><div class="form-box">
    <h1 class="page-title">Registrace</h1>
    <?php if($chyba):?><div class="alert alert-danger"><?=$chyba?></div><?php endif;?>
    <?php if($uspech):?><div class="alert alert-success"><?=$uspech?></div><?php endif;?>
    <form action="registrace.php" method="POST">
        <div class="form-group"><label>Jméno</label><input type="text" name="jmeno" required></div>
        <div class="form-group"><label>E-mail</label><input type="email" name="email" required></div>
        <div class="form-group"><label>Heslo</label><input type="password" name="heslo" required></div>
        <div class="form-group"><label>Heslo znovu</label><input type="password" name="heslo2" required></div>
        <button type="submit" class="btn-primary btn-full">Zaregistrovat se</button>
    </form>
    <p class="form-link">Máte účet? <a href="prihlasit.php">Přihlaste se</a></p>
</div></main>
<footer class="footer"><p>© 2025 Úkolníček</p></footer>
</body></html>
