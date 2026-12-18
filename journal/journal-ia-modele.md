<<<<<<< HEAD
# Journal IA : ETU<numéro>

> Copiez ce fichier dans `journal/` sous le nom `journal-ia-ETU<numéro>.md`.
> L'IA est autorisée **à condition d'être déclarée ici**. Un usage non déclaré est sanctionné par une note négative.
> Aucun usage d'IA ? Écrivez « Aucun usage d'IA » dans la section ci-dessous et gardez le fichier.

- **Nom et prénom** : 
- **Numéro d'étudiant** : ETU

## Usages de l'IA

Une ligne par demande.

| N° | Date | Outil | Demande (résumé) | Réponse : gardée, modifiée ou rejetée (pourquoi) | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|
| 1 | | | | | | |
| 2 | | | | | | |

## Bilan personnel

- Une réponse de l'IA que j'ai trouvée fausse ou incomplète, et comment je l'ai vu :
- Une partie de mon code que je sais expliquer sans l'aide de l'IA :
=======
# Journal IA : ETU004709

- **Nom et prénom** : Andriamanampisoa Ifaliana Daniel
- **Numéro d'étudiant** : ETU004709

## Usages de l'IA

| N° | Date | Outil | Demande (résumé) | Réponse : gardée, modifiée ou rejetée (pourquoi) | Vérification faite | Hash du commit |
|---|---|---|---|---|---|---|
| 1 | 2026-12-18 | Gemini | Routes et règles R1–R4 (`niveau-1`) | Gardée | Tests manuels N1-01 à N1-24 | `11fb7c3` |
| 2 | 2026-12-18 | Gemini | Calcul R5–R7 et annulation R8 (`niveau-2`) | Gardée | Tests manuels N2-01 à N2-19 | `05f176c` |
| 3 | 2026-12-18 | Gemini | Fix erreur 500 (`prix` dans `menus`) et conservation du formulaire | Gardée | `php -l`, test SQLite et navigateur | à committer |

## Bilan personnel

- **Réponse fausse ou incomplète** : Pour l'erreur 500 sur `GET /`, la première piste n'a pas suffi ; le test SQLite en CLI a montré `no such column: prix_couvert` au lieu de `prix`.
- **Partie maîtrisée sans IA** : La validation serveur dans `POST /reserver` (R1–R4) et la logique d'annulation / remboursement dans `POST /annuler/@id` (R8).
>>>>>>> 141bc21 (Final)
