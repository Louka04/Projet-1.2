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

// L'id de la tâche arrive par l'URL : supprimer_tache.php?id=12
if (isset($_GET["id"])) {
    // AND user_id = :user_id : on ne supprime que si la tâche appartient à la personne connectée
    // Si quelqu'un tape l'id d'une tâche d'un autre dans l'URL, rien n'est supprimé
    $requete = $pdo->prepare("DELETE FROM taches WHERE id = :id AND user_id = :user_id");
    // execute remplit les 2 trous : l'id de la tâche et l'id de l'utilisateur connecté
    $requete->execute(["id" => $_GET["id"],
                    "user_id" => $_SESSION["user_id"]
    ]);

    }

// Retour à l'accueil, qui affichera la liste mise à jour
header("Location: accueil.php");
exit;



