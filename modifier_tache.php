<?php

session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: connect_screen.php");
    exit;
}

require_once "connexion.php";

if (isset($_POST["id"])) {
    $requete = $pdo->prepare("UPDATE taches SET titre = :titre, categorie  = :categorie WHERE id = :id AND user_id = :user_id");
    $requete->execute([
        "titre" => $_POST["titre"],
        "categorie" => $_POST["categorie"],
        "id" => $_POST["id"],
        "user_id" => $_SESSION["user_id"]   
 
        ]);
}

header("Location: accueil.php");
exit;