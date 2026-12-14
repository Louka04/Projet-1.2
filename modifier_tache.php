<?php

// Démarre la session pour pouvoir utiliser $_SESSION
session_start();

// Si personne n'est connecté, on renvoie vers la page de connexion
if (!isset($_SESSION["user_id"])) {
    header("Location: connect_screen.php");
    exit; // arrête le script ici
}

// Donne accès à $pdo (la connexion à la base de données)
require_once "connexion.php";

// Les données arrivent du formulaire Modifier (en POST)
// L'id vient du champ caché <input type="hidden" name="id">
if (isset($_POST["id"])) {

    // trim enlève les espaces au début et à la fin (un titre fait que d'espaces devient vide)
    $titre = trim($_POST["titre"]);
    $categorie = $_POST["categorie"];

    // Liste des catégories autorisées
    $categories = ['Travail','Personnel','Études'];
    // Vérification côté serveur : le HTML (required, la liste) peut être modifié avec F12
    // || veut dire "OU" : si le titre est vide OU si la catégorie n'est pas dans la liste, on n'enregistre rien
    if ($titre == "" || !in_array($categorie , $categories)){
        header("Location: accueil.php");
        exit;
    }
    // On met à jour le titre et la catégorie, seulement si la tâche appartient à la personne connectée
    $requete = $pdo->prepare("UPDATE taches SET titre = :titre, categorie  = :categorie WHERE id = :id AND user_id = :user_id");
    // execute remplit les 4 trous : on enregistre les valeurs vérifiées ($titre, $categorie)
    $requete->execute([
        "titre" => $titre,
        "categorie" => $categorie,
        "id" => $_POST["id"],
        "user_id" => $_SESSION["user_id"]

        ]);
}

// Retour à l'accueil, qui affichera la tâche modifiée
header("Location: accueil.php");
exit;
