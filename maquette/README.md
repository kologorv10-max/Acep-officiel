# ACEP Burkina — site HTML, itération 2 (direction Proposition A)

Ouvrir `index.html`. Les 9 pages partagent un seul en-tête, un seul pied de page, la barre d'actions mobile
et le tiroir « Être rappelé », générés par `build/layout.py` (source unique).

## Pages
| Fichier | Contenu |
|---|---|
| `index.html` | Bandeau → Métiers (+ carte Épargne, « Voir tous les crédits ») → 3 étapes → Simulateur → Institution solide → ACEPBF Mobile → Témoignages → Agences (carte) → FAQ → Appel final → Partenaires |
| `credits.html` | Gamme en cartes (TPE, TPE Plus, PME, Cautions et garanties) → Comment obtenir (étapes, conditions, pièces en pictos) → Simulateur → Être rappelé |
| `credit-tpe.html` | En-tête avec Être rappelé / Appeler / WhatsApp → Pour qui → Montant & durée → Pièces → Simulateur → FAQ → formulaire « Être rappelé » ouvert |
| `epargne.html` | Formules (taux en gros), simulateur d'épargne, ouverture de compte |
| `services.html` | ACEPBF Mobile, SMS Banking, Mobile Money, Accompagnement, Attestations, **Signaler un problème**, Contact |
| `agences.html` | Carte interactive (Leaflet), filtres par ville, agence la plus proche, itinéraire |
| `a-propos.html` | Qui sommes-nous, **Carrières** (`#carrieres`), mentions légales (`#mentions`) |
| `demande.html` | Demande de crédit, ouverture de compte, **Suivre ma demande** (`#suivi`) |
| `actualites.html` | Actualités |

## Tester le parcours « Être rappelé »
- N'importe quel bouton « Être rappelé » (en-tête, barre mobile, cartes, simulateurs) ouvre le tiroir : panneau bas sur mobile, latéral sur ordinateur.
- `credit-tpe.html#etre-rappele` : formulaire affiché dans la page.
- `index.html?demo=formulaire` : tiroir ouvert, activité « Commerce » présélectionnée.
- `index.html?demo=confirmation` : écran de confirmation directement (« Vous allez recevoir un SMS avec votre numéro de suivi », numéro simulé ACEP-AAAA-NNNNNN).
- Pas de captcha visible : un champ piège invisible bloque les robots ; en production, ajouter reCAPTCHA v3 / Turnstile invisible.

## Régénérer
`python3 build/build.py` — données dans `build/data.py`, gabarit dans `build/layout.py`, pages dans `build/pages.py`.
Assets : `assets/site.css`, `assets/site.js`, `assets/tw-config.js`, `assets/data.js` (généré), `img/`.

## À confirmer par ACEP
Plafond du Crédit TPE et durées (affichés « à confirmer »), grille de taux des simulateurs (2 %/mois indicatif),
taux d'épargne libre, adresses et GPS des agences, liens ACEPBF Mobile et LinkedIn, délais de rappel.
