<?php

// Informations pour se connecter à la base de données (réglages par défaut de XAMPP)
$host = "localhost";   // le serveur MySQL est sur le même ordinateur
$dbname = "taskhub";   // le nom de la base de données
$username = "root";    // l'utilisateur MySQL
$password = "";        // pas de mot de passe sur XAMPP

// try/catch : si la connexion plante, on attrape l'erreur au lieu d'afficher une page d'erreur
try {
    // PDO = l'outil de PHP pour parler à la base de données
    // charset=utf8mb4 pour que les accents (é, è, à...) soient bien enregistrés
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    // En cas d'erreur SQL, PDO lance une exception (une erreur qu'on voit tout de suite) au lieu de rien dire
    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );
} catch (PDOException $e) {
    // On garde le vrai message d'erreur dans le journal du serveur (pas affiché au visiteur)
    error_log($e->getMessage());
    // Le visiteur voit seulement un message simple, sans détails techniques
    die("Erreur de connexion à la base de données.");
}
