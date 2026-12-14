<?php
// Démarre la session pour pouvoir utiliser $_SESSION
session_start();

// Si personne n'est connecté (user_id n'existe pas), on renvoie vers la page de connexion
// ! veut dire "pas" : !isset = "n'existe pas"
if (!isset($_SESSION["user_id"])) {
    header("Location: connect_screen.php");
    exit; // arrête le script ici
}

// Donne accès à $pdo (la connexion à la base de données)
require_once "connexion.php";

// Traitement seulement quand le formulaire a été envoyé
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // ?? "" = si le champ n'existe pas, on met une chaîne vide (évite un warning)
    // trim enlève les espaces au début et à la fin du titre
    $titre = trim($_POST["titre"] ?? "");
    $categorie = $_POST["categorie"] ?? "";

    // Liste des catégories autorisées
    $categories = ["Travail", "Études", "Personnel"];

    // On vérifie côté serveur : le HTML (required, la liste) peut être modifié avec F12
    // || veut dire "OU" : on refuse si le titre est vide OU si la catégorie n'est pas dans la liste
    if ($titre === "" || !in_array($categorie, $categories, true)) {
        die("Titre ou catégorie invalide.");
    }

    // Requête "à trous" : les :marqueurs seront remplis par execute (protège des injections SQL)
    // user_id = le propriétaire de la tâche, pour que chacun ne voie que ses tâches
    $sql = "INSERT INTO taches (titre, categorie, user_id)
            VALUES (:titre, :categorie, :user_id)";

    $requete = $pdo->prepare($sql);

    // execute remplit les trous (les clés ont le même nom que les :marqueurs)
    // L'id de l'utilisateur vient de la session (et pas du formulaire) : le visiteur ne peut pas le changer
    $requete->execute([
        "titre" => $titre,
        "categorie" => $categorie,
        "user_id" => $_SESSION["user_id"]
    ]);

    // Tâche ajoutée : retour à l'accueil
    header("Location: accueil.php");
    exit;
}

// Si on arrive sur cette page sans envoyer le formulaire, on retourne simplement à l'accueil
header("Location: accueil.php");
exit;

