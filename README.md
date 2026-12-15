# TaskHub

TaskHub est un site pour noter et suivre ses tâches : on crée un compte, on ajoute ses tâches, puis on les marque comme terminées.

Ce guide explique comment l'installer sur un ordinateur Windows.

## Étape 1 : Installer XAMPP

TaskHub a besoin d'un logiciel gratuit, XAMPP, pour fonctionner sur votre ordinateur.

1. Allez sur le site https://www.apachefriends.org/fr/index.html
2. Cliquez sur "XAMPP pour Windows". Le téléchargement commence.
3. Une fois le téléchargement terminé, ouvrez votre dossier "Téléchargements" et double-cliquez sur le fichier qui commence par "xampp-windows".
4. Cliquez sur "Next" à chaque écran, sans rien changer. Le dossier d'installation doit rester "C:\xampp".
5. Attendez la fin de l'installation, puis cliquez sur "Finish".

## Étape 2 : Télécharger TaskHub

1. Allez sur la page https://github.com/Louka04/Projet-1.2
2. Cliquez sur le bouton vert "Code", puis sur "Download ZIP".
3. Ouvrez votre dossier "Téléchargements". Vous y trouvez un fichier "Projet-1.2-main.zip".
4. Faites un clic droit sur ce fichier, puis "Extraire tout...", puis "Extraire". Un dossier "Projet-1.2-main" apparaît.
5. Renommez ce dossier en "Projet-1.2" (clic droit sur le dossier, puis "Renommer").

## Étape 3 : Mettre TaskHub au bon endroit

XAMPP ne peut lire que les sites placés dans un dossier précis : "C:\xampp\htdocs".

1. Ouvrez l'Explorateur de fichiers.
2. Dans la barre d'adresse en haut, tapez C:\xampp\htdocs puis appuyez sur Entrée.
3. Déplacez le dossier "Projet-1.2" dans ce dossier "htdocs".

Vous devez obtenir ce chemin : C:\xampp\htdocs\Projet-1.2

## Étape 4 : Démarrer XAMPP

1. Cliquez sur le menu Démarrer de Windows et tapez "XAMPP Control Panel", puis ouvrez-le.
2. Une fenêtre s'ouvre avec une liste. Cliquez sur le bouton "Start" sur la ligne "Apache".
3. Cliquez sur le bouton "Start" sur la ligne "MySQL".
4. Les mots "Apache" et "MySQL" doivent devenir verts.
5. Si Windows affiche une fenêtre "Pare-feu", cliquez sur "Autoriser l'accès".

Laissez cette fenêtre ouverte tant que vous utilisez TaskHub.

## Étape 5 : Créer la base de données

TaskHub enregistre les comptes et les tâches dans une "base de données". Il faut la créer une seule fois.

1. Ouvrez votre navigateur internet (Chrome, Firefox, Edge...).
2. Tapez cette adresse dans la barre en haut : http://localhost/phpmyadmin puis appuyez sur Entrée.
3. Dans la colonne de gauche, cliquez sur "Nouvelle base de données".
4. Dans la case "Nom de base de données", tapez : taskhub (tout en minuscules)
5. Cliquez sur "Créer".

## Étape 6 : Créer les tables

Il faut maintenant importer 4 fichiers, un par un, dans l'ordre. Ils se trouvent dans le dossier C:\xampp\htdocs\Projet-1.2\database\migrations

1. Dans la colonne de gauche de phpMyAdmin, cliquez sur "taskhub".
2. En haut, cliquez sur l'onglet "Importer".
3. Cliquez sur "Parcourir..." (ou "Choisir un fichier"), allez dans le dossier C:\xampp\htdocs\Projet-1.2\database\migrations et choisissez le fichier "001_creation_utilisateurs.sql".
4. Descendez en bas de la page et cliquez sur "Importer". Un message vert doit s'afficher.
5. Recommencez les points 2 à 4 avec les autres fichiers, dans cet ordre :
   - 002_creation_taches.sql
   - 003_ajout_jeton_souvenir.sql
   - 004_ajout_tache_utilisateurs.sql

Pour vérifier : en cliquant sur "taskhub" à gauche, vous devez voir deux tables, "taches" et "utilisateurs".

L'installation est terminée.

## Lancer TaskHub

À chaque fois que vous voulez utiliser TaskHub :

1. Ouvrez le XAMPP Control Panel et cliquez sur "Start" pour Apache et pour MySQL (voir étape 4).
2. Dans votre navigateur, allez à l'adresse : http://localhost/Projet-1.2/

Quand vous avez fini, vous pouvez cliquer sur "Stop" pour Apache et MySQL, puis fermer XAMPP.

## Utiliser TaskHub

Créer un compte (la première fois) :

1. Sur la page de connexion, cliquez sur "Inscrivez-vous".
2. Remplissez un nom d'utilisateur (entre 3 et 30 caractères), une adresse e-mail et un mot de passe (8 caractères minimum).
3. Cliquez sur "Crée un compte". Vous revenez sur la page de connexion.

Se connecter :

1. Tapez votre e-mail et votre mot de passe.
2. Cochez "Se souvenir de moi dans ce navigateur" si vous voulez rester connecté.
3. Cliquez sur "Se connecter".

Ajouter une tâche :

1. Cliquez sur "+ Ajouter une tâche".
2. Écrivez le titre de la tâche et choisissez une catégorie (Travail, Études ou Personnel).
3. Cliquez sur "Enregistrer la tâche".

Gérer ses tâches (dans la partie "Mes tâches") :

- "Terminer" : la tâche est finie, elle passe dans la partie "Historique".
- "Modifier" : pour changer le titre ou la catégorie.
- "Supprimer" : pour effacer la tâche.

Le "Tableau de bord" affiche le nombre de tâches, combien sont terminées et votre progression.

Pour quitter, cliquez sur "Déconnexion" en bas de la page.
