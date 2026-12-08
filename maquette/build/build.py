# -*- coding: utf-8 -*-
"""Génère acep-burkina-site/ (itération 2). Usage : python3 build/build.py"""
import json, pathlib, sys
sys.path.insert(0, str(pathlib.Path(__file__).parent))
from data import CONTACT, AGENCES, VILLES, FAQ, CREDIT_TAUX_MENSUEL
from layout import page
import pages as P

ROOT = pathlib.Path(__file__).resolve().parent.parent
(ROOT / 'assets/data.js').write_text('/* Généré depuis build/data.py — source unique des données (EX 4.3.2). */\nwindow.ACEP_DATA = ' + json.dumps(
    {'contact': CONTACT, 'agences': AGENCES, 'villes': VILLES, 'faq': FAQ, 'creditRate': CREDIT_TAUX_MENSUEL}, ensure_ascii=False, indent=1) + ';\n', encoding='utf8')

PAGES = [
    ('index.html', 'ACEP Burkina — Votre réussite a un visage', 'Crédits de 100 000 à 100 millions FCFA, épargne et cautions. Chez ACEP, on finance des personnes avant de financer des projets.', None, P.home, True, P.HOME_JS),
    ('credits.html', 'Crédit — ACEP Burkina', 'Crédit TPE, TPE Plus, PME, cautions et garanties : de 100 000 F à 100 millions F, sans épargne préalable.', 'credits.html', P.credits, False, ''),
    ('credit-tpe.html', 'Crédit TPE — ACEP Burkina', 'Crédit TPE dès 100 000 F pour le stock, la boutique et le fonds de roulement. Être rappelé, appeler ou écrire sur WhatsApp.', 'credits.html', P.credit_tpe, False, ''),
    ('epargne.html', 'Épargne — ACEP Burkina', 'Dépôt à terme, épargne éducation, logement et projet : jusqu’à 8 % l’an.', 'epargne.html', P.epargne, False, ''),
    ('services.html', 'Services — ACEP Burkina', 'ACEPBF Mobile, SMS Banking, Mobile Money, accompagnement, attestations, signaler un problème.', 'services.html', P.services, False, ''),
    ('agences.html', 'Agences — ACEP Burkina', 'Carte des 11 agences ACEP au Burkina Faso, horaires et itinéraires.', 'agences.html', P.agences, True, ''),
    ('a-propos.html', 'Qui sommes-nous — ACEP Burkina', 'Histoire, mission, valeurs, gouvernance, chiffres clés et carrières chez ACEP Burkina.', 'a-propos.html', P.a_propos, False, ''),
    ('demande.html', 'Demande et suivi — ACEP Burkina', 'Demande de crédit, ouverture de compte et suivi de votre dossier.', None, P.demande, False, ''),
    ('actualites.html', 'Actualités — ACEP Burkina', 'Actualités, communiqués et engagements d’ACEP Burkina.', 'actualites.html', P.actualites, False, ''),
]
for fname, title, desc, active, fn, leaflet, js in PAGES:
    html = page(fname, title, desc, active, fn(), leaflet=leaflet, extra_js=js)
    (ROOT / fname).write_text(html, encoding='utf8')
print(len(PAGES), 'pages générées')
