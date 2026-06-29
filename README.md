# Module Pointage RH - Dolibarr

Ce module permet à l'équipe RH d'importer directement des fichiers de badgeuse au format Excel (.xlsx), de corriger les anomalies à la volée sur une grille éditable, et de stocker les données de manière relationnelle.

 Initialiser la Table de Base de Données
Exécutez la requête SQL suivante dans votre gestionnaire de base de données (phpMyAdmin / MySQL) pour créer la table de stockage InnoDB :

```sql
CREATE TABLE llx_pointage (
    rowid INT AUTO_INCREMENT PRIMARY KEY,
    fk_user INT NOT NULL,
    date_pointage DATE NOT NULL,
    time_arrivee VARCHAR(5) NULL,
    time_depart VARCHAR(5) NULL,
    statut VARCHAR(1) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
