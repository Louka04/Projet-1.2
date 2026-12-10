<?php

// On reprend la session en cours pour pouvoir la vider ensuite
session_start();

require_once "connexion.php";

// 1) On efface le jeton "Se souvenir de moi" en BDD (seulement si quelqu'un est connecté)
// Ça met juste la colonne jeton_souvenir à NULL, le compte n'est PAS supprimé
// Comme ça, même si quelqu'un a volé l'ancien cookie, il ne marche plus
if (isset($_SESSION["user_id"])) {
    $requete = $pdo->prepare("UPDATE utilisateurs SET jeton_souvenir = NULL WHERE id = :id");
    $requete->execute(["id" => $_SESSION["user_id"]]);
}

// 2) On supprime le cookie du navigateur : même nom et même path qu'à la création,
// avec une date d'expiration dans le passé, donc le navigateur l'efface
setcookie("jeton_souvenir", "", [
    "expires" => time() - (60 * 60 * 24 * 30),
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax",
]);

// 3) On vide la session : d'abord le tableau, puis on détruit le fichier de session sur le serveur
$_SESSION = [];
session_destroy();

// 4) Retour à la page de connexion
header("Location: connect_screen.php");
exit;
