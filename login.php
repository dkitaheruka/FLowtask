<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (!empty($_SESSION['id'])) {
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion | TaskPro</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-body">
    <main id="main" class="login-shell login-only" tabindex="-1">
        <section class="login-panel">
            <div class="brand compact">
                <div class="brand-mark">TP</div>
                <div>
                    <strong>TaskPro</strong>
                    <span>Gestion collaborative</span>
                </div>
            </div>
            <h1>Connectez-vous a votre espace de travail</h1>
            <?php if (isset($_GET['error'])): ?>
                <div class="alert danger" role="alert"><?= htmlspecialchars((string) $_GET['error'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <form action="app/login.php" method="post" class="form-grid">
                <label>
                    <span>Email ou identifiant</span>
                    <input type="text" name="user_name" required autocomplete="username">
                </label>
                <label>
                    <span>Mot de passe</span>
                    <input type="password" name="password" required autocomplete="current-password">
                </label>
                <button class="btn primary" type="submit">
                    <i class="fa fa-arrow-right-to-bracket" aria-hidden="true"></i>
                    Connexion
                </button>
            </form>
            <p class="small">Comptes demo apres import SQL: admin / admin1234, user / user1234</p>
        </section>
    </main>
</body>
</html>
