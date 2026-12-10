<?php

// Démarre la session pour pouvoir utiliser $_SESSION
session_start();

// si l'utilisateur est déjà connecté (navigateur resté ouvert), pas besoin du formulaire
if (isset($_SESSION["user_id"]) === true) {
    header("Location: accueil.php"); // redirige vers l'accueil
    exit;
}

// Donne accès à $pdo (la connexion à la base de données)
require_once "connexion.php";

//"Se souvenir de moi"
// Si le navigateur a gardé le cookie jeton_souvenir, on cherche l'utilisateur qui a ce jeton en BDD
if (isset($_COOKIE["jeton_souvenir"])) {
    // prepare + :jeton_souvenir = requête "à trous", la valeur est envoyée à part (protège des injections SQL)
    $requete = $pdo->prepare("SELECT * FROM utilisateurs WHERE jeton_souvenir = :jeton_souvenir");
    // execute remplit le trou :jeton_souvenir avec la valeur du cookie
    $requete->execute(["jeton_souvenir" => $_COOKIE["jeton_souvenir"]]);
    // fetch récupère la ligne trouvée sous forme de tableau
    // ou false si aucun utilisateur n'a ce jeton
    $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);
    if ($utilisateur !== false) {
        // Change le numéro de session pour éviter qu'on réutilise un ancien numéro (sécurité)
        session_regenerate_id(true);
        // On mémorise l'utilisateur connecté (les noms des clés sont choisis par nous)
        $_SESSION["user_id"] = $utilisateur["id"];
        $_SESSION["user_name"] = $utilisateur["user_name"];
        header("Location: accueil.php");
        exit;
    }
    // Si le jeton est faux ou périmé, on ne fait rien : le formulaire s'affiche normalement
}

// Valeurs par défaut (utilisées quand la page est juste affichée, sans envoi du formulaire)
$se_souvenir = false;
$erreurs = []; // liste des messages d'erreur à afficher
$mail = "";    // pour réafficher le mail tapé si erreur

//traitement du formulaire, seulement quand il a été envoyé
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // ?? "" = si le champ n'existe pas, on met une chaîne vide (évite un warning)
    // trim enlève les espaces au début et à la fin
    $mail = trim($_POST["mail"] ?? "");
    $password = $_POST["password"] ?? "";
    // Une case non cochée n'est pas envoyée du tout, donc isset donne true si cochée, false sinon
    $se_souvenir = isset($_POST["se_souvenir"]);

    if (empty($mail)) {
        $erreurs[] = "Veuillez saisir votre adresse mail";
    }
    if (empty($password)) {
        $erreurs[] = "Veuillez saisir votre mot de passe";
    }

    // On ne va en BDD que s'il n'y a aucune erreur
    if (empty($erreurs)) {
        // On cherche l'utilisateur qui a ce mail
        $requete = $pdo->prepare("SELECT * FROM utilisateurs WHERE mail = :mail");
        $requete->execute(["mail" => $mail]);
        // Tableau avec les infos de l'utilisateur, ou false si le mail n'existe pas
        $utilisateur = $requete->fetch(PDO::FETCH_ASSOC);

        // password_verify compare le mot de passe tapé avec le hash stocké en BDD
        // Même message dans les deux cas pour ne pas dire si le mail existe ou non (sécurité)
        if ($utilisateur === false || !password_verify($password, $utilisateur["password"])) {
            $erreurs[] = "Mail ou mot de passe incorrect.";
        } else {
            // Case "Se souvenir de moi" cochée : on crée un jeton
            if ($se_souvenir === true) {
                // random_bytes(32) = 32 octets au hasard, bin2hex les transforme en 64 caractères lisibles
                $jeton = bin2hex(random_bytes(32));
                // On enregistre le jeton dans la ligne de cet utilisateur (WHERE id = son id)
                $requete = $pdo->prepare("UPDATE utilisateurs SET jeton_souvenir = :jeton WHERE id = :id");
                // Pas de fetch après un UPDATE : il ne renvoie pas de ligne
                $requete->execute([
                    "jeton" => $jeton,
                    "id" => $utilisateur["id"],
                ]);
                $optionCookie = [
                    // Date d'expiration : maintenant + 30 jours (60 s x 60 min x 24 h x 30 j)
                    "expires" => time() + 60 * 60 * 24 * 30,
                    // Le cookie est envoyé pour toutes les pages du site
                    "path" => "/",
                    // Le JavaScript de la page ne peut pas lire le cookie (protège contre le vol du jeton)
                    "httponly" => true,
                    // Les autres sites ne peuvent pas envoyer ce cookie à ta place
                    "samesite" => "Lax",
                ];

                // Le navigateur garde le même jeton dans un cookie
                setcookie("jeton_souvenir", $jeton, $optionCookie);
            }

            // Connexion réussie : nouveau numéro de session puis on mémorise l'utilisateur
            session_regenerate_id(true);
            $_SESSION["user_id"] = $utilisateur["id"];
            $_SESSION["user_name"] = $utilisateur["user_name"];
            header("Location: accueil.php");
            exit;
        }
    }
}

?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./CSS/connect.css">
    <link rel="icon" href="./img/Icon.webp">
    <title>TaskHub Connection</title>
</head>

<body>
    <!-- Cote gauche présentation -->

    <section class="cote_gauche">
        <div class="Titre">
            <img src="./img/coche bleu.webp" alt="Choche bleu">
            <h1 class="taskhub">Task<span class="hub">Hub</span></h1>
            <p>Organisez vos tâches, simplifiez votre contidien !</p>
        </div>

        <!-- LOGO -->

        <div class="logo">
            <img id="logo" src="./img/Interface connection.webp" alt="Logo présentation">
        </div>

        <!-- PRESENTATION -->

        <div class="Presentation">
            <div>
                <img id="img1" src="./img/Choche bleu ronde.webp" alt="Choche bleu ronde">
                <h4 id="txt1">Gérez</h4>
                <p id="p1">vos tâches facilement</p>
            </div>

            <div>
                <img id="img2" src="./img/Filtre.webp" alt="Filtre">
                <h4 id="txt1">Organisez</h4>
                <p id="p2">par catégories et priorités</p>
            </div>

            <div>
                <img id="img3" src="./img/signal.webp" alt="Signal">
                <h4 id="txt1">Progressez</h4>
                <p id="p3">jour après jour</p>
            </div>

        </div>

    </section>

    <!-- Cote droit connection -->

    <section class="cote_droit">
        <div class="cadre_formulaire">
            <div>
                <div class="titre">
                    <h3>Se connceter à</h3>
                    <h2 class="taskhub">Task<span class="hub">Hub</span></h2> <br>
                    <p>Heureux de vous revoir !</p>
                </div>

                <!-- FORMULAIRE CONNECTION -->
                <!-- Affiche les erreurs s'il y en a. htmlspecialchars empêche d'injecter du HTML/JS dans la page -->
                <?php if (!empty($erreurs)) : ?>
                    <div class="erreur">
                        <?php foreach ($erreurs as $erreur): ?>
                            <p><?= htmlspecialchars($erreur) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <form action="" method="post" class="Formulaire">
                    <p>Adresse e-mail</p>
                    <div class="connect_container">
                        <img src="./img/Mail.webp" alt="logo mail">
                        <input type="email" name="mail" id="mail" placeholder="exmple@domaine.fr" value="<?= htmlspecialchars($mail) ?>">
                    </div>
                    <p>Mot de passe</p>
                    <div class="connect_container">
                        <img src="./img/Cadenat.webp" alt="logo mdp">
                        <input type="password" name="password" id="mdp" placeholder="Mot de passe">
                    </div>
                    <div class="checkbox">
                        <img src="./img/se-souvenir.svg" alt="logo se souvenir de moi">
                        <input type="checkbox" name="se_souvenir" id="checkbox">
                        <p>Se souvenir de moi dans ce navigateur ?</p>
                    </div>
                    <div class="connect">
                        <input type="submit" class="connect_div" name="connect" id="connect" value="Se connecter &#10132;">
                    </div>
                </form>
            </div>

            <!-- RREDIRECTION VERS PAGE CREATION COMPTE -->
            <div class="sign">
                <p id="separation">ou</p>
                <p>Pas de compte ?</p>
                <p><a href="./register.php" id="sign_lien">Inscrivez-vous</a> !</p>
            </div>
        </div>

    </section>
</body>

</html>