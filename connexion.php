<?php
require __DIR__ . "/auth.php";

if (isset($_GET["logout"])) {
    $_SESSION = [];
    session_destroy();
    header("Location: index.php");
    exit;
}
if (current_user() && $_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: index.php");
    exit;
}

$mode    = ($_POST["mode"] ?? $_GET["mode"] ?? "login") === "register" ? "register" : "login";
$errors  = [];
$pseudo  = trim($_POST["pseudo"] ?? "");
$email   = trim($_POST["email"] ?? "");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $password = $_POST["password"] ?? "";
    $users    = users_load();
    $key      = mb_strtolower($pseudo);

    if (!csrf_check()) {
        $errors[] = "Session expirée, recharge la page et réessaie.";
    } elseif ($mode === "register") {
        $confirm = $_POST["confirm"] ?? "";

        if (!preg_match('/^[\p{L}0-9_\-]{3,20}$/u', $pseudo)) {
            $errors[] = "Pseudo : 3 à 20 caractères (lettres, chiffres, _ ou -).";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = "Adresse e-mail invalide.";
        }
        if (strlen($password) < 8) {
            $errors[] = "Mot de passe : 8 caractères minimum.";
        }
        if ($password !== $confirm) {
            $errors[] = "Les mots de passe ne correspondent pas.";
        }
        if (!$errors) {
            foreach ($users as $u) {
                if ($u["key"] === $key)                              $errors[] = "Ce pseudo est déjà pris.";
                if (mb_strtolower($u["email"]) === mb_strtolower($email)) $errors[] = "Cette adresse e-mail est déjà utilisée.";
            }
        }
        if (!$errors) {
            $users[] = [
                "key"     => $key,
                "pseudo"  => $pseudo,
                "email"   => $email,
                "hash"    => password_hash($password, PASSWORD_DEFAULT),
                "created" => date("c"),
            ];
            if (users_save($users)) {
                login_user($pseudo);
                header("Location: index.php");
                exit;
            }
            $errors[] = "Impossible d'enregistrer le compte (dossier data/ non inscriptible ?).";
        }
    } else {
        $found = null;
        foreach ($users as $u) {
            if ($u["key"] === $key || mb_strtolower($u["email"]) === $key) { $found = $u; break; }
        }
        if ($found && password_verify($password, $found["hash"])) {
            login_user($found["pseudo"]);
            header("Location: index.php");
            exit;
        }
        $errors[] = "Pseudo ou mot de passe incorrect.";
    }
}
$h = fn($s) => htmlspecialchars($s, ENT_QUOTES);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Rust Wiki</title>
    <link rel="stylesheet" href="style/main.css">
</head>

<body>
    <header class="header">
        <img src="img/page-web/logo.png" alt="Logo du jeu Rust" class="logo">
        <h1>RUST WIKI</h1>

        <nav class="nav">
            <a href="index.php" class="nav-link">Home</a>
            <a href="items.php" class="nav-link">Items</a>
            <a href="build.php" class="nav-link">Builds</a>
        </nav>
    </header>

    <main class="auth-page">
        <div class="auth-card">

            <div class="auth-tabs">
                <a href="connexion.php?mode=login" class="auth-tab <?= $mode === "login" ? "active" : "" ?>">Se connecter</a>
                <a href="connexion.php?mode=register" class="auth-tab <?= $mode === "register" ? "active" : "" ?>">Créer un compte</a>
            </div>

            <?php if ($errors): ?>
                <ul class="auth-errors" role="alert">
                    <?php foreach ($errors as $e): ?><li><?= $h($e) ?></li><?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <form method="post" action="connexion.php" class="auth-form" novalidate>
                <input type="hidden" name="csrf" value="<?= $h(csrf_token()) ?>">
                <input type="hidden" name="mode" value="<?= $mode ?>">

                <label for="pseudo"><?= $mode === "login" ? "Pseudo ou e-mail" : "Pseudo" ?></label>
                <input class="toolbar-field" type="text" id="pseudo" name="pseudo" value="<?= $h($pseudo) ?>"
                       autocomplete="username" required autofocus>

                <?php if ($mode === "register"): ?>
                    <label for="email">E-mail</label>
                    <input class="toolbar-field" type="email" id="email" name="email" value="<?= $h($email) ?>"
                           autocomplete="email" required>
                <?php endif; ?>

                <label for="password">Mot de passe</label>
                <input class="toolbar-field" type="password" id="password" name="password"
                       autocomplete="<?= $mode === "login" ? "current-password" : "new-password" ?>" required>

                <?php if ($mode === "register"): ?>
                    <label for="confirm">Confirmer le mot de passe</label>
                    <input class="toolbar-field" type="password" id="confirm" name="confirm"
                           autocomplete="new-password" required>
                <?php endif; ?>

                <button type="submit" class="auth-submit">
                    <?= $mode === "login" ? "Se connecter" : "Créer mon compte" ?>
                </button>
            </form>
        </div>
    </main>

    <footer class="footer"></footer>
</body>
</html>
