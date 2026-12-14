<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: connect_screen.php");
    exit;
}

require_once "connexion.php";

if (isset($_GET["id"])) {
    $requete = $pdo->prepare("UPDATE taches SET statut = 'terminee', date_fin = NOW() WHERE id = :id AND user_id = :user_id");
    $requete->execute([
        "id" => $_GET["id"],
        "user_id" => $_SESSION["user_id"]
    ]);
}

header("Location: accueil.php");
exit;



