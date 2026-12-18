# Notes — Cantine Tsara Sakafo

- Binôme : Daniel (`ETU004709`, section B) & Manda
- Dépôt : https://github.com/ifalianDaniel/cantine-s3--Daniel---Manda-

## Réponses — Niveau 1

1. Les contrôles HTML côté navigateur peuvent être contournés (requêtes directes, saisie libre, paramètres modifiés). La validation côté serveur reste indispensable.
2. Dans `couvertsDejaReservesJour()`, le filtre `WHERE statut = 'confirmee'` exclut les réservations annulées. Sans ce filtre, Mme Hanta verrait des places bloquées à tort et des refus R4 abusifs.
3. Un ordre fixe garantit un comportement prévisible et évite les erreurs de type ou de format plus loin. Exemple : un nom vide et une date `2026-02-30` affichent R1 en premier.

## Réponses — Niveau 2

1. En virgule flottante binaire (IEEE 754), `0.1 + 0.2 == 0.3` est faux en PHP (`0.30000000000000004`). Utiliser des entiers (Ariary) et `intdiv()` évite les erreurs d'arrondi.
2. Garder `statut = 'annulee'` conserve l'historique comptable (`montant` d'origine, `date_annulation`, `remboursement`) et la traçabilité client.
3. Passer la date du jour en paramètre rend les jeux d'essai reproductibles et permet de tester les écarts (R3, R5, R8) sans modifier l'horloge système.
