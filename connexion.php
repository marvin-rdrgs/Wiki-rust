<?php
require __DIR__ . "/auth.php";
require __DIR__ . "/steam.php";

if (isset($_GET["logout"])) {
    $_SESSION = [];
    session_destroy();
    header("Location: index.php");
    exit;
}

$errors = [];

// ---- Étape 3 ----
if (($_GET["steam"] ?? "") === "return") {
    $err = null;
    $steamId = steam_verify($err);

    if ($steamId && ($_SESSION["steam_pending"] ?? false)) {
        $profile  = steam_profile($steamId);
        $remember = !empty($_SESSION["steam_remember"]);
        unset($_SESSION["steam_pending"], $_SESSION["steam_remember"]);

        $users = users_load();
        $found = false;
        foreach ($users as &$u) {
            if (($u["steamid"] ?? null) === $steamId) {
                $u["pseudo"] = $profile["pseudo"];
                $u["avatar"] = $profile["avatar"];
                $u["last_login"] = date("c");
                $found = true;
            }
        }
        unset($u);
        if (!$found) {
            $users[] = ["steamid" => $steamId, "pseudo" => $profile["pseudo"], "avatar" => $profile["avatar"],
                        "created" => date("c"), "last_login" => date("c")];
        }
        users_save($users);

        $_SESSION["steamid"] = $steamId;
        login_user($profile["pseudo"], $remember);
        header("Location: index.php");
        exit;
    }
    $errors[] = $steamId ? "Demande de connexion expirée, réessaie." : ($err ?? "Connexion Steam impossible.");
}

if (current_user()) {
    header("Location: index.php");
    exit;
}

// ---- Formulaire : connexion, inscription ou Steam ----
$mode     = ($_POST["mode"] ?? $_GET["mode"] ?? "login") === "register" ? "register" : "login";
$pseudo   = trim($_POST["pseudo"] ?? "");
$email    = trim($_POST["email"] ?? "");
$accept   = isset($_POST["accept"]);
$remember = isset($_POST["remember"]);

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action   = $_POST["action"] ?? $mode;
    $password = $_POST["password"] ?? "";
    $users    = users_load();
    $key      = mb_strtolower($pseudo);

    if (!csrf_check()) {
        $errors[] = "Session expirée, recharge la page et réessaie.";

    } elseif ($action === "steam") {
        if (!$accept) {
            $errors[] = "Tu dois accepter les conditions pour te connecter avec Steam.";
        } else {
            $_SESSION["steam_pending"]  = true;
            $_SESSION["steam_remember"] = $remember;
            header("Location: " . steam_login_url());
            exit;
        }

    } elseif ($action === "register") {
        $confirm = $_POST["confirm"] ?? "";

        if (!preg_match('/^[\p{L}0-9_\-]{3,20}$/u', $pseudo)) $errors[] = "Pseudo : 3 à 20 caractères (lettres, chiffres, _ ou -).";
        if (!filter_var($email, FILTER_VALIDATE_EMAIL))        $errors[] = "Adresse e-mail invalide.";
        if (strlen($password) < 8)                             $errors[] = "Mot de passe : 8 caractères minimum.";
        if ($password !== $confirm)                            $errors[] = "Les mots de passe ne correspondent pas.";
        if (!$accept)                                          $errors[] = "Tu dois accepter les conditions pour créer un compte.";

        if (!$errors) {
            foreach ($users as $u) {
                if (($u["key"] ?? null) === $key)                                  $errors[] = "Ce pseudo est déjà pris.";
                if (isset($u["email"]) && mb_strtolower($u["email"]) === mb_strtolower($email)) $errors[] = "Cette adresse e-mail est déjà utilisée.";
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
                login_user($pseudo, $remember);
                header("Location: index.php");
                exit;
            }
            $errors[] = "Impossible d'enregistrer le compte (dossier data/ non inscriptible ?).";
        }

    } else { // login
        $found = null;
        foreach ($users as $u) {
            if (!isset($u["hash"])) continue; // comptes Steam : pas de mot de passe
            if ($u["key"] === $key || mb_strtolower($u["email"]) === $key) { $found = $u; break; }
        }
        if ($found && password_verify($password, $found["hash"])) {
            login_user($found["pseudo"], $remember);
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
                       autocomplete="username">

                <?php if ($mode === "register"): ?>
                    <label for="email">E-mail</label>
                    <input class="toolbar-field" type="email" id="email" name="email" value="<?= $h($email) ?>"
                           autocomplete="email">

                    
                <?php endif; ?>

                <label for="password">Mot de passe</label>
                <input class="toolbar-field" type="password" id="password" name="password"
                       autocomplete="<?= $mode === "login" ? "current-password" : "new-password" ?>">

                <?php if ($mode === "register"): ?>
                    <label for="confirm">Confirmer le mot de passe</label>
                    <input class="toolbar-field" type="password" id="confirm" name="confirm" autocomplete="new-password">
                <?php endif; ?>

                <label class="auth-check">
                    <input type="checkbox" name="accept" value="1" <?= $accept ? "checked" : "" ?>>
                    <span>J'accepte que mes données de compte (pseudo, avatar Steam public) soient enregistrées sur ce site
                        <em>(obligatoire pour créer un compte ou utiliser Steam)</em></span>
                </label>

                <label class="auth-check">
                    <input type="checkbox" name="remember" value="1" <?= $remember ? "checked" : "" ?>>
                    <span>Rester connecté pendant 30 jours</span>
                </label>

                <button type="submit" name="action" value="<?= $mode ?>" class="auth-submit">
                    <?= $mode === "login" ? "Se connecter" : "Créer mon compte" ?>
                </button>

                <div class="auth-or"><span>ou</span></div>

                <button type="submit" name="action" value="steam" class="auth-submit steam-btn">
                    Se connecter avec Steam
                </button>
            </form>
        </div>
    </main>

    <footer class="footer"></footer>
</body>
</html>
