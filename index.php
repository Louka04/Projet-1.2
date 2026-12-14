<?php

// Page d'entrée du site : quand on tape juste l'adresse du dossier, le serveur ouvre index.php
// On renvoie directement vers la page de connexion (si on est déjà connecté, elle renvoie vers l'accueil)
header("Location: connect_screen.php");
exit; // arrête le script ici
