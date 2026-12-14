<?php
// Démarre la session pour pouvoir utiliser $_SESSION
session_start();

// Page protégée : si personne n'est connecté (user_id n'existe pas), on renvoie vers la connexion
// ! veut dire "pas" : !isset = "n'existe pas"
if (!isset($_SESSION["user_id"])) {
    header("Location: connect_screen.php");
    exit; // arrête le script ici
}

// Donne accès à $pdo (la connexion à la base de données)
require_once "connexion.php";

// Les tâches en cours de la personne connectée
// prepare + :user_id = requête "à trous", la valeur est envoyée à part (protège des injections SQL)
$requete = $pdo->prepare("SELECT * FROM taches WHERE statut = 'en_cours' AND user_id = :user_id");
// execute remplit le trou avec l'id de l'utilisateur connecté (gardé dans la session)
$requete->execute(["user_id" => $_SESSION["user_id"]]);
// fetchAll récupère toutes les lignes trouvées, sous forme de tableau
$taches = $requete->fetchAll();

// Même chose pour les tâches terminées (pour l'historique)
$requete = $pdo->prepare("SELECT * FROM taches WHERE statut = 'terminee' AND user_id = :user_id");
$requete->execute(["user_id" => $_SESSION["user_id"]]);
$tachesTerminees = $requete->fetchAll();

// Statistiques du tableau de bord : count compte le nombre d'éléments d'un tableau
$nbRestantes = count($taches);
$nbTerminees = count($tachesTerminees);
$nbTotal = $nbRestantes + $nbTerminees;

// Pourcentage de tâches terminées, arrondi avec round
// Le if évite de diviser par zéro quand l'utilisateur n'a encore aucune tâche
if ($nbTotal > 0) {
    $progression = round($nbTerminees * 100 / $nbTotal);
} else {
    $progression = 0;
}

// Bouton Modifier : l'URL devient accueil.php?modifier=12
// On va chercher cette tâche pour pré-remplir le formulaire de modification
if (isset($_GET["modifier"])) {
    // AND user_id : on ne peut pas ouvrir la tâche d'un autre utilisateur en changeant le numéro dans l'URL
    $requete = $pdo->prepare("SELECT * FROM taches WHERE id = :id AND user_id = :user_id");
    $requete->execute([
        "id" => $_GET["modifier"],
        "user_id" => $_SESSION["user_id"]
    ]);
    // fetch récupère une seule ligne (une seule tâche), ou false si rien n'est trouvé
    $tacheAModifier = $requete->fetch();

    // Tâche introuvable (ou pas à nous) : on recharge l'accueil normal, sans formulaire
    if (!$tacheAModifier) {
        header("Location: accueil.php");
        exit;
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TASK-HUB</title>
    <link rel="stylesheet" href="./CSS/accueil.css">
    <link rel="icon" href="./img/Icon.webp">
</head>

<body>

    <!-- MENU LATERAL -->
    <header>
        <h1>
            <img id="img1" src="./img/coche bleu.webp" alt="coche bleu">
            <span>Task<span class="logo-blue">Hub</span></span>
        </h1>

        <!-- Liens vers les sections de la page (ancres) : le # renvoie vers l'id de la section -->
        <nav>
            <a href="#tableau-de-bord">Tableau de bord</a>
            <a href="#mes-taches">Mes tâches</a>
            <a href="#historique">Historique</a>
        </nav>
        <!-- Bouton déconnexion en bas du menu : return confirm() bloque le lien si on clique sur Annuler -->
        <a href="deconnexion.php" class="deconnexion" onclick="return confirm('Voulez-vous vraiment vous déconnecter ?')">Déconnexion</a>
    </header>

    <!-- CONTENU PRINCIPAL -->
    <main>

        <!-- PRESENTATION -->
        <section class="presentation">
            <div>
                <!-- Le nom de l'utilisateur est gardé dans la session depuis la connexion -->
                <!-- htmlspecialchars : si le nom contient du code HTML, il s'affiche comme du texte (protège contre le XSS) -->
                <h2>Bonjour <?= htmlspecialchars($_SESSION["user_name"]) ?> </h2>
                <p>Bienvenue sur votre espace de travail.</p>
            </div>


            <!-- document.getElementById JS pour selectionner le boutton et ('formulaire-tache').hidden = false pour désactiver le hidden de formulaire-tache -->
            <button type="button" onclick="document.getElementById('formulaire-tache').hidden = false">
                + Ajouter une tâche
            </button>
        </section>

        <!-- FORMULAIRE AJOUTER UNE TACHE -->
        <section id="formulaire-tache" hidden>
            <h2>Ajouter une nouvelle tâche</h2>

            <form action="ajouter_tache.php" method="POST">
                <div>
                    <label for="titre">Nom de la tâche</label>
                    <input type="text" id="titre" name="titre" placeholder="Ex : Réviser PHP" maxlength="255" required>
                </div>

                <div>
                    <label for="categorie">Catégorie</label>
                    <select id="categorie" name="categorie" required>
                        <option value="">Choisir une catégorie</option>
                        <option value="Travail">Travail</option>
                        <option value="Études">Études</option>
                        <option value="Personnel">Personnel</option>
                    </select>
                </div>

                <button type="submit">Enregistrer la tâche</button>
                <button type="button" onclick="document.getElementById('formulaire-tache').hidden = true">
                    Annuler
                </button>
            </form>
        </section>

        <!-- FORMULAIRE MODIFIER : affiché seulement si on a cliqué sur Modifier ($tacheAModifier existe) -->
        <?php if (isset($tacheAModifier)) { ?>
            <section id="formulaire-modifier">
                <h2>Modifier la tâche</h2>
                <!-- POST : le texte tapé est envoyé dans le formulaire, pas dans l'URL -->
                <form action="modifier_tache.php" method="POST">
                    <!-- Champ caché : envoie l'id de la tâche à modifier_tache.php sans l'afficher -->
                    <input type="hidden" name="id" value="<?= $tacheAModifier["id"] ?>">

                    <div>
                        <label for="titre-modifier">Nom de la tâche</label>
                        <input type="text" id="titre-modifier" name="titre" value="<?= htmlspecialchars($tacheAModifier["titre"]) ?>" maxlength="255" required>
                    </div>

                    <!-- value="..." pré-remplit le titre ; selected pré-choisit la catégorie actuelle de la tâche -->
                    <div>
                        <label for="categorie-modifier">Catégorie</label>
                        <select id="categorie-modifier" name="categorie" required>
                            <option value="Travail" <?php if ($tacheAModifier["categorie"] == "Travail") {
                                                        echo "selected";
                                                    } ?>>Travail</option>
                            <option value="Études" <?php if ($tacheAModifier["categorie"] == "Études") {
                                                        echo "selected";
                                                    } ?>>Études</option>
                            <option value="Personnel" <?php if ($tacheAModifier["categorie"] == "Personnel") {
                                                            echo "selected";
                                                        } ?>>Personnel</option>
                        </select>
                    </div>

                    <button type="submit">Enregistrer les modifications</button>
                    <!-- Annuler : on recharge accueil.php sans ?modifier=, donc le formulaire disparaît -->
                    <button type="button" onclick="location.href='accueil.php'">Annuler</button>
                </form>
            </section>
        <?php } ?>


        <!-- TABLEAU DE BORD -->
        <section class="dashboard" id='tableau-de-bord'>
            <h2>Tableau de bord</h2>

            <!-- Les chiffres sont calculés en haut du fichier, ici on les affiche simplement -->
            <div class="stats">
                <div class="card">
                    <h3>Total</h3>
                    <p><?= $nbTotal ?></p>
                </div>

                <div class="card">
                    <h3>Terminées</h3>
                    <p><?= $nbTerminees ?></p>
                </div>

                <div class="card">
                    <h3>Restantes</h3>
                    <p><?= $nbRestantes ?></p>
                </div>

                <div class="card">
                    <h3>Progression</h3>
                    <p><?= $progression ?> %</p>
                </div>
            </div>
        </section>

        <!-- RECHERCHE ET FILTRES -->
        <section class="filters" id='mes-taches'>
            <h2>Mes tâches</h2>

            <div class="filter-bar">
                <input type="search" placeholder="🔍 Rechercher une tâche...">

                <button>Toutes</button>
                <button>En cours</button>
                <button>Terminées</button>

                <select>
                    <option>Toutes les catégories</option>
                    <option>Travail</option>
                    <option>Études</option>
                    <option>Personnel</option>
                </select>
            </div>
        </section>

        <!-- LISTE DES TACHES -->

        <section class="tasks">

            <!-- Message affiché quand il n'y a aucune tâche en cours -->
            <?php if ($nbRestantes == 0) { ?>
                <p class="vide">Aucune tâche en cours. Cliquez sur « + Ajouter une tâche » pour ajouter une tâche</p>
            <?php } ?>

            <!-- foreach : on répète ce bloc HTML pour chaque tâche en cours -->
            <?php foreach ($taches as $tache) { ?>
                <article class="task">
                    <div>
                        <h3><?= htmlspecialchars($tache["titre"]) ?></h3>
                        <p data-categorie="<?= htmlspecialchars($tache["categorie"]) ?>"><?= htmlspecialchars($tache["categorie"]) ?></p>
                    </div>

                    <!-- confirm() demande une confirmation, puis location.href envoie vers la page avec l'id de la tâche dans l'URL -->
                    <div class="actions">
                        <button onclick="if (confirm('Terminer cette tâche ?')) 
                { location.href='terminer_tache.php?id=<?= $tache["id"] ?>' }">Terminer</button>
                        <button onclick="if (confirm('Voulez-vous modifier cette tâche ?'))
                { location.href='accueil.php?modifier=<?= $tache["id"] ?>' }">Modifier</button>
                        <button onclick="if (confirm('Supprimer cette tâche ?')) 
                { location.href='supprimer_tache.php?id=<?= $tache["id"] ?>' }">Supprimer</button>
                    </div>
                </article>
            <?php } ?>

        </section>

        <!-- HISTORIQUE DES TACHES TERMINEES -->

        <section class="history" id='historique'>
            <h2>Historique</h2>
            <p class="history-description">Retrouvez ici vos tâches terminées.</p>

            <!-- Message affiché quand aucune tâche n'est terminée -->
            <?php if ($nbTerminees == 0) { ?>
                <p class="vide">Aucune tâche terminée pour l'instant.</p>
            <?php } ?>

            <?php foreach ($tachesTerminees as $tache) { ?>
                <article class="history-task">
                    <div class="history-check" aria-hidden="true">✓</div>

                    <div class="history-details">
                        <h3><?= htmlspecialchars($tache["titre"]) ?></h3>
                        <p class="history-category"><?= htmlspecialchars($tache["categorie"]) ?></p>
                        <p class="history-date">
                            Terminée le
                            <!-- strtotime lit la date de la BDD, date() l'affiche au format français (ex : 14/12/2026 à 15:06) -->
                            <time><?= date("d/m/Y à H:i", strtotime($tache["date_fin"])) ?></time>
                        </p>
                    </div>

                    <span class="history-status">Terminée</span>
                </article>
            <?php } ?>
        </section>

    </main>

</body>

</html>