<?php

namespace App\Support;

/**
 * Fiches produits du site public (modèle commun resources/views/produits/fiche.blade.php, d'après la fiche Crédit TPE
 * de la maquette officielle v2). PROVISOIRE : ces données passeront dans la base et le back office à l'étape 3.
 *
 * Contenus : uniquement des informations publiées sur acep-bf.com (montants, taux d'épargne, conditions, cautions,
 * SMS Banking, Moov Money, attestations). Aucun taux de crédit, aucune durée ni plafond inventés. La fiche Crédit TPE
 * a d'abord repris la maquette telle quelle, pour valider le modèle au
 * pixel près, puis corrigée le 08/12/2026 (plafond et durées non publiés retirés).
 *
 * Champs d'une fiche : rubrique (credit, epargne, services), icone (Lucide), nom, sous_titre, montant [prefixe, valeur],
 * activite (présélection d'« Être rappelé »), image, image_alt, badge, pour_qui / pour_quoi [titre, icone, elements],
 * chiffres (cartes [etiquette, icone, valeur, unite, note, style : clair|mint, texte : bool]), conditions [icone, libelle],
 * pieces (bool), simulateur (credit | epargne | null), montant_simulation (départ du simulateur de crédit), produit_epargne,
 * faq [icone, question, reponse].
 */
class CatalogueProduits
{
    public const RUBRIQUES = [
        'credit' => ['Crédit', '/credit'],
        'epargne' => ['Épargne', '/epargne'],
        'services' => ['Services', '/services'],
    ];

    /** Conditions d'éligibilité du crédit (acep-bf.com). */
    private const CONDITIONS_CREDIT = [
        ['id-card', 'Nationalité burkinabè'],
        ['map-pin', 'Résider au Burkina Faso'],
        ['calendar', 'Activité depuis 1 an'],
    ];

    private const METIERS = [
        ['store', 'Commerçants'], ['scissors', 'Couture & artisanat'], ['utensils', 'Restauration'],
        ['truck', 'Transport'], ['shopping-bag', 'Vente au marché'], ['wrench', 'Réparation & services'],
    ];

    private const FAQ_MOBILE_MONEY = ['smartphone', 'Puis-je rembourser par Mobile Money ?', 'Oui, vous pouvez rembourser vos échéances via Moov Money, sans vous déplacer.'];

    private const FAQ_EPARGNE_OUVERTURE = ['id-card', 'Comment ouvrir ce compte ?', 'Rendez-vous dans l\'une de nos 11 agences avec vos pièces (CNIB ou passeport, 3 photos, justificatif de domicile, acte de naissance), ou demandez à être rappelé : un conseiller vous guide.'];

    private const FAQ_EPARGNE_MOBILE = ['smartphone', 'Puis-je épargner sans me déplacer ?', 'Oui, vous pouvez faire vos versements via Moov Money.'];

    public static function toutes(): array
    {
        return [
            'credit-tpe' => [
                'rubrique' => 'credit', 'icone' => 'store', 'nom' => 'Crédit TPE',
                'titre' => 'Crédit TPE — ACEP Burkina',
                'description' => 'Crédit TPE dès 100 000 F pour le stock, la boutique et le fonds de roulement. Être rappelé, appeler ou écrire sur WhatsApp.',
                'sous_titre' => 'Stock · Boutique · Fonds de roulement', 'montant' => ['Dès', '100 000 F'], 'activite' => 'commerce',
                'image' => 'slide2.2-1550x700-800.webp', 'image_alt' => 'Une commerçante dans sa boutique', 'badge' => 'Sans épargne préalable',
                'pour_qui' => ['Pour qui ?', 'users', self::METIERS],
                'pour_quoi' => ['Pour quoi ?', 'target', [['shopping-bag', 'Stock'], ['store', 'Boutique'], ['coins', 'Fonds de roulement']]],
                'chiffres' => [
                    ['Minimum', 'arrow-right|rotate-90', '100 000 F'],
                    ['Épargne préalable', 'wallet', 'Aucune', null, 'Crédit direct'],
                    ['Au-delà de 15 M F', 'trending-up', 'TPE Plus', null, '<a href="'.url('/produits/credit-tpe-plus').'" class="font-semibold underline">Voir le Crédit TPE Plus</a>', 'mint', true],
                ],
                'conditions' => self::CONDITIONS_CREDIT, 'pieces' => true, 'simulateur' => 'credit', 'uid' => 'tpe',
                'faq_id' => 'faq-tpe',
                'faq' => [
                    ['id-card', 'Qui peut obtenir un Crédit TPE ?', 'Toute personne de nationalité burkinabè, résidant au Burkina Faso, qui exerce une activité rentable depuis au moins un an dans un local.'],
                    ['coins', 'Quel montant puis-je emprunter ?', 'À partir de 100 000 FCFA. Au-delà de 15 000 000 FCFA, c’est le Crédit TPE Plus. Le montant final dépend de l’étude de votre activité.'],
                    ['wallet', 'Faut-il épargner avant ?', 'Non. Le crédit ACEP est direct, sans épargne préalable.'],
                    self::FAQ_MOBILE_MONEY,
                    ['hourglass', 'En combien de temps ai-je une réponse ?', 'Le délai dépend du produit et des pièces fournies. Après votre demande, un conseiller vous rappelle pour étudier votre projet.'],
                ],
            ],

            'credit-tpe-plus' => [
                'rubrique' => 'credit', 'icone' => 'trending-up', 'nom' => 'Crédit TPE Plus',
                'description' => 'Crédit TPE Plus dès 15 000 000 F pour les très petites entreprises en croissance, sans épargne préalable.',
                'sous_titre' => 'Croissance · Équipement · Stock', 'montant' => ['Dès', '15 000 000 F'], 'activite' => 'commerce',
                'image' => 'images.webp', 'image_alt' => 'Un artisan dans son atelier', 'badge' => 'Sans épargne préalable',
                'pour_qui' => ['Pour qui ?', 'users', self::METIERS],
                'pour_quoi' => ['Pour quoi ?', 'target', [['wrench', 'Équipement'], ['shopping-bag', 'Stock'], ['store', 'Agrandissement']]],
                'chiffres' => [
                    ['Minimum', 'arrow-right|rotate-90', '15 M F', null, 'En dessous : <a href="'.url('/produits/credit-tpe').'" class="font-semibold text-mint underline">Crédit TPE</a>, dès 100 000 F'],
                    ['Épargne préalable', 'wallet', 'Aucune', null, 'Crédit direct'],
                    ['Montant final', 'search', 'Sur étude', null, 'Selon votre activité', 'mint', true],
                ],
                'conditions' => self::CONDITIONS_CREDIT, 'pieces' => true, 'simulateur' => 'credit', 'montant_simulation' => 15000000,
                'faq' => [
                    ['id-card', 'Qui peut obtenir un Crédit TPE Plus ?', 'Toute personne de nationalité burkinabè, résidant au Burkina Faso, qui exerce une activité rentable depuis au moins un an dans un local.'],
                    ['coins', 'Quel montant puis-je emprunter ?', 'À partir de 15 000 000 FCFA. En dessous, c’est le Crédit TPE, dès 100 000 FCFA. Le montant final dépend de l’étude de votre activité.'],
                    ['wallet', 'Faut-il épargner avant ?', 'Non. Le crédit ACEP est direct, sans épargne préalable.'],
                    self::FAQ_MOBILE_MONEY,
                ],
            ],

            'credit-pme' => [
                'rubrique' => 'credit', 'icone' => 'building', 'nom' => 'Crédit PME',
                'description' => 'Crédit PME jusqu’à 100 millions F pour l’équipement, la trésorerie et l’exécution de marchés, sans épargne préalable.',
                'sous_titre' => 'Équipement · Trésorerie · Marchés', 'montant' => ['Jusqu’à', '100 000 000 F'], 'activite' => 'entreprise',
                'image' => 'studio-800.webp', 'image_alt' => 'Un chef d’entreprise', 'badge' => 'Sans épargne préalable',
                'pour_qui' => ['Pour qui ?', 'users', [['building', 'PME'], ['landmark', 'Marchés publics'], ['truck', 'Transport & logistique'], ['wrench', 'BTP & ateliers'], ['store', 'Commerce de gros'], ['briefcase', 'Services aux entreprises']]],
                'pour_quoi' => ['Pour quoi ?', 'target', [['wrench', 'Équipement'], ['coins', 'Fonds de roulement'], ['file-text', 'Exécution de marchés']]],
                'chiffres' => [
                    ['Maximum', 'arrow-right|-rotate-90', '100 M F'],
                    ['Épargne préalable', 'wallet', 'Aucune', null, 'Crédit direct'],
                    ['Cautions', 'pen-line', 'Marchés', null, 'Soumission, bonne fin, retenue de garantie', 'mint', true],
                ],
                'conditions' => self::CONDITIONS_CREDIT, 'pieces' => true, 'simulateur' => 'credit', 'montant_simulation' => 5000000,
                'faq' => [
                    ['id-card', 'Qui peut obtenir un Crédit PME ?', 'Toute entreprise dont le dirigeant est de nationalité burkinabè, résidant au Burkina Faso, avec une activité rentable depuis au moins un an.'],
                    ['coins', 'Quel montant puis-je emprunter ?', 'Jusqu’à 100 millions de FCFA, selon l’étude de votre dossier.'],
                    ['pen-line', 'Puis-je obtenir une caution pour un marché ?', 'Oui : associez votre financement aux engagements par signature d’ACEP Burkina — caution de soumission, de bonne fin d’exécution et de retenue de garantie.'],
                    self::FAQ_MOBILE_MONEY,
                ],
            ],

            'cautions' => [
                'rubrique' => 'credit', 'icone' => 'pen-line', 'nom' => 'Cautions et garanties',
                'description' => 'Engagements par signature d’ACEP Burkina : caution de soumission, de bonne fin d’exécution et de retenue de garantie pour vos marchés.',
                'sous_titre' => 'Marchés publics et privés', 'montant' => null, 'activite' => 'entreprise',
                'image' => 'signature.webp', 'image_alt' => 'Vos engagements par signature', 'badge' => 'Engagements par signature',
                'pour_qui' => ['Pour qui ?', 'users', [['building', 'PME'], ['wrench', 'BTP & travaux'], ['truck', 'Fournisseurs'], ['briefcase', 'Prestataires de services'], ['landmark', 'Marchés publics'], ['store', 'Marchés privés']]],
                'pour_quoi' => ['Les cautions', 'shield-check', [['file-text', 'Soumission'], ['check-circle', 'Bonne fin d’exécution'], ['hourglass', 'Retenue de garantie']]],
                'chiffres' => [
                    ['Soumission', 'file-text', 'Appels d’offres', null, 'Pour répondre aux marchés publics ou privés', 'clair', true],
                    ['Bonne fin d’exécution', 'check-circle', '≈ 5 %', null, 'du montant du marché'],
                    ['Retenue de garantie', 'hourglass', 'Fonds libérés', null, 'jusqu’à la fin de la période de garantie', 'mint', true],
                ],
                'conditions' => null, 'pieces' => false, 'simulateur' => null,
                'faq' => [
                    ['file-text', 'Qu’est-ce qu’une caution de soumission ?', 'Un engagement par signature accordé par ACEP aux entrepreneurs qui répondent à des appels d’offres de marchés publics ou privés.'],
                    ['check-circle', 'À quoi sert la caution de bonne fin d’exécution ?', 'Elle garantit la bonne exécution des travaux. Elle représente environ 5 % du montant du marché.'],
                    ['hourglass', 'Qu’est-ce que la caution de retenue de garantie ?', 'La retenue de garantie bloque une partie des sommes dues à l’entreprise jusqu’à la fin de la période de garantie : la caution permet d’en disposer.'],
                    ['building', 'Faut-il être client ACEP ?', 'Votre conseiller vous explique les conditions et peut associer la caution à un Crédit PME.'],
                ],
            ],

            'depot-a-terme' => self::epargne('depot-a-terme', 'coins', 'Dépôt à terme', 'Placer une somme · Intérêts à l’échéance', ['Jusqu’à', '8 % l’an'],
                'epargne-800.webp', 'Intérêts à l’échéance', 'dat',
                'Dépôt à terme ACEP Burkina : placez une somme sur une durée déterminée, rémunérée jusqu’à 8 % l’an.',
                [['user', 'Particuliers'], ['store', 'Commerçants'], ['building', 'Entreprises'], ['users', 'Associations']],
                [['trending-up', 'Faire fructifier'], ['target', 'Préparer un projet'], ['shield-check', 'Sécuriser une réserve']],
                [['Rémunération', 'coins', 'Jusqu’à 8 %', 'l’an'], ['Durée', 'calendar', 'Au choix', null, 'fixée à la souscription', 'clair', true], ['À l’échéance', 'check-circle', 'Capital + intérêts', null, 'selon le barème en vigueur', 'mint', true]],
                [['coins', 'Quel est le taux du dépôt à terme ?', 'Jusqu’à 8 % l’an, selon le montant et la durée, d’après le barème en vigueur au moment de la souscription.'],
                    ['calendar', 'Comment fonctionne le dépôt à terme ?', 'Vous placez un montant sur une durée déterminée. À l’échéance, vous récupérez votre capital augmenté des intérêts.'],
                    self::FAQ_EPARGNE_OUVERTURE]),

            'epargne-education' => self::epargne('epargne-education', 'graduation-cap', 'Épargne Éducation « M’Beog Neere »', 'École · Fournitures · Rentrée', ['Taux', '4 %'],
                'beogo.webp', 'Dès 5 000 F', 'mbeog',
                'Épargne Éducation M’Beog Neere : garantissez une éducation sans stress à vos enfants, au taux de 4 %, dès 5 000 F.',
                [['users', 'Parents'], ['user', 'Tuteurs'], ['store', 'Commerçants'], ['briefcase', 'Salariés']],
                [['graduation-cap', 'Frais de scolarité'], ['file-text', 'Fournitures'], ['calendar', 'Rentrée sereine']],
                [['Taux d’intérêt', 'coins', '4 %'], ['Dépôt', 'wallet', '5 000 F', null, 'pour commencer'], ['Objectif', 'graduation-cap', 'Scolarité', null, 'une éducation sans stress', 'mint', true]],
                [['graduation-cap', 'À quoi sert l’Épargne M’Beog Neere ?', 'À préparer la scolarité de vos enfants pour garantir leur éducation sans stress.'],
                    ['coins', 'Quel est le taux ?', '4 % d’intérêt, avec un dépôt à partir de 5 000 F.'],
                    self::FAQ_EPARGNE_OUVERTURE, self::FAQ_EPARGNE_MOBILE]),

            'epargne-logement' => self::epargne('epargne-logement', 'home', 'Épargne Logement « M’Roogo »', 'Maison · Parcelle · Projet immobilier', ['Taux', '4 %'],
                'roogo-800.webp', 'Dès 10 000 F', 'mroogo',
                'Épargne Logement M’Roogo : devenez plus vite propriétaire de votre maison, au taux de 4 %, dès 10 000 F.',
                [['users', 'Familles'], ['user', 'Particuliers'], ['store', 'Commerçants'], ['briefcase', 'Salariés']],
                [['home', 'Construire'], ['map-pin', 'Acquérir une parcelle'], ['trending-up', 'Épargne rémunérée']],
                [['Taux d’intérêt', 'coins', '4 %'], ['Dépôt', 'wallet', '10 000 F', null, 'pour commencer'], ['Avantage', 'home', 'Parcelle ou logement', null, 'au profit des souscripteurs (sous conditions)', 'mint', true]],
                [['home', 'À quoi sert l’Épargne M’Roogo ?', 'À devenir plus vite propriétaire de votre maison.'],
                    ['coins', 'Quel est le taux ?', '4 % d’intérêt, avec un dépôt à partir de 10 000 F.'],
                    ['map-pin', 'Puis-je acquérir une parcelle ?', 'Oui : l’offre permet d’acquérir une parcelle ou un logement au profit des souscripteurs, sous conditions. Votre conseiller vous les précise.'],
                    self::FAQ_EPARGNE_OUVERTURE]),

            'epargne-projet' => self::epargne('epargne-projet', 'target', 'Épargne Projet « Djigui »', 'Un projet · En 6 mois · À votre rythme', ['Taux', '3,5 %'],
                'images-3.webp', 'Objectif en 6 mois', 'djigui',
                'Épargne Projet Djigui : concrétisez votre projet en seulement 6 mois, en épargnant à votre rythme, au taux de 3,5 %.',
                [['user', 'Particuliers'], ['store', 'Commerçants'], ['scissors', 'Artisans'], ['users', 'Familles']],
                [['target', 'Un projet précis'], ['clock', 'En 6 mois'], ['wallet', 'Liberté de versement']],
                [['Taux d’intérêt', 'coins', '3,5 %'], ['Durée', 'hourglass', '6', 'mois', 'pour atteindre votre objectif'], ['Versements', 'wallet', 'À votre rythme', null, 'liberté d’épargner', 'mint', true]],
                [['target', 'À quoi sert l’Épargne Djigui ?', 'À concrétiser votre projet en seulement 6 mois, en épargnant à votre rythme.'],
                    ['coins', 'Quel est le taux ?', '3,5 % d’intérêt.'],
                    self::FAQ_EPARGNE_OUVERTURE, self::FAQ_EPARGNE_MOBILE]),

            'sms-banking' => [
                'rubrique' => 'services', 'icone' => 'bell', 'nom' => 'SMS Banking',
                'description' => 'SMS Banking ACEP Burkina : une alerte à chaque opération au guichet et votre solde par SMS, même sans internet.',
                'sous_titre' => 'Alertes · Solde · Sans internet', 'montant' => null, 'activite' => '',
                'image' => 'images-7.webp', 'image_alt' => '', 'badge' => 'Même sans internet',
                'pour_qui' => ['Pour qui ?', 'users', [['user', 'Particuliers'], ['store', 'Commerçants'], ['building', 'Entreprises'], ['users', 'Tous les clients']]],
                'pour_quoi' => ['Ce que vous recevez', 'bell', [['bell', 'Alerte à chaque opération'], ['wallet', 'Votre solde'], ['smartphone', 'Sur tout téléphone']]],
                'chiffres' => [
                    ['Consulter mon solde', 'message-square', 'SOLDE', null, 'à envoyer en majuscules au 53 11 11 11'],
                    ['Alertes', 'bell', 'Chaque opération', null, 'au guichet', 'clair', true],
                    ['Internet', 'smartphone', 'Inutile', null, 'un simple téléphone suffit', 'mint', true],
                ],
                'conditions' => null, 'pieces' => false, 'simulateur' => null,
                'faq' => [
                    ['message-square', 'Comment consulter mon solde par SMS ?', 'Envoyez en majuscules SOLDE au 53 11 11 11 pour recevoir la situation de votre compte sur votre téléphone.'],
                    ['bell', 'Quand suis-je alerté ?', 'À chaque opération de caisse sur votre compte, vous recevez un SMS.'],
                    ['map-pin', 'Comment activer le SMS Banking ?', 'Demandez-le dans votre agence ou demandez à être rappelé : un conseiller l’active avec vous.'],
                ],
            ],

            'mobile-money' => [
                'rubrique' => 'services', 'icone' => 'wallet', 'nom' => 'Mobile Money',
                'description' => 'Remboursez vos échéances et épargnez à ACEP Burkina via Moov Money, sans vous déplacer en agence.',
                'sous_titre' => 'Rembourser · Épargner · Sans se déplacer', 'montant' => null, 'activite' => '',
                'image' => 'images-7.webp', 'image_alt' => '', 'badge' => 'Avec Moov Money',
                'pour_qui' => ['Pour qui ?', 'users', [['user', 'Particuliers'], ['store', 'Commerçants'], ['building', 'Entreprises'], ['users', 'Tous les clients']]],
                'pour_quoi' => ['Pour quoi ?', 'target', [['coins', 'Rembourser mes échéances'], ['wallet', 'Épargner'], ['clock', 'Sans file d’attente']]],
                'chiffres' => [
                    ['Opérateur', 'smartphone', 'Moov Money'],
                    ['Remboursement', 'coins', 'Échéances', null, 'de vos crédits', 'clair', true],
                    ['Épargne', 'wallet', 'Versements', null, 'sur votre compte', 'mint', true],
                ],
                'conditions' => null, 'pieces' => false, 'simulateur' => null,
                'faq' => [
                    ['coins', 'Que puis-je payer par Mobile Money ?', 'Le remboursement de vos échéances de crédit et les versements sur votre épargne, via Moov Money.'],
                    ['smartphone', 'Comment faire ?', 'Votre conseiller ou le service clients (+226 25 41 49 31) vous donne la marche à suivre.'],
                ],
            ],

            'attestations' => [
                'rubrique' => 'services', 'icone' => 'file-text', 'nom' => 'Attestations et services',
                'description' => 'Attestations, relevés, RIB, ordres de paiement : les documents et services du quotidien pour votre entreprise, en agence.',
                'sous_titre' => 'Documents en agence', 'montant' => null, 'activite' => 'entreprise',
                'image' => 'dedans_acep-1550x700.webp', 'image_alt' => 'L’accueil d’une agence ACEP', 'badge' => 'En agence',
                'pour_qui' => ['Les attestations', 'file-text', [['file-text', 'Capacité financière'], ['shield-check', 'Garantie financière'], ['landmark', 'Dépôt de capital'], ['wallet', 'Attestation de compte'], ['check-circle', 'Non-engagement'], ['coins', 'Attestation de solde']]],
                'pour_quoi' => ['Autres services', 'briefcase', [['landmark', 'RIB et relevés'], ['send', 'Ordres de paiement'], ['file-text', 'Carnets et chèques']]],
                'chiffres' => null, 'conditions' => null, 'pieces' => false, 'simulateur' => null,
                'faq' => [
                    ['file-text', 'Comment obtenir une attestation ?', 'Demandez-la dans votre agence ACEP, du lundi au vendredi, de 7h30 à 16h00.'],
                    ['landmark', 'Quels autres services sont proposés ?', 'Relevé d’identité bancaire (RIB), relevés de compte, ordres de paiement, carnets et dépôt de chèques.'],
                ],
            ],
        ];
    }

    public static function trouver(string $slug): ?array
    {
        $fiche = self::toutes()[$slug] ?? null;
        if ($fiche === null) {
            return null;
        }

        return $fiche + [
            'slug' => $slug,
            'titre' => $fiche['nom'].' — ACEP Burkina',
            'uid' => $slug,
            'faq_id' => 'faq-'.$slug,
            'produit_epargne' => null,
            'conditions' => null,
        ];
    }

    /** Fiche d'épargne : même structure pour les quatre formules. */
    private static function epargne(string $slug, string $icone, string $nom, string $sousTitre, array $montant, string $image, string $badge,
        string $produit, string $description, array $pourQui, array $pourQuoi, array $chiffres, array $faq): array
    {
        return [
            'rubrique' => 'epargne', 'icone' => $icone, 'nom' => $nom, 'description' => $description,
            'sous_titre' => $sousTitre, 'montant' => $montant, 'activite' => '',
            'image' => $image, 'image_alt' => '', 'badge' => $badge,
            'pour_qui' => ['Pour qui ?', 'users', $pourQui],
            'pour_quoi' => ['Pour quoi ?', 'target', $pourQuoi],
            'chiffres' => $chiffres, 'conditions' => null, 'pieces' => true,
            'simulateur' => 'epargne', 'produit_epargne' => $produit, 'faq' => $faq,
        ];
    }
}
