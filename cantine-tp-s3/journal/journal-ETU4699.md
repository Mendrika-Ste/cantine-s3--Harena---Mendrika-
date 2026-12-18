## Apprentissages

# Journal de travail : ETU4699

- **Nom et prénom** : Randrianiaina Harena Sarobidy
- **Numéro d'étudiant** : ETU4699
- **Rôle dans le binôme** : B
- **Dépôt** : https://github.com/Mendrika-Ste/cantine-s3--Harena---Mendrika-
- **Binôme** : ANDRIALALAINA Mendrika Stephanie (ETU004731)

## Journal des tâches

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
|2026-12-18 14:36| T3 : création de `ReglesReservation.php` pour implémenter R3 et R4. | ac9a9b0 | Tests manuels de R3 et R4 dans le terminal. |Mendrika a resu et on a relu ensemble|
|2026-12-18 16:40| T5 : création de `CalculMontant.php` pour implémenter R5, R6 et R7. | En attente | Réservations n° 11, 12 et 13. |Mendrika a resu et on a relu ensemble|

## Difficultés rencontrées

Lors de l'intégration, les noms des classes utilisées dans le fichier `index.php` ne correspondaient pas aux noms des classes présentes dans mon projet. J'ai adapté les appels pour utiliser `ReglesReservation.php` et `CalculMontant.php`.

J'ai également rencontré des avertissements PHP concernant des instructions `use` inutiles. Je les ai supprimées.

## Apprentissages

J'ai appris à vérifier la disponibilité des réservations avec PDO et des requêtes préparées. J'ai également appris à calculer un montant en nombres entiers en appliquant une majoration et une réduction.

J'ai compris l'importance de coordonner les modifications d'un fichier partagé comme `public/index.php` avec mon binôme.