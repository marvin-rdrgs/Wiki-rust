<?php
/**
 * Connexion via Steam OpenID 2.0 (aucune clé API nécessaire).
 * 1. steam_login_url()  → on envoie le joueur sur Steam
 * 2. steam_verify()     → Steam le renvoie chez nous, on vérifie la réponse auprès de Steam
 * 3. steam_profile()    → pseudo + avatar publics du joueur
 */

if (!defined("STEAM_OPENID")) define("STEAM_OPENID", "https://steamcommunity.com/openid/login");

function site_base(): string
{
    $https = (!empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off");
    $dir   = rtrim(str_replace("\\", "/", dirname($_SERVER["SCRIPT_NAME"])), "/");
    return ($https ? "https" : "http") . "://" . $_SERVER["HTTP_HOST"] . $dir;
}

function steam_return_url(): string
{
    return site_base() . "/connexion.php?steam=return";
}

function steam_login_url(): string
{
    return STEAM_OPENID . "?" . http_build_query([
        "openid.ns"         => "http://specs.openid.net/auth/2.0",
        "openid.mode"       => "checkid_setup",
        "openid.return_to"  => steam_return_url(),
        "openid.realm"      => site_base() . "/",
        "openid.identity"   => "http://specs.openid.net/auth/2.0/identifier_select",
        "openid.claimed_id" => "http://specs.openid.net/auth/2.0/identifier_select",
    ]);
}

/** Requête HTTP avec vérification SSL TOUJOURS activée (c'est de l'authentification). */
function steam_http(string $url, ?array $post = null, ?string &$err = null): ?string
{
    if (!function_exists("curl_init")) {
        $err = "L'extension cURL de PHP est requise pour la connexion Steam.";
        return null;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_USERAGENT      => "RustWiki/1.0",
    ]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    if ($body === false) {
        $err = "cURL (" . curl_errno($ch) . ") : " . curl_error($ch);
        if (in_array(curl_errno($ch), [35, 51, 58, 60, 77], true)) {
            $err .= " — certificats SSL manquants : renseigne curl.cainfo dans php.ini (fichier cacert.pem).";
        }
    } elseif ($code !== 200) {
        $err = "Steam a répondu HTTP $code";
        $body = false;
    }
    curl_close($ch);
    return $body === false ? null : $body;
}

/** Vérifie la réponse OpenID de Steam. Retourne le SteamID64 ou null. */
function steam_verify(?string &$err = null): ?string
{
    $p = [];
    foreach ($_GET as $k => $v) {
        if (strpos($k, "openid_") === 0 && is_string($v)) {
            $p["openid." . substr($k, 7)] = $v;   // PHP remplace "." par "_" dans les clés
        }
    }

    if (($p["openid.mode"] ?? "") !== "id_res")            { $err = "Connexion Steam annulée."; return null; }
    if (($p["openid.return_to"] ?? "") !== steam_return_url()) { $err = "Réponse Steam invalide (return_to)."; return null; }
    $idPattern = "~^" . preg_quote(dirname(STEAM_OPENID), "~") . "/id/(\\d{17})$~";
    if (!preg_match($idPattern, $p["openid.claimed_id"] ?? "", $m)) {
        $err = "Identifiant Steam invalide.";
        return null;
    }

    $p["openid.mode"] = "check_authentication";
    $res = steam_http(STEAM_OPENID, $p, $err);
    if ($res === null) return null;
    if (!preg_match('/^is_valid\s*:\s*true\s*$/m', $res)) { $err = "Steam n'a pas validé la connexion."; return null; }

    return $m[1];
}

/** Pseudo et avatar publics (via le profil XML, sans clé API). */
function steam_profile(string $steamId): array
{
    $fallback = ["pseudo" => "Joueur_" . substr($steamId, -4), "avatar" => ""];
    $xml = steam_http("https://steamcommunity.com/profiles/$steamId/?xml=1");
    if (!$xml) return $fallback;

    $x = @simplexml_load_string($xml, "SimpleXMLElement", LIBXML_NOCDATA | LIBXML_NONET);
    if (!$x || empty($x->steamID)) return $fallback;

    return [
        "pseudo" => mb_substr(trim((string)$x->steamID), 0, 32),
        "avatar" => (string)($x->avatarMedium ?? ""),
    ];
}
