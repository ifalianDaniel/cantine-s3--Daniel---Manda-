<<<<<<< HEAD
# Journal de travail : ETU<numéro>

> Copiez ce fichier dans `journal/` sous le nom `journal-ETU<numéro>.md` (avec votre numéro d'étudiant), puis remplissez-le au fil du travail.

- **Nom et prénom** : 
- **Numéro d'étudiant** : ETU
- **Rôle dans le binôme** : A ou B
- **Dépôt** : 
- **Binôme** : 

## Journal des tâches

Une ligne par tâche (ou par correction importante).

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
| | | | | |
| | | | | |
| | | | | |

## Difficultés rencontrées

(Un problème, la cause trouvée, la solution.)

## Apprentissages

(Deux ou trois phrases : une notion maintenant comprise, une erreur à ne plus faire.)
=======
# Journal de travail : ETU004709

- **Nom et prénom** : Andriamanampisoa Ifaliana Daniel
- **Numéro d'étudiant** : ETU004709
- **Rôle dans le binôme** : A
- **Dépôt** : https://github.com/ifalianDaniel/cantine-s3--Daniel---Manda-.git
- **Binôme** : Manda (ETU005065)

## Journal des tâches

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
| 2026-12-18 | Routes, R1–R4 et tag `niveau-1` | `11fb7c3` | N1-01 à N1-24 | Manda — OK sur les refus R1–R4 |
| 2026-12-18 | Calcul R5–R7, annulation R8 et tag `niveau-2` | `05f176c` | N2-01 à N2-19 | Manda — arrondis et remboursements OK |
| 2026-12-18 | Fix erreur 500 (`prix`), nettoyage et conservation formulaire | à committer | T-00 à T-14 | Manda — à valider après push |

## Difficultés rencontrées

Erreur 500 sur `GET /` causée par `Database::connexion()` et la colonne `prix` (au lieu de `prix_couvert`) dans `menus`. Corrigé dans `public/index.php` après vérification avec `PRAGMA table_info(menus)` et `php -l`.

## Apprentissages

J'ai mieux compris l'intérêt de vérifier le schéma SQLite et les erreurs en CLI plutôt que de deviner. À ne plus faire : lancer une remise sans rejouer un test `POST /reserver` en erreur pour vérifier que les champs restent remplis.
>>>>>>> 141bc21 (Final)
