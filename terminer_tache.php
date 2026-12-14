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

// L'id de la tâche arrive par l'URL : terminer_tache.php?id=12
if (isset($_GET["id"])) {
    // On ne supprime pas la tâche : on change son statut en 'terminee' pour qu'elle passe dans l'historique
    // NOW() = la date et l'heure actuelles, enregistrées comme date de fin
    // AND user_id = :user_id : on ne peut terminer que ses propres tâches
    $requete = $pdo->prepare("UPDATE taches SET statut = 'terminee', date_fin = NOW() WHERE id = :id AND user_id = :user_id");
    // execute remplit les 2 trous : l'id de la tâche et l'id de l'utilisateur connecté
    $requete->execute([
        "id" => $_GET["id"],
        "user_id" => $_SESSION["user_id"]
    ]);
}

// Retour à l'accueil : la tâche apparaît maintenant dans l'historique
header("Location: accueil.php");
exit;



