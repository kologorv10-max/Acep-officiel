# -*- coding: utf-8 -*-
"""Source unique des données (EX 4.3.2). Tout ce qui est affiché à plusieurs endroits vient d'ici.
Sources : TDR ACEP, cahier des charges GENYX v1.1, brandbook ACEP, site acep-bf.com.
Les valeurs entre crochets sont à fournir / confirmer par ACEP."""

CONTACT = {
    'tel': '+226 25 41 49 31', 'tel_href': 'tel:+22625414931',
    'mobile': '+226 66 12 79 79', 'wa_href': 'https://wa.me/22666127979',
    'email': 'contact@acepburkina.com', 'email_clients': 'contactclients@acepburkina.com',
    'horaires': 'Lundi – vendredi, 7h30 – 16h00', 'horaires_court': 'Lun – ven · 7h30 – 16h00',
    'siege': 'En face du Commissariat central de police, Ouagadougou (agence de Koulouba)',
    'facebook': 'https://web.facebook.com/ACEPBurkina', 'linkedin': '#', 'app': '#',
}

CHIFFRES = [  # CDC §1.1 / TDR §I
    ('2012', 'début des activités au Burkina Faso (octobre)'),
    ('+100 Mds', 'de FCFA décaissés depuis la création'),
    ('+20 000', 'entreprises financées'),
    ('11', 'agences dans 5 villes'),
    ('+25 ans', "d'expérience de la marque ACEP en Afrique"),
    ('4 pays', 'Groupe ACEP : Burkina Faso, Cameroun, Madagascar, Niger'),
]

MISSION = ("ACEP soutient l'économie en fournissant des services financiers simples d'utilisation à de petits et moyens "
           "entrepreneurs. ACEP donne aux entrepreneurs et à leurs familles les moyens de développer leur activité : elle "
           "construit avec chacun une solution adaptée, pour assurer sa réussite, à travers l'écoute et la compréhension de sa "
           "situation. ACEP valorise l'effort et estime chacun de ses clients et la diversité de leurs parcours.")
VISION = ("Être entrepreneur, c'est d'abord un état d'esprit. Les entrepreneurs qui réussissent sont ceux qui osent, qui "
          "travaillent, qui y croient et qui sont bien accompagnés pour développer leur activité. Il n'y a pas d'effort en vain.")
PROMESSE = ("Des histoires d'entrepreneurs qui réussissent car ils sont bien accompagnés par un partenaire ancré localement, "
            "intègre, responsable, efficace et proche.")

VALEURS = [
    ('Intègre', 'Humilité, fiabilité, droiture et honnêteté, dans le respect de la morale et de l’éthique professionnelle.'),
    ('Responsable', 'Écoute, compréhension et respect : nous protégeons les intérêts de nos clients autant que ceux de l’entreprise.'),
    ('Efficace', 'Disponibles pour accompagner nos clients, avec une approche simple et un vrai sens de l’accueil.'),
    ('Proche', 'À l’écoute de nos clients comme de nos collègues : la proximité renforce la relation de partenariat.'),
    ('Esprit d’équipe', 'Nous mettons nos énergies en commun pour servir au mieux les clients, dans le respect de nos diversités.'),
]

HISTOIRE = [
    ('Octobre 2012', 'Lancement des activités au Burkina Faso.'),
    ('Octobre 2019', 'ACEP Burkina rejoint le Groupe ACEP et adopte une nouvelle identité visuelle : la main tendue.'),
    ('Novembre 2021', 'Lancement officiel des nouvelles couleurs devant les partenaires et associés.'),
    ('Août 2022', 'Remboursement des échéances et épargne via Mobile Money (Moov Money).'),
    ('2022', '10 ans d’ACEP Burkina : dîner de gala, reboisement dans 5 villes, don de sang, salubrité au marché 10 Yaar.'),
    ('[Année]', '[Étape à compléter par ACEP : ouverture de nouvelles agences, nouveaux produits…]'),
]

DIRIGEANTS = [
    ('Ousseni Kirakoya', 'Directeur général', 'dg-ousseni-kirakoya-portrait.webp'),
    ('[Nom]', '[Directeur(trice) des opérations]', None),
    ('[Nom]', '[Directeur(trice) financier(e)]', None),
    ('[Nom]', '[Directeur(trice) commercial(e)]', None),
]

AGENCES = [  # Liste officielle acep-bf.com. Positions GPS indicatives, à remplacer par les coordonnées fournies par ACEP.
    {'id': 'koulouba', 'nom': 'Koulouba', 'ville': 'Ouagadougou', 'siege': True, 'adresse': 'En face du Commissariat central de police', 'lat': 12.3725, 'lng': -1.5222},
    {'id': 'pissy', 'nom': 'Pissy', 'ville': 'Ouagadougou', 'adresse': '[Adresse à fournir]', 'lat': 12.3440, 'lng': -1.5760},
    {'id': 'dagnoen', 'nom': 'Dagnoën', 'ville': 'Ouagadougou', 'adresse': '[Adresse à fournir]', 'lat': 12.3790, 'lng': -1.4930},
    {'id': 'bendogo', 'nom': 'Bendogo', 'ville': 'Ouagadougou', 'adresse': '[Adresse à fournir]', 'lat': 12.3830, 'lng': -1.4610},
    {'id': 'zaca', 'nom': 'Zaca', 'ville': 'Ouagadougou', 'adresse': '[Adresse à fournir]', 'lat': 12.3655, 'lng': -1.5195},
    {'id': 'tampouy', 'nom': 'Tampouy', 'ville': 'Ouagadougou', 'adresse': '[Adresse à fournir]', 'lat': 12.4090, 'lng': -1.5620},
    {'id': 'bobo-gm', 'nom': 'Bobo Grand Marché', 'ville': 'Bobo-Dioulasso', 'adresse': '[Adresse à fournir]', 'lat': 11.1771, 'lng': -4.2979},
    {'id': 'bobo-ind', 'nom': 'Bobo Indépendance', 'ville': 'Bobo-Dioulasso', 'adresse': '[Adresse à fournir]', 'lat': 11.1640, 'lng': -4.3080},
    {'id': 'koudougou', 'nom': 'Koudougou', 'ville': 'Koudougou', 'adresse': '[Adresse à fournir]', 'lat': 12.2526, 'lng': -2.3627},
    {'id': 'kaya', 'nom': 'Kaya', 'ville': 'Kaya', 'adresse': '[Adresse à fournir]', 'lat': 13.0917, 'lng': -1.0844},
    {'id': 'ouahigouya', 'nom': 'Ouahigouya', 'ville': 'Ouahigouya', 'adresse': '[Adresse à fournir]', 'lat': 13.5828, 'lng': -2.4216},
]
VILLES = ['Ouagadougou', 'Bobo-Dioulasso', 'Koudougou', 'Kaya', 'Ouahigouya']

# Catégories du catalogue (EX 4.4.1)
CATEGORIES = [
    ('credit', 'Crédit', 'Financer votre activité, de 100 000 FCFA à 100 millions FCFA.'),
    ('epargne', 'Épargne', 'Faire fructifier votre argent pour vos projets et votre famille.'),
    ('signature', 'Engagements par signature', 'Cautions et garanties pour vos marchés publics et privés.'),
    ('digital', 'Solutions digitales', 'Suivre et gérer votre compte sans vous déplacer.'),
    ('nonfi', 'Services non financiers', 'Accompagner les entrepreneurs au-delà du financement.'),
]
PROFILS = [
    ('tpe', 'TPE', 'Commerçants, artisans, prestataires : vous démarrez ou développez une petite activité.'),
    ('pme', 'PME', 'Votre entreprise grandit : investissements, marchés publics, trésorerie.'),
    ('partenaires', 'Partenaires', 'Institutions, bailleurs, fournisseurs : travaillons ensemble.'),
]

PRODUITS = [
    # slug, cat, nom, accroche, chiffre clé, profils, image, détail
    {'slug': 'credit-tpe', 'cat': 'credit', 'nom': 'Crédit TPE', 'accroche': 'Stock, équipement, fonds de roulement pour les très petites entreprises.',
     'cle': 'Dès 100 000 FCFA', 'profils': ['tpe'], 'img': 'images-9.webp', 'page': 'produit-credit.html'},
    {'slug': 'credit-tpe-plus', 'cat': 'credit', 'nom': 'Crédit TPE Plus', 'accroche': 'Pour les TPE en croissance qui ont besoin d’un financement plus important.',
     'cle': 'Dès 15 000 000 FCFA', 'profils': ['tpe', 'pme'], 'img': 'images.webp', 'page': 'produit-credit.html'},
    {'slug': 'credit-pme', 'cat': 'credit', 'nom': 'Crédit PME', 'accroche': 'Investissements, développement et trésorerie des PME.',
     'cle': "Jusqu'à 100 M FCFA", 'profils': ['pme'], 'img': 'slide2.2-1550x700-800.webp', 'page': 'produit-credit.html'},
    {'slug': 'epargne-libre', 'cat': 'epargne', 'nom': 'Épargne libre', 'accroche': 'Une épargne sécurisée, disponible pour vos besoins courants.',
     'cle': '[Taux à confirmer]', 'profils': ['tpe', 'pme'], 'img': '2020170433_argent.webp', 'page': 'produit-epargne.html'},
    {'slug': 'dat', 'cat': 'epargne', 'nom': 'Dépôt à terme (DAT)', 'accroche': 'Placez une somme sur une durée choisie et faites-la fructifier.',
     'cle': "Jusqu'à 8 % l'an", 'profils': ['tpe', 'pme', 'partenaires'], 'img': 'epargne-800.webp', 'page': 'produit-epargne.html'},
    {'slug': 'mbeog-neere', 'cat': 'epargne', 'nom': "Épargne Éducation « M'Beog Neere »", 'accroche': 'Garantir une éducation sans stress à vos enfants.',
     'cle': "4 % · dès 5 000 F", 'profils': ['tpe'], 'img': 'beogo.webp', 'page': 'produit-epargne.html'},
    {'slug': 'mroogo', 'cat': 'epargne', 'nom': "Épargne Logement « M'Roogo »", 'accroche': 'Devenir propriétaire de votre maison plus rapidement.',
     'cle': "4 % · dès 10 000 F", 'profils': ['tpe'], 'img': 'roogo-800.webp', 'page': 'produit-epargne.html'},
    {'slug': 'djigui', 'cat': 'epargne', 'nom': "Épargne Projet « Djigui »", 'accroche': 'Concrétiser votre projet en seulement 6 mois, à votre rythme.',
     'cle': '3,5 % · 6 mois', 'profils': ['tpe'], 'img': 'images-3.webp', 'page': 'produit-epargne.html'},
    {'slug': 'caution-soumission', 'cat': 'signature', 'nom': 'Caution de soumission', 'accroche': 'Répondre aux appels d’offres de marchés publics ou privés.',
     'cle': 'Marchés publics & privés', 'profils': ['pme'], 'img': 'signature.webp', 'page': 'produit-credit.html'},
    {'slug': 'caution-avance', 'cat': 'signature', 'nom': "Caution d'avance de démarrage", 'accroche': 'Obtenir l’avance de démarrage prévue au marché.',
     'cle': 'Démarrage du marché', 'profils': ['pme'], 'img': 'signature.webp', 'page': 'produit-credit.html'},
    {'slug': 'caution-bonne-fin', 'cat': 'signature', 'nom': 'Caution de bonne fin d’exécution', 'accroche': 'Garantir la bonne réalisation des travaux.',
     'cle': '≈ 5 % du marché', 'profils': ['pme'], 'img': 'signature.webp', 'page': 'produit-credit.html'},
    {'slug': 'caution-retenue', 'cat': 'signature', 'nom': 'Caution de retenue de garantie', 'accroche': 'Libérer les sommes retenues jusqu’à la fin de la période de garantie.',
     'cle': 'Fin de garantie', 'profils': ['pme'], 'img': 'signature.webp', 'page': 'produit-credit.html'},
    {'slug': 'sms-banking', 'cat': 'digital', 'nom': 'SMS Banking', 'accroche': 'Une alerte SMS à chaque opération au guichet et la consultation de votre solde.',
     'cle': 'Même sans internet', 'profils': ['tpe', 'pme'], 'img': 'images-7.webp', 'page': 'produits.html#digital'},
    {'slug': 'mobile-money', 'cat': 'digital', 'nom': 'Paiement Mobile Money', 'accroche': 'Rembourser vos échéances et épargner via Moov Money, sans vous déplacer.',
     'cle': 'Moov Money', 'profils': ['tpe', 'pme'], 'img': 'images-7.webp', 'page': 'produits.html#digital'},
    {'slug': 'acepbf-mobile', 'cat': 'digital', 'nom': 'ACEPBF Mobile', 'accroche': 'L’application pour suivre vos demandes et votre compte.',
     'cle': 'Android & iOS', 'profils': ['tpe', 'pme'], 'img': 'images-7.webp', 'page': 'produits.html#digital'},
    {'slug': 'accompagnement', 'cat': 'nonfi', 'nom': 'Accompagnement des entrepreneurs', 'accroche': 'Formations et conseils pour développer votre activité. [Programme à préciser par ACEP]',
     'cle': 'Formations & conseils', 'profils': ['tpe', 'pme', 'partenaires'], 'img': 'non-financier-800.webp', 'page': 'produits.html#nonfi'},
    {'slug': 'attestations', 'cat': 'nonfi', 'nom': 'Attestations & services au guichet', 'accroche': 'Attestations, relevés, RIB, ordres de paiement, carnets, dépôt de chèques.',
     'cle': 'En agence', 'profils': ['tpe', 'pme', 'partenaires'], 'img': 'dedans_acep-1550x700.webp', 'page': 'produits.html#nonfi'},
]

ELIGIBILITE_CREDIT = ['Être de nationalité burkinabè', 'Résider au Burkina Faso',
                      'Exercer une activité rentable depuis au moins un an, dans un local']
PIECES_PHYSIQUE = ['Photocopie simple de la CNIB ou du passeport', '3 photos d’identité',
                   'Photocopie du registre de commerce et du numéro IFU',
                   'Justificatif de domicile (facture d’eau, d’électricité ou contrat de bail)',
                   'Copie de l’extrait d’acte de naissance ou du jugement supplétif']
PIECES_MORALE = ['Photocopie de la CNIB ou du passeport du ou des représentants légaux', '3 photos d’identité du représentant légal',
                 'Photocopies du RCCM et de l’IFU', 'Photocopie des statuts', 'Procès-verbal de l’assemblée générale constitutive',
                 'Justificatif d’adresse (facture d’eau, d’électricité ou contrat de bail)',
                 'Copie de l’extrait d’acte de naissance ou du jugement supplétif du dirigeant']
ATTESTATIONS = ['Attestation de capacité financière', 'Attestation de garantie financière', 'Attestation de dépôt de capital',
                'Attestation de compte', 'Attestation de solde', 'Attestation de non-engagement']

EPARGNE_SIM = [  # Taux affichés sur acep-bf.com, à confirmer par la grille épargne ACEP
    {'id': 'dat', 'nom': 'Dépôt à terme (DAT)', 'taux': 8.0, 'mode': 'unique', 'note': "jusqu'à 8 % l'an"},
    {'id': 'mbeog', 'nom': "Épargne Éducation « M'Beog Neere »", 'taux': 4.0, 'mode': 'periodique', 'min': 5000},
    {'id': 'mroogo', 'nom': "Épargne Logement « M'Roogo »", 'taux': 4.0, 'mode': 'periodique', 'min': 10000},
    {'id': 'djigui', 'nom': "Épargne Projet « Djigui »", 'taux': 3.5, 'mode': 'periodique', 'duree': 6},
]
CREDIT_TAUX_MENSUEL = 2.0  # taux indicatif repris de la page d'accueil validée, à remplacer par la grille crédit ACEP

ACTUALITES = [
    {'slug': 'diner-gala-10-ans', 'titre': 'Dîner gala des 10 ans', 'date': '21 février 2023', 'cat': 'Vie de l’institution',
     'resume': 'Soirée de gala à Ouagadougou pour célébrer les dix ans d’ACEP Burkina avec ses clients et partenaires.', 'img': 'photos-341-scaled-800.webp'},
    {'slug': 'don-de-sang', 'titre': 'Don de sang en aide aux couches vulnérables', 'date': '21 février 2023', 'cat': 'Engagement',
     'resume': 'Collecte de sang organisée à Ouagadougou et Bobo-Dioulasso au profit des populations vulnérables.', 'img': 'photo1.webp'},
    {'slug': 'reboisement', 'titre': 'ACEP s’investit pour la sauvegarde du patrimoine écologique', 'date': '21 février 2023', 'cat': 'Engagement',
     'resume': 'Journée de reboisement dans les cinq villes d’intervention, dans le cadre du dixième anniversaire.', 'img': 'reboisement-800.webp'},
    {'slug': 'salubrite-10-yaar', 'titre': 'Journée de salubrité et don de matériel au marché de 10 Yaar', 'date': '21 février 2023', 'cat': 'Engagement',
     'resume': 'Nettoyage du marché 10 Yaar de Ouagadougou avec les commerçants, accompagné d’un don de matériel.', 'img': 'img_7062_filtered-700x450.webp'},
    {'slug': 'mobile-money', 'titre': 'Paiement via Mobile Money', 'date': '31 août 2022', 'cat': 'Produits & services',
     'resume': 'Remboursez vos échéances et épargnez via Moov Money, sans vous déplacer en agence.', 'img': 'images-7.webp'},
    {'slug': 'nouvelles-couleurs', 'titre': 'Lancement des nouvelles couleurs', 'date': '25 novembre 2021', 'cat': 'Vie de l’institution',
     'resume': 'Présentation de la nouvelle identité visuelle d’ACEP Burkina à ses partenaires et associés.', 'img': 'dedans_acep-1550x700.webp'},
]

OFFRES_EMPLOI = [
    {'titre': 'Gestionnaire de portefeuille', 'postes': '5 postes', 'lieu': '[Ville(s) à préciser]', 'contrat': '[Type de contrat]', 'limite': '[Date limite]'},
]

FAQ = [
    ('credit', 'Qui peut obtenir un crédit ACEP ?', "Il faut être de nationalité burkinabè, résider au Burkina Faso et exercer une activité rentable depuis au moins un an, dans un local. Le crédit est direct, sans épargne préalable."),
    ('credit', 'Quels montants puis-je emprunter ?', "Le Crédit TPE démarre à 100 000 FCFA, le Crédit TPE Plus à 15 000 000 FCFA et le Crédit PME va jusqu'à 100 millions FCFA."),
    ('credit', 'Puis-je rembourser mes échéances par Mobile Money ?', "Oui. Depuis août 2022, vous pouvez rembourser vos échéances et épargner via Moov Money, sans vous déplacer en agence."),
    ('compte', 'Quelles pièces faut-il pour ouvrir un compte ?', "Pour une personne physique : CNIB ou passeport, 3 photos d'identité, registre de commerce et IFU, justificatif de domicile et extrait d'acte de naissance. Les personnes morales fournissent aussi les statuts, le RCCM et le PV de l'assemblée constitutive."),
    ('epargne', 'Quels sont les taux de vos produits d’épargne ?', "Dépôt à terme : jusqu'à 8 % l'an. Épargne Éducation M'Beog Neere et Épargne Logement M'Roogo : 4 %. Épargne Projet Djigui : 3,5 % sur 6 mois. [Taux à confirmer par ACEP]"),
    ('epargne', 'À partir de combien puis-je épargner ?', "L'Épargne Éducation M'Beog Neere démarre à 5 000 F et l'Épargne Logement M'Roogo à 10 000 F."),
    ('services', 'Qu’est-ce que le SMS Banking ?', "Un service d'alerte : vous recevez un SMS à chaque opération au guichet et vous pouvez consulter votre solde, même sans internet."),
    ('services', 'Comment suivre ma demande ?', "Téléchargez l'application ACEPBF Mobile pour suivre l'état de votre demande, ou contactez votre agence."),
    ('pratique', 'Quels sont vos horaires ?', "Nos agences vous accueillent du lundi au vendredi, de 7h30 à 16h00."),
    ('pratique', 'Comment déposer une réclamation ?', "Remplissez le formulaire de réclamation en ligne : vous recevez immédiatement un numéro de suivi et un accusé de réception. Vous pouvez aussi appeler le +226 25 41 49 31."),
]
FAQ_THEMES = [('credit', 'Crédit'), ('compte', 'Ouverture de compte'), ('epargne', 'Épargne'), ('services', 'Services'), ('pratique', 'Pratique')]

DOCUMENTS = [
    ('Produits', 'Dépliant « Nos offres »', 'PDF', '[à fournir]'),
    ('Produits', 'Fiche produit — Crédit TPE / TPE Plus / PME', 'PDF', '[à fournir]'),
    ('Produits', 'Fiches produits — Épargne (DAT, M’Beog Neere, M’Roogo, Djigui)', 'PDF', '[à fournir]'),
    ('Formulaires', 'Formulaire d’ouverture de compte — personne physique', 'PDF', '[à fournir]'),
    ('Formulaires', 'Formulaire d’ouverture de compte — personne morale', 'PDF', '[à fournir]'),
    ('Formulaires', 'Formulaire de demande de crédit', 'PDF', '[à fournir]'),
    ('Institutionnel', 'Rapport annuel', 'PDF', '[à fournir]'),
    ('Institutionnel', 'Conditions générales de banque / tarification', 'PDF', '[à fournir]'),
    ('Réglementaire', 'Procédure de traitement des réclamations', 'PDF', '[à fournir]'),
]

PARTENAIRES = [('ifc', 'IFC'), ('proparco', 'Proparco'), ('fmo', 'FMO'), ('bei', 'BEI'), ('triple-jump', 'Triple Jump'),
               ('grameen-credit-agricole', 'Grameen Crédit Agricole'), ('incofin', 'Incofin'), ('symbiotics', 'Symbiotics'), ('sgbf', 'SGBF')]
