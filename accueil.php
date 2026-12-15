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

// Filtres : on lit les choix envoyés dans l'URL (accueil.php?recherche=...&categorie=...)
// Par défaut c'est vide = pas de filtre. isset évite un avertissement quand l'URL ne contient rien
$recherche = "";
if (isset($_GET["recherche"])) {
    $recherche = trim($_GET["recherche"]);
}

$categorieChoisie = "";
if (isset($_GET["categorie"])) {
    $categorieChoisie = $_GET["categorie"];
}

$statutChoisi = "";
if (isset($_GET["statut"])) {
    $statutChoisi = $_GET["statut"];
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

    <!-- ========== MENU À GAUCHE ========== -->
    <header>

        <!-- Logo -->
        <h1>
            <img id="img1" src="./img/coche bleu.webp" alt="coche bleu">
            <span>Task<span class="logo-blue">Hub</span></span>
        </h1>

        <!-- Liens du menu : "#mes-taches" descend jusqu'à la section qui a id="mes-taches" -->
        <nav>
            <a href="#tableau-de-bord">Tableau de bord</a>
            <a href="#mes-taches">Mes tâches</a>
            <a href="#historique">Historique</a>
        </nav>

        <!-- Déconnexion : si on clique sur Annuler dans la fenêtre, le lien est bloqué -->
        <a href="deconnexion.php" class="deconnexion" onclick="return confirm('Voulez-vous vraiment vous déconnecter ?')">Déconnexion</a>
    </header>

    <!-- ========== CONTENU PRINCIPAL ========== -->
    <main>

        <!-- ========== BONJOUR ========== -->
        <section class="presentation">
            <div>
                <!-- Le nom vient de la session (enregistré à la connexion) -->
                <h2>Bonjour <?= htmlspecialchars($_SESSION["user_name"]) ?> </h2>
                <p>Bienvenue sur votre espace de travail.</p>
            </div>

            <!-- Au clic, on affiche le formulaire d'ajout (on enlève son "hidden") -->
            <button type="button" onclick="document.getElementById('formulaire-tache').hidden = false">
                + Ajouter une tâche
            </button>
        </section>

        <!-- ========== FORMULAIRE AJOUTER ========== -->
        <!-- Caché au départ (hidden), envoyé à ajouter_tache.php -->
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
                <!-- Annuler : on recache le formulaire -->
                <button type="button" onclick="document.getElementById('formulaire-tache').hidden = true">
                    Annuler
                </button>
            </form>
        </section>

        <!-- ========== FORMULAIRE MODIFIER ========== -->
        <!-- Affiché seulement après un clic sur Modifier (l'URL contient ?modifier=) -->
        <?php if (isset($tacheAModifier)) { ?>
            <section id="formulaire-modifier">
                <h2>Modifier la tâche</h2>
                <form action="modifier_tache.php" method="POST">
                    <!-- Champ caché : envoie le numéro de la tâche sans l'afficher -->
                    <input type="hidden" name="id" value="<?= $tacheAModifier["id"] ?>">

                    <!-- value="..." : le titre actuel est déjà écrit dans la case -->
                    <div>
                        <label for="titre-modifier">Nom de la tâche</label>
                        <input type="text" id="titre-modifier" name="titre" value="<?= htmlspecialchars($tacheAModifier["titre"]) ?>" maxlength="255" required>
                    </div>

                    <!-- selected : la catégorie actuelle est déjà choisie dans la liste -->
                    <div>
                        <label for="categorie-modifier">Catégorie</label>
                        <select id="categorie-modifier" name="categorie" required>
                            <option value="Travail" <?php if ($tacheAModifier["categorie"] == "Travail") { echo "selected"; } ?>>Travail</option>
                            <option value="Études" <?php if ($tacheAModifier["categorie"] == "Études") { echo "selected"; } ?>>Études</option>
                            <option value="Personnel" <?php if ($tacheAModifier["categorie"] == "Personnel") { echo "selected"; } ?>>Personnel</option>
                        </select>
                    </div>

                    <button type="submit">Enregistrer les modifications</button>
                    <!-- Annuler : on revient sur accueil.php sans ?modifier=, le formulaire disparaît -->
                    <button type="button" onclick="location.href='accueil.php'">Annuler</button>
                </form>
            </section>
        <?php } ?>

        <!-- ========== TABLEAU DE BORD ========== -->
        <section class="dashboard" id="tableau-de-bord">
            <h2>Tableau de bord</h2>

            <!-- Les chiffres sont calculés en haut du fichier -->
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

        <!-- ========== RECHERCHE ET FILTRES ========== -->
        <!-- Formulaire en GET : les choix vont dans l'URL (accueil.php?recherche=...&categorie=...) -->
        <section class="filters" id="mes-taches">
            <h2>Mes tâches</h2>

            <form class="filter-bar" action="accueil.php" method="GET">
                <input type="search" name="recherche" placeholder="🔍 Rechercher une tâche...">

                <select name="categorie">
                    <option value="">Toutes les catégories</option>
                    <option value="Travail">Travail</option>
                    <option value="Études">Études</option>
                    <option value="Personnel">Personnel</option>
                </select>

                <select name="statut">
                    <option value="">Tous les statuts</option>
                    <option value="en_cours">En cours</option>
                    <option value="terminee">Terminées</option>
                </select>
                
                <button type="submit">Filtrer</button>
            </form>
        </section>

        <!-- ========== TÂCHES EN COURS ========== -->
        <!-- Filtre statut : on affiche cette section si aucun statut n'est choisi OU si on a choisi "En cours" -->
        <?php if ($statutChoisi == "" || $statutChoisi == "en_cours") { ?>
        <section class="tasks">

            <!-- Message si la liste est vide -->
            <?php if ($nbRestantes == 0) { ?>
                <p class="vide">Aucune tâche en cours. Cliquez sur « + Ajouter une tâche » pour ajouter une tâche</p>
            <?php } ?>

            <!-- Une carte par tâche : le foreach répète ce bloc pour chaque tâche -->
            <?php foreach ($taches as $tache) { ?>
                <!-- Filtre catégorie : on affiche la tâche si aucune catégorie n'est choisie OU si c'est la bonne -->
                <?php if ($categorieChoisie == "" || $tache["categorie"] == $categorieChoisie) { ?>
                    <!-- Filtre recherche : on affiche la tâche si son titre contient le mot tapé (si rien n'est tapé, tout s'affiche) -->
                    <?php if (str_contains(strtolower($tache["titre"]), strtolower($recherche))) { ?>
                        <article class="task">
                            <!-- htmlspecialchars : le texte tapé par l'utilisateur s'affiche comme du texte, jamais comme du code -->
                            <div>
                                <h3><?= htmlspecialchars($tache["titre"]) ?></h3>
                                <p data-categorie="<?= htmlspecialchars($tache["categorie"]) ?>"><?= htmlspecialchars($tache["categorie"]) ?></p>
                            </div>

                            <!-- Chaque bouton demande confirmation, puis envoie le numéro de la tâche dans l'URL -->
                            <div class="actions">
                                <button onclick="if (confirm('Terminer cette tâche ?')) { location.href='terminer_tache.php?id=<?= $tache["id"] ?>' }">Terminer</button>
                                <button onclick="if (confirm('Voulez-vous modifier cette tâche ?')) { location.href='accueil.php?modifier=<?= $tache["id"] ?>' }">Modifier</button>
                                <button onclick="if (confirm('Supprimer cette tâche ?')) { location.href='supprimer_tache.php?id=<?= $tache["id"] ?>' }">Supprimer</button>
                            </div>
                        </article>
                    <?php } ?>
                <?php } ?>
            <?php } ?>
        </section>
        <?php } ?>

        <!-- ========== HISTORIQUE ========== -->
        <!-- Filtre statut : on affiche l'historique si aucun statut n'est choisi OU si on a choisi "Terminées" -->
        <?php if ($statutChoisi == "" || $statutChoisi == "terminee") { ?>
        <section class="history" id="historique">
            <h2>Historique</h2>
            <p class="history-description">Retrouvez ici vos tâches terminées.</p>

            <!-- Message si aucune tâche n'est terminée -->
            <?php if ($nbTerminees == 0) { ?>
                <p class="vide">Aucune tâche terminée pour l'instant.</p>
            <?php } ?>

            <!-- Une carte par tâche terminée -->
            <?php foreach ($tachesTerminees as $tache) { ?>
                <article class="history-task">
                    <div class="history-check" aria-hidden="true">✓</div>

                    <div class="history-details">
                        <h3><?= htmlspecialchars($tache["titre"]) ?></h3>
                        <p class="history-category"><?= htmlspecialchars($tache["categorie"]) ?></p>
                        <p class="history-date">
                            Terminée le
                            <!-- Date affichée au format français : 14/12/2026 à 15:06 -->
                            <time><?= date("d/m/Y à H:i", strtotime($tache["date_fin"])) ?></time>
                        </p>
                    </div>

                    <span class="history-status">Terminée</span>
                </article>
            <?php } ?>
        </section>
        <?php } ?>

    </main>

</body>

</html>