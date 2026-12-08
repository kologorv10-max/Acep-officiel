/*
 * Données des scripts du site (coordonnées, agences, villes, questions de l'assistant, taux d'exemple du simulateur) :
 * fournies par le serveur depuis la base et les Réglages (App\Support\DonneesSite::pourScript), dans le bloc
 * <script type="application/json" id="acep-donnees"> du gabarit. Plus de données écrites en dur dans ce fichier.
 */
const bloc = document.getElementById('acep-donnees');
window.ACEP_DATA = bloc ? JSON.parse(bloc.textContent) : {};
