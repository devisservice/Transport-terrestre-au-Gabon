# Maquette : solution de gestion et de réservation pour le transport terrestre (Gabon)

Maquette cliquable du projet décrit dans la *fiche de démarrage du projet*. Elle sert de **référence visuelle et fonctionnelle** : chacun l'utilise pour réaliser sa partie. Toutes les données sont **fictives** et le nom « TransGabon » est **provisoire**.

## Voir la maquette

Ouvrir `index.html` dans un navigateur (double-clic). Aucun serveur ni installation n'est nécessaire.

En ligne avec GitHub Pages : dépôt > **Settings** > **Pages** > Source : *Deploy from a branch* > branche `main`, dossier `/ (root)` > Save. Le lien apparaît après une à deux minutes.

## Structure

```
index.html              Plan de la maquette (liste de tous les écrans)
client/                 Espace client
  index.html            Accueil, recherche de trajet
  resultats.html        Liste des départs, horaires, tarifs
  reservation.html      Informations du passager, choix du siège
  paiement.html         Moyens de paiement
  billet.html           Confirmation et billet numérique
admin/                  Espace entreprise / administration
  connexion.html        Connexion (accès séparé par entreprise)
  tableau-de-bord.html  Indicateurs, ventes, alertes, prochains départs
  reservations.html     Réservations et billets
  departs.html          Destinations, horaires, départs
  ventes.html           Ventes et paiements
  vehicules.html        Véhicules
  clients.html          Clients
  agences.html          Multi-agences et rapports
assets/css/style.css    Styles (couleurs modifiables en haut du fichier, variables --primary, --accent…)
assets/js/app.js        Petites interactions (sièges, moyens de paiement, filtre)
```

## Correspondance avec la fiche projet

| Fonction de la fiche | Écran de la maquette |
| --- | --- |
| Consulter destinations, horaires, tarifs | `client/index.html`, `client/resultats.html` |
| Réserver un billet en ligne | `client/reservation.html` |
| Paiement électronique (si intégré et validé) | `client/paiement.html` |
| Confirmation et billet numérique | `client/billet.html` |
| Gérer clients, réservations, billets | `admin/clients.html`, `admin/reservations.html` |
| Gérer destinations, horaires, départs | `admin/departs.html` |
| Suivre ventes et paiements | `admin/ventes.html` |
| Gérer les véhicules | `admin/vehicules.html` |
| Rapports et centralisation des agences | `admin/agences.html`, `admin/tableau-de-bord.html` |
| Accès sécurisés et séparés par entreprise | `admin/connexion.html` |

## Répartition des tâches proposée

À ajuster ensemble selon les profils.

| Rôle (fiche, section 8) | Tâches | Écrans |
| --- | --- | --- |
| Responsable de projet | Valider la maquette, trancher les points à clarifier, planifier | Tous |
| Développeur front-end | Transformer la maquette en vraies pages, formulaires, responsive | `client/*` puis `admin/*` |
| Développeur back-end | Base de données, API, authentification multi-entreprises, règles de réservation | Voir modèle de données ci-dessous |
| Technicien informatique | Hébergement, nom de domaine, sauvegardes, sécurité | Hors écrans |
| Responsable commercial | Tarifs, offres, démarchage de la première entreprise partenaire | `admin/agences.html`, modèle économique |

## Modèle de données de départ (à valider par le développeur back-end)

`entreprise`, `agence`, `utilisateur` (rôle, entreprise), `destination` (ville), `trajet` (départ, arrivée, tarif), `depart` (trajet, date, heure, véhicule, places), `vehicule`, `client`, `reservation` (client, départ, siège, statut), `billet` (code, QR), `paiement` (réservation, mode, montant, statut).
Toute table métier porte l'identifiant de l'entreprise, pour séparer les données de chaque entreprise cliente.

## Points de la fiche à clarifier (repérés dans la maquette)

- Moyens de paiement à intégrer : marqués « à valider » dans `client/paiement.html`.
- Gestion des véhicules : signalée « selon les besoins » dans `admin/vehicules.html`.
- Fonctionnalités prioritaires de la première version, type de transporteur ciblé en premier, règles de sécurité et de protection des données : non tranchés, la maquette montre l'ensemble.

## Travailler avec Git

```bash
git clone <url-du-depot>
git checkout -b ma-fonctionnalite     # une branche par tâche
git add . && git commit -m "Décrire le changement"
git push -u origin ma-fonctionnalite  # puis ouvrir une Pull Request
```
