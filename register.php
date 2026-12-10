<?php
// Donne accès à $pdo (la connexion à la base de données)
require_once "connexion.php";

// Valeurs par défaut (utilisées quand la page est juste affichée, sans envoi du formulaire)
$erreurs = [];   // liste des messages d'erreur à afficher
$user_name = ""; // pour réafficher ce qui a été tapé si erreur
$mail = ""; //idem


// Traitement seulement quand le formulaire a été envoyé
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // ?? "" = si le champ n'existe pas, on met une chaîne vide (évite un warning)
    // trim enlève les espaces au début et à la fin (pas sur le mot de passe : les espaces comptent)
    $password = $_POST["password"] ?? "";
    $mail = trim($_POST["mail"] ?? "");
    $user_name = trim($_POST["user_name"] ?? "");

    // mb_strlen compte les caractères
    if (mb_strlen($user_name) < 3 || mb_strlen($user_name) > 30) {
        $erreurs[] = "Le nom d'utilisateur doit contenir entre 3 et 30 caractères";
    }
    // filter_var vérifie que le mail a un format valide (renvoie false sinon)
    if (!filter_var($mail, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = "L'adresse e-mail n'est pas valide.";
    }
    if (mb_strlen($password) < 8) {
        $erreurs[] = "Votre mot de passe doit contenir au minimum 8 caractères";
    }
    // On n'enregistre en BDD que s'il n'y a aucune erreur
    if (empty($erreurs)) {
        // On ne stocke jamais le vrai mot de passe : password_hash le transforme en hash
        // PASSWORD_DEFAULT = l'algorithme recommandé par PHP.
        $hash = password_hash($password, PASSWORD_DEFAULT);
        // try/catch : si la requête plante, on attrape l'erreur au lieu d'avoir une page d'erreur
        try {
            // prepare + :marqueurs = requête "à trous", les valeurs sont envoyées à part (protège des injections SQL)
            $requete = $pdo->prepare(
                "INSERT INTO utilisateurs (user_name, mail, password)
                VALUES (:user_name, :mail, :password)"
            );
            // execute remplit les trous (les clés doivent avoir le même nom que les :marqueurs)
            $requete->execute([
                "user_name" => $user_name,
                "mail"      => $mail,
                "password"  => $hash
            ]);
            // Compte créé : on envoie vers la page de connexion
            header("Location: connect_screen.php");
            exit; // arrête le script ici
        } catch (PDOException $e) {
            // 1062 = code MySQL "doublon" : le nom ou le mail existe déjà (colonnes UNIQUE)
            if ($e->errorInfo[1] === 1062) {
                $erreurs[] = "Le nom d'utilisateur ou l'adresse mail est déjà utilisé";
            } else {
                // Autre erreur qu'on ne sait pas gérer : on la relance pour la voir
                throw $e;
            }
        }
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./CSS/register.css">
    <link rel="icon" href="./img/Icon.webp">
    <title>TaskHub - Page d'inscription</title>
</head>

<body>
    <main class="main_container">
        <div class="form_container">
            <div class="title_container">
                <img src="./img/coche bleu.webp" alt="coche bleu">
                <h1 class="taskhub">Task<span class="hub">Hub</span></h1>
                <p>Devenez productif !</p>
            </div>
            <!-- Affiche les erreurs s'il y en a. htmlspecialchars empêche d'injecter du JS dans la page -->
            <?php if (!empty($erreurs)) : ?>
                <div class="erreur">
                    <?php foreach ($erreurs as $erreur) : ?>
                        <p><?= htmlspecialchars($erreur) ?></p>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <form action="" method="POST" class="form">
                <div class="user_name_container">
                    <p>Entrez votre nom d'utilisateur :</p>
                    <div class="user_name">
                        <img src="./img/user-regular.webp" alt="user-regular">
                        <input class="form_content" type="text" placeholder="Nom d'utilisateur" name="user_name" value="<?= htmlspecialchars($user_name) ?>">
                    </div>
                </div>
                <div class="mail_container">
                    <p>Entrez votre mail :</p>
                    <div class="mail">
                        <img src="./img/Mail.webp" alt="logo mail">
                        <input class="form_content" type="email" name="mail" id="mail" placeholder="exemple@domaine.fr" value="<?= htmlspecialchars($mail) ?>">
                    </div>
                </div>
                <div class="password_container">
                    <p>Entrez votre mot de passe :</p>
                    <div class="password">
                        <img src="./img/Cadenat.webp" alt="logo mdp">
                        <input class="form_content" type="password" name="password" id="mdp" placeholder="Mot de passe">
                    </div>
                </div>
                <div class="sign_container">
                    <input type="submit" value="Crée un compte &#10132;" id="sign_in" name="sign_in">
                </div>
            </form>

        </div>
    </main>
</body>

</html>