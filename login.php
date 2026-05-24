<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Task-manager</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-body">
    <a href="#main" class="skip-link">Passer au contenu</a>
    <div id="main" class="login-card" tabindex="-1">
        <h2>Se connecter</h2>
        <?php
        if(isset($_GET['error'])){
            ?>
            <div class="alert" role="alert" aria-live="assertive">
                <?php
                echo htmlspecialchars($_GET['error']);
                ?>
            </div>
            <?php
        }
        // $pass = "1234";
        // $pass = password_hash($pass, PASSWORD_DEFAULT);
        // echo $pass;
        ?>
        <form action="app/login.php" method="post">
            <div class="input-group">
                <label for="email">User-name</label>
                <input type="text" name="user_name" id="email" required>
            </div>
            <div class="input-group">
                <label for="password">Mot de passe</label>
                <input type="password" name="password" id="password" required>
            </div>
            <button class="btn" type="submit">Connexion</button>
        </form>
        <p class="small">Utilisateur test: utilisataire@example.com / motdepasse</p>
    </div>
</body>
</html>