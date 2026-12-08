<?php

session_start();

require_once "connexion.php";

if (isset($_SESSION["user_id"])) {
    $requete = $pdo->prepare("UPDATE utilisateurs SET jeton_souvenir = NULL WHERE id = :id");
    $requete->execute(["id" => $_SESSION["user_id"]]);
}

setcookie("jeton_souvenir", "", [
    "expires" => time() - (60 * 60 * 24 * 30),
    "path" => "/",
    "httponly" => true,
    "samesite" => "Lax",
]);

$_SESSION = [];
session_destroy();

header("Location: connect_screen.php");
exit;
