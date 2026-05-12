<?php
session_start();
require_once 'config.php';
if (!empty($_SESSION['uzivatel'])) { header('Location: index.php'); exit; }
$chyba = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $heslo = $_POST['heslo'] ?? '';
    if (empty($email)||empty($heslo)) { $chyba='Vyplňte e-mail a heslo.'; }
    else {
        $pdo = pripojDB();
        $stmt = $pdo->prepare("SELECT id,jmeno,email,heslo FROM uzivatele WHERE email=:e");
        $stmt->execute([':e'=>$email]);
        $u = $stmt->fetch();
        if ($u && password_verify($heslo,$u['heslo'])) {
            $_SESSION['uzivatel'] = ['id'=>$u['id'],'jmeno'=>$u['jmeno'],'email'=>$u['email']];
            header('Location: index.php'); exit;
        } else { $chyba='Nesprávný e-mail nebo heslo.'; }
    }
}
?>
<!DOCTYPE html><html lang="cs"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Přihlášení – Úkolníček</title><link rel="stylesheet" href="css/style.css"></head>
<body>
<header class="header"><a href="index.php" class="logo">📚 Úkolníček</a><nav class="nav-links"><a href="registrace.php" class="btn-outline">Registrace</a></nav></header>
<main class="container"><div class="form-box">
    <h1 class="page-title">Přihlášení</h1>
    <?php if($chyba):?><div class="alert alert-danger"><?=$chyba?></div><?php endif;?>
    <form action="prihlasit.php" method="POST">
        <div class="form-group"><label>E-mail</label><input type="email" name="email" required></div>
        <div class="form-group"><label>Heslo</label><input type="password" name="heslo" required></div>
        <button type="submit" class="btn-primary btn-full">Přihlásit se</button>
    </form>
    <p class="form-link">Nemáte účet? <a href="registrace.php">Zaregistrujte se</a></p>
</div></main>
<footer class="footer"><p>© 2025 Úkolníček</p></footer>
</body></html>
