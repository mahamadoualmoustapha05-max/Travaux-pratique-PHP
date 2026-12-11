# TP PHP — CRUD et Upload

Ce sous-dossier contient les deux ateliers demandés :

- **TP CRUD** : création, lecture, modification, suppression, recherche et tri avec PDO/MySQL.
- **TP Upload** : téléversement sécurisé, galerie, aperçu et suppression des images/PDF.

## Installation locale

1. Copiez le modèle PHP local, puis adaptez `extension_dir` au dossier `ext` de votre installation PHP :

   ```powershell
   Copy-Item .\php.ini.example .\php.ini
   notepad .\php.ini
   ```

2. Initialisez MySQL une seule fois :

   ```powershell
   .\setup_mysql.ps1
   ```

   Le script initialise le schéma CRUD et enregistre les secrets uniquement
   dans des fichiers locaux exclus de Git. MySQL Server 8.4 doit être installé.

3. Pour chaque lancement, démarrez MySQL :

   ```powershell
   .\start_mysql.ps1
   ```

4. Dans une autre console PowerShell, démarrez PHP :

   ```powershell
   php -c .\php.ini -S 127.0.0.1:8000
   ```

Ouvrez <http://127.0.0.1:8000/>. Pour arrêter MySQL, exécutez
`.\stop_mysql.ps1`. Les extensions PHP `pdo_mysql` et `fileinfo` doivent être
activées dans `php.ini`.

La configuration `php.ini` et les mots de passe locaux ne doivent pas être
ajoutés à Git.
