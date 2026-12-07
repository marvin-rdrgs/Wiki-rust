<?php
/** Gestion simple des comptes : sessions PHP + data/users.json (mots de passe hachés). */

const USERS_FILE = __DIR__ . "/data/users.json";

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(["httponly" => true, "samesite" => "Lax"]);
    session_start();
}

function users_load(): array
{
    $u = is_file(USERS_FILE) ? json_decode(file_get_contents(USERS_FILE), true) : [];
    return is_array($u) ? $u : [];
}

function users_save(array $users): bool
{
    return file_put_contents(USERS_FILE, json_encode($users, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX) !== false;
}

function current_user(): ?string
{
    return $_SESSION["user"] ?? null;
}

function csrf_token(): string
{
    return $_SESSION["csrf"] ??= bin2hex(random_bytes(32));
}

function csrf_check(): bool
{
    return isset($_POST["csrf"]) && hash_equals($_SESSION["csrf"] ?? "", $_POST["csrf"]);
}

/** Lien du menu : "Se connecter" ou "Déconnexion (pseudo)". */
function auth_link(): string
{
    $u = current_user();
    if ($u) {
        return '<a href="connexion.php?logout=1" class="nav-link">Déconnexion (' . htmlspecialchars($u) . ')</a>';
    }
    return '<a href="connexion.php" class="nav-link">Se connecter</a>';
}

function login_user(string $pseudo, bool $remember = false): void
{
    session_regenerate_id(true);
    $_SESSION["user"] = $pseudo;

    if ($remember) { // "Rester connecté" : cookie de session gardé 30 jours
        $p = session_get_cookie_params();
        setcookie(session_name(), session_id(), [
            "expires" => time() + 30 * 86400, "path" => $p["path"],
            "httponly" => true, "samesite" => "Lax", "secure" => $p["secure"],
        ]);
    }
}
