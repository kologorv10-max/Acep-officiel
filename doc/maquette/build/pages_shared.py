# -*- coding: utf-8 -*-
"""Pages communes aux trois propositions (seul le héros change) : institution, actualités, article, carrières,
FAQ, documents, contact & réclamations, mentions légales."""
from html import escape as e
from kit import ico, IMG, hero, btn, sec_head, pills, crumbs
from forms import field, select, textarea, upload, agence_select, captcha_consent, success, submit, APP_BTN
from data import *

def chiffres(prop, dark=False):
    if prop == 'c':
        return '<ul class="flex flex-wrap justify-center gap-4">' + ''.join(
            f'<li class="grid h-[150px] w-[150px] place-items-center rounded-full {"bg-mint text-brand-deep" if i % 2 == 0 else "bg-brand text-white"} text-center"><span><strong class="block text-[28px] font-semibold leading-none">{e(v)}</strong><span class="mt-1.5 block px-4 text-[11px] leading-tight">{e(l)}</span></span></li>'
            for i, (v, l) in enumerate(CHIFFRES)) + '</ul>'
    if prop == 'b':
        return '<dl class="grid grid-cols-2 gap-px overflow-hidden rounded-3xl bg-black/5 md:grid-cols-3">' + ''.join(
            f'<div class="bg-white p-6"><dt class="text-[13px] text-muted">{e(l)}</dt><dd class="mt-2 text-[34px] font-semibold tracking-tight text-brand">{e(v)}</dd></div>' for v, l in CHIFFRES) + '</dl>'
    return '<dl class="grid grid-cols-2 gap-4 md:grid-cols-3">' + ''.join(
        f'<div class="rounded-2xl border-t-4 border-mint bg-white p-6 shadow-card"><dd class="text-[34px] font-semibold tracking-tight text-brand">{e(v)}</dd><dt class="mt-1 text-[13px] text-muted">{e(l)}</dt></div>' for v, l in CHIFFRES) + '</dl>'

def partenaires():
    return '<ul class="grid grid-cols-3 items-center gap-6 sm:grid-cols-5 lg:grid-cols-9">' + ''.join(
        f'<li class="grid h-16 place-items-center rounded-xl bg-white px-3"><img src="{IMG}partenaires/{f}.webp" alt="{e(n)}" class="max-h-10 w-auto object-contain opacity-80 grayscale transition hover:opacity-100 hover:grayscale-0" loading="lazy"></li>' for f, n in PARTENAIRES) + '</ul>'

# ================================================================= QUI SOMMES-NOUS
def qui(prop):
    vals = ''.join(f'''<li class="flex flex-col gap-4 sm:flex-row sm:items-center"><span class="flex shrink-0 items-center gap-1.5" aria-hidden="true"><i class="block h-11 w-14 rounded-full {['bg-mint','bg-gris','bg-anthracite','bg-brand','bg-mint'][k]}"></i><span class="flex h-11 min-w-[210px] items-center rounded-full {['bg-brand','bg-mint','bg-brand','bg-gris','bg-anthracite'][k]} px-6 text-[15px] font-semibold {['text-white','text-brand-deep','text-white','text-ink','text-white'][k]}">{e(n)}</span></span><span class="sr-only">{e(n)} : </span><p class="text-[14px] leading-relaxed text-muted">{e(d)}</p></li>''' for k, (n, d) in enumerate(VALEURS))
    hist = ''.join(f'<li class="relative pb-8 pl-8 last:pb-0"><span class="absolute left-0 top-1 h-4 w-4 rounded-full border-4 border-white bg-mint ring-2 ring-mint"></span><p class="text-[13px] font-semibold text-brand">{e(d)}</p><p class="mt-1 text-[14px] leading-relaxed text-muted">{e(t)}</p></li>' for d, t in HISTOIRE)
    team = ''.join(f'<li class="rounded-3xl bg-white p-5 text-center shadow-card"><div class="mx-auto h-28 w-28 overflow-hidden rounded-full bg-mint-soft">{f"<img src=\"{IMG}{p}\" alt=\"{e(n)}\" class=\"h-full w-full object-cover\">" if p else f"<span class=\"grid h-full w-full place-items-center text-[36px] text-brand\">{ico('user')}</span>"}</div><p class="mt-4 text-[15px] font-semibold">{e(n)}</p><p class="text-[12px] text-muted">{e(r)}</p></li>' for n, r, p in DIRIGEANTS)
    return f'''{hero(prop, 'Qui sommes-nous', 'Une institution locale, <span class="text-mint">un réseau panafricain.</span>' if prop != 'b' else 'Une institution locale, <span class="text-brand">un réseau panafricain.</span>',
        'Depuis octobre 2012, ACEP Burkina finance et accompagne les très petites, petites et moyennes entreprises des zones urbaines et périurbaines du Burkina Faso.',
        'siege_n-800.webp', [(None, 'Qui sommes-nous')], btn('agences.html', 'Trouver une agence', 'mint' if prop != 'b' else 'primary'), CHIFFRES[1:4])}
<nav aria-label="Dans cette page" class="sticky top-[76px] z-20 border-b border-black/5 bg-white/95 backdrop-blur"><ul class="wrap no-scrollbar flex gap-1 overflow-x-auto py-2 text-[13px] font-medium">{''.join(f'<li><a href="#{a}" class="block whitespace-nowrap rounded-full px-4 py-2 hover:bg-mint-soft">{l}</a></li>' for a, l in [('histoire','Historique'),('mission','Mission & vision'),('valeurs','Valeurs'),('gouvernance','Gouvernance'),('chiffres','Chiffres clés'),('groupe','Groupe ACEP'),('reseau','Réseau d’agences')])}</ul></nav>

<section id="histoire" class="scroll-mt-36 py-20">
  <div class="wrap grid gap-12 lg:grid-cols-2">
    <div>{sec_head('Historique', 'Dix ans aux côtés des entrepreneurs', 'ACEP Burkina a lancé ses activités en octobre 2012. En octobre 2019, elle rejoint le Groupe ACEP et adopte une nouvelle identité : une main tendue, symbole de l’accompagnement et du partenariat avec ses clients.')}
      <figure class="mt-8 overflow-hidden rounded-3xl"><img src="{IMG}photos-577-scaled.webp" alt="Célébration des 10 ans d’ACEP Burkina" class="aspect-[16/10] w-full object-cover" loading="lazy"><figcaption class="bg-cream px-4 py-2 text-[12px] text-muted">Dîner de gala des 10 ans d’ACEP Burkina.</figcaption></figure></div>
    <ol class="border-l-2 border-mint-soft pl-2 lg:mt-24">{hist}</ol>
  </div>
</section>

<section id="mission" class="scroll-mt-36 bg-brand py-20 text-white">
  <div class="wrap">{sec_head('Mission, vision, promesse', 'La réussite à portée de main', '', dark=True)}
    <div class="mt-10 grid gap-5 lg:grid-cols-3">
      <article class="rounded-3xl bg-white/10 p-7"><span class="grid h-11 w-11 place-items-center rounded-2xl bg-mint text-[20px] text-brand-deep">{ico('target')}</span><h3 class="mt-5 text-[20px] font-semibold">Mission</h3><p class="mt-3 text-[14px] leading-relaxed text-white/85">{e(MISSION)}</p></article>
      <article class="rounded-3xl bg-white/10 p-7"><span class="grid h-11 w-11 place-items-center rounded-2xl bg-mint text-[20px] text-brand-deep">{ico('trending-up')}</span><h3 class="mt-5 text-[20px] font-semibold">Vision</h3><p class="mt-3 text-[14px] leading-relaxed text-white/85">{e(VISION)}</p></article>
      <article class="rounded-3xl bg-mint p-7 text-brand-deep"><span class="grid h-11 w-11 place-items-center rounded-2xl bg-brand text-[20px] text-white">{ico('shield-check')}</span><h3 class="mt-5 text-[20px] font-semibold">Promesse</h3><p class="mt-3 text-[14px] leading-relaxed">{e(PROMESSE)}</p><p class="mt-4 text-[15px] font-semibold">La réussite à portée de main.</p></article>
    </div>
  </div>
</section>

<section id="valeurs" class="scroll-mt-36 py-20">
  <div class="wrap grid gap-12 lg:grid-cols-[.8fr_1.2fr]">
    <div>{sec_head('Nos valeurs', 'ACEP est :', 'Nous mettons nos énergies en commun pour servir au mieux nos clients.')}</div>
    <ul class="space-y-6">{vals}</ul>
  </div>
</section>

<section id="gouvernance" class="scroll-mt-36 bg-cream py-20">
  <div class="wrap">{sec_head('Gouvernance & équipe dirigeante', 'Une équipe engagée', 'ACEP Burkina SA est une institution de microfinance, filiale du Groupe ACEP. [Organes de gouvernance, conseil d’administration et composition à fournir par ACEP.]')}
    <div class="mt-10 grid gap-6 lg:grid-cols-[1fr_2fr]">
      <figure class="rounded-3xl bg-brand p-7 text-white">{ico('quote','text-[28px] text-mint')}<blockquote class="mt-4 text-[17px] leading-relaxed">[Mot du Directeur général à fournir par ACEP.]</blockquote><figcaption class="mt-6 flex items-center gap-3"><img src="{IMG}dg-ousseni-kirakoya-portrait.webp" alt="" class="h-12 w-12 rounded-full object-cover"><span class="text-[13px]"><strong class="block font-semibold">Ousseni Kirakoya</strong>Directeur général <span class="text-white/70">(à confirmer)</span></span></figcaption></figure>
      <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">{team}</ul>
    </div>
  </div>
</section>

<section id="chiffres" class="scroll-mt-36 py-20">
  <div class="wrap">{sec_head('Chiffres clés', 'ACEP Burkina en chiffres', 'Données issues des termes de référence ACEP. Gérées depuis une source unique dans le back-office.', center=prop == 'c')}
    <div class="mt-10">{chiffres(prop)}</div>
    <p class="mt-6 text-[12px] text-muted">À confirmer par ACEP : la page « Notre identité » du site actuel indique « plus de 300 milliards FCFA décaissés au profit de plus de 30 000 entreprises ».</p>
  </div>
</section>

<section id="groupe" class="scroll-mt-36 bg-mint-soft py-20">
  <div class="wrap grid items-center gap-12 lg:grid-cols-2">
    <div>{sec_head('Groupe ACEP', 'La microfinance africaine pour les entrepreneurs', 'Le Groupe ACEP réunit des institutions locales qui constituent une marque commerciale. Il est présent dans quatre pays africains : Burkina Faso, Cameroun, Madagascar et Niger.')}
      <ul class="mt-8 flex flex-wrap gap-2">{''.join(f'<li class="rounded-full {"bg-brand text-white" if p == "Burkina Faso" else "bg-white text-brand"} px-4 py-2 text-[13px] font-semibold">{p}</li>' for p in ['Burkina Faso', 'Cameroun', 'Madagascar', 'Niger'])}</ul></div>
    <div><p class="eyebrow text-brand">Ils nous accompagnent</p><div class="mt-4">{partenaires()}</div></div>
  </div>
</section>

<section id="reseau" class="scroll-mt-36 py-20">
  <div class="wrap overflow-hidden rounded-[32px] bg-brand text-white lg:grid lg:grid-cols-2">
    <div class="p-8 md:p-12">{sec_head('Réseau d’agences', '11 agences dans 5 villes', 'Ouagadougou, Bobo-Dioulasso, Koudougou, Kaya et Ouahigouya. Du lundi au vendredi, de 7h30 à 16h00.', dark=True)}<div class="mt-8">{btn('agences.html', 'Voir la carte des agences', 'mint')}</div></div>
    <img src="{IMG}acepbobo3-1550x700-800.webp" alt="Façade d’une agence ACEP à Bobo-Dioulasso" class="h-full min-h-[260px] w-full object-cover" loading="lazy">
  </div>
</section>'''

# ================================================================= ACTUALITÉS
def actus(prop):
    cats = sorted({a['cat'] for a in ACTUALITES})
    slug = lambda c: c.lower().replace(' ', '-').replace('’', '').replace('&', 'et').replace('é', 'e')
    feat, rest = ACTUALITES[0], ACTUALITES[1:]
    cards = ''.join(f'''<article data-tags="{slug(a['cat'])}" class="group overflow-hidden rounded-3xl bg-white shadow-card transition hover:-translate-y-1 hover:shadow-pop"><a href="article.html" class="block"><img src="{IMG}{a['img']}" alt="" class="aspect-[16/10] w-full object-cover" loading="lazy"><div class="p-6"><p class="flex items-center gap-2 text-[11px] text-muted"><span class="rounded-full bg-mint-soft px-2.5 py-1 font-medium text-brand">{e(a['cat'])}</span><time>{e(a['date'])}</time></p><h3 class="mt-3 text-[18px] font-semibold leading-snug group-hover:text-brand">{e(a['titre'])}</h3><p class="mt-2 text-[13px] leading-relaxed text-muted">{e(a['resume'])}</p><span class="mt-4 inline-flex items-center gap-1.5 text-[13px] font-semibold text-brand">Lire l’article {ico('arrow-right')}</span></div></a></article>''' for a in rest)
    return f'''{hero(prop, 'Actualités & communiqués', 'La vie d’ACEP Burkina', 'Communiqués, nouveaux services et actions d’engagement dans nos villes d’intervention.', 'photos-341-scaled-800.webp', [(None, 'Actualités')])}
<section class="py-16">
  <div class="wrap">
    <a href="article.html" class="group grid overflow-hidden rounded-[32px] bg-brand text-white lg:grid-cols-2"><img src="{IMG}{feat['img']}" alt="" class="h-full min-h-[280px] w-full object-cover"><div class="flex flex-col justify-center p-8 md:p-12"><p class="text-[12px] text-mint-soft"><span class="rounded-full bg-mint px-2.5 py-1 font-semibold text-brand-deep">À la une</span> · {e(feat['date'])}</p><h2 class="mt-4 text-[28px] font-semibold leading-tight md:text-[36px]">{e(feat['titre'])}</h2><p class="mt-3 text-[15px] leading-relaxed text-white/85">{e(feat['resume'])}</p><span class="mt-6 inline-flex items-center gap-2 text-[14px] font-semibold text-mint">Lire l’article {ico('arrow-right','transition group-hover:translate-x-1')}</span></div></a>
    <div data-filter-scope class="mt-14">
      <div class="flex flex-wrap items-center justify-between gap-4"><h2 class="text-[24px] font-semibold">Toutes les actualités</h2>
        <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrer par catégorie"><button type="button" data-filter="all" class="min-h-[40px] rounded-full px-4 text-[13px] font-medium">Toutes</button>{''.join(f'<button type="button" data-filter="{slug(c)}" class="min-h-[40px] rounded-full px-4 text-[13px] font-medium">{e(c)}</button>' for c in cats)}</div></div>
      <div class="mt-8 grid gap-6 md:grid-cols-2 lg:grid-cols-3">{cards}</div>
      <p data-empty hidden class="mt-6 rounded-2xl bg-cream p-6 text-[14px]">Aucune actualité dans cette catégorie.</p>
      <nav aria-label="Pagination" class="mt-10 flex justify-center gap-2 text-[13px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-full bg-brand text-white" aria-current="page">1</span><a href="#" class="grid h-10 w-10 place-items-center rounded-full bg-mint-soft text-brand">2</a><a href="#" class="grid h-10 px-4 place-items-center rounded-full bg-mint-soft text-brand">Archives</a></nav>
    </div>
  </div>
</section>'''

def article(prop):
    a = ACTUALITES[0]
    rel = ''.join(f'<a href="article.html" class="group flex gap-4 rounded-2xl bg-white p-3 shadow-card"><img src="{IMG}{r["img"]}" alt="" class="h-20 w-24 shrink-0 rounded-xl object-cover" loading="lazy"><span><span class="text-[11px] text-muted">{e(r["date"])}</span><span class="mt-1 block text-[14px] font-semibold leading-snug group-hover:text-brand">{e(r["titre"])}</span></span></a>' for r in ACTUALITES[1:4])
    return f'''<article>
<header class="bg-cream"><div class="wrap max-w-[860px] py-12">{crumbs([('actualites.html', 'Actualités'), (None, a['titre'])])}
  <p class="mt-8 flex items-center gap-2 text-[12px] text-muted"><span class="rounded-full bg-mint-soft px-2.5 py-1 font-medium text-brand">{e(a['cat'])}</span><time>{e(a['date'])}</time></p>
  <h1 class="mt-4 text-[34px] font-semibold leading-tight tracking-[-.02em] md:text-[48px]">{e(a['titre'])}</h1>
  <p class="mt-4 text-[18px] leading-relaxed text-muted">{e(a['resume'])}</p></div></header>
<div class="wrap max-w-[860px] py-12">
  <figure><img src="{IMG}photos-577-scaled.webp" alt="Découpe du gâteau d’anniversaire des 10 ans" class="w-full rounded-3xl object-cover"><figcaption class="mt-2 text-[12px] text-muted">Les 10 ans d’ACEP Burkina.</figcaption></figure>
  <div class="mt-10 space-y-5 text-[16px] leading-[1.8] text-ink">
    <p>ACEP Burkina a célébré ses dix années d’activité au service des entrepreneurs burkinabè lors d’un dîner de gala organisé à Ouagadougou.</p>
    <p class="rounded-2xl bg-cream p-5 text-[14px] text-muted">[Texte intégral de l’article à reprendre depuis acep-bf.com lors de la migration des contenus, selon la sélection d’ACEP (CDC §5.3).]</p>
  </div>
  <div class="mt-10 grid gap-4 sm:grid-cols-2"><img src="{IMG}photos-341-scaled-800.webp" alt="Invités au dîner de gala" class="aspect-[4/3] w-full rounded-2xl object-cover" loading="lazy"><img src="{IMG}partenaire1.webp" alt="Remise de cadeau à un partenaire" class="aspect-[4/3] w-full rounded-2xl object-cover" loading="lazy"></div>
  <div class="mt-10 flex flex-wrap items-center gap-3 border-t border-black/5 pt-6 text-[13px]"><span class="font-semibold">Partager :</span>
    <a href="https://www.facebook.com/sharer/sharer.php" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full bg-mint-soft px-4 py-2 font-semibold text-brand">{ico('facebook')}Facebook</a>
    <a href="https://wa.me/?text=ACEP%20Burkina" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full bg-mint-soft px-4 py-2 font-semibold text-brand">{ico('message-circle')}WhatsApp</a>
    <a href="https://www.linkedin.com/sharing/share-offsite/" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-full bg-mint-soft px-4 py-2 font-semibold text-brand">{ico('linkedin')}LinkedIn</a></div>
</div></article>
<section class="bg-cream py-16"><div class="wrap"><h2 class="text-[24px] font-semibold">À lire aussi</h2><div class="mt-6 grid gap-4 md:grid-cols-3">{rel}</div><div class="mt-8">{btn('actualites.html', 'Toutes les actualités', 'outline', 'arrow-right')}</div></div></section>'''

# ================================================================= CARRIÈRES
def carrieres(prop):
    f = 'cand'
    offres = ''.join(f'''<li data-acc data-open="false" class="overflow-hidden rounded-3xl bg-white shadow-card"><button type="button" class="acc-btn flex w-full flex-wrap items-center justify-between gap-4 p-6 text-left" aria-expanded="false"><span><span class="text-[11px] font-semibold uppercase tracking-[.14em] text-brand">{e(o['postes'])}</span><span class="mt-1 block text-[20px] font-semibold">{e(o['titre'])}</span><span class="mt-2 flex flex-wrap gap-2 text-[12px] text-muted"><span class="rounded-full bg-cream px-3 py-1">{ico('map-pin')} {e(o['lieu'])}</span><span class="rounded-full bg-cream px-3 py-1">{ico('briefcase')} {e(o['contrat'])}</span><span class="rounded-full bg-cream px-3 py-1">{ico('calendar')} {e(o['limite'])}</span></span></span><span class="grid h-10 w-10 place-items-center rounded-full bg-mint-soft text-brand">{ico('chevron-down','acc-chev transition-transform')}</span></button>
<div class="acc-panel"><div><div class="border-t border-black/5 px-6 pb-6 pt-5 text-[14px] leading-relaxed text-muted"><p><strong class="text-ink">Missions :</strong> [Fiche de poste à fournir par la direction des ressources humaines.]</p><p class="mt-2"><strong class="text-ink">Profil :</strong> [Formation, expérience et compétences attendues.]</p><p class="mt-2"><strong class="text-ink">Dossier :</strong> CV et lettre de motivation.</p><a href="#postuler" data-offre="{e(o['titre'])}" class="mt-5 inline-flex items-center gap-2 rounded-full bg-brand px-5 py-2.5 text-[13px] font-semibold text-white">Postuler à cette offre {ico('arrow-right')}</a></div></div></div></li>''' for o in OFFRES_EMPLOI)
    return f'''{hero(prop, 'Carrières', f'Rejoignez une équipe <span class="{"text-mint" if prop != "b" else "text-brand"}">animée par l’esprit d’équipe</span>', 'Mettez vos compétences au service des entrepreneurs burkinabè, dans une institution intègre, responsable, efficace et proche.', 'img_9386-700x430.webp', [(None, 'Carrières')], btn('#offres', 'Voir les offres', 'mint' if prop != 'b' else 'primary', 'arrow-right'))}
<section id="offres" class="scroll-mt-28 bg-cream py-20"><div class="wrap grid gap-10 lg:grid-cols-[1fr_1.4fr]">
  <div>{sec_head('Offres d’emploi', 'Postes ouverts', 'Les offres sont publiées et mises à jour par la direction des ressources humaines depuis le back-office.')}<img src="{IMG}2.acep-burkina-recrute-800.webp" alt="ACEP Burkina recrute 05 gestionnaires de portefeuille" class="mt-8 w-full rounded-3xl" loading="lazy"></div>
  <ul data-acc-group class="space-y-4 self-start">{offres}<li class="rounded-3xl border border-dashed border-brand/30 p-6 text-[14px] text-muted"><strong class="text-ink">Aucune offre ne correspond à votre profil ?</strong> Envoyez une candidature spontanée ci-dessous.</li></ul>
</div></section>
<section id="postuler" class="scroll-mt-28 py-20"><div class="wrap max-w-[860px]">{sec_head('Candidature', 'Postuler en ligne', 'Candidature à une offre ou candidature spontanée. Vous recevez un accusé de réception.')}
  <form id="{f}" data-form data-ref-prefix="CAND" class="mt-10 space-y-6 rounded-[28px] bg-white p-6 shadow-card md:p-10">
    <div class="grid gap-5 md:grid-cols-2">
      {select(f, 'offre', 'Poste visé', [(o['titre'], o['titre']) for o in OFFRES_EMPLOI] + [('spontanee', 'Candidature spontanée')], span='md:col-span-2')}
      {field(f, 'prenom', 'Prénom', ac='given-name')}{field(f, 'nom', 'Nom', ac='family-name')}
      {field(f, 'email', 'E-mail', 'email', ac='email', ph='nom@domaine.com')}{field(f, 'telephone', 'Téléphone', 'tel', ac='tel', ph='+226 70 00 00 00')}
      {select(f, 'ville', 'Ville souhaitée', [(v, v) for v in VILLES], req=False)}{field(f, 'diplome', 'Dernier diplôme obtenu', req=False)}
      {upload(f, 'cv', 'CV', req=True, accept='.pdf,.doc,.docx', mb=5)}{upload(f, 'lettre', 'Lettre de motivation', req=False, accept='.pdf,.doc,.docx', mb=5)}
      {textarea(f, 'message', 'Message', req=False, span='md:col-span-2')}
    </div>
    {captcha_consent(f, 'étudier votre candidature (conservation : 24 mois après le dépôt)')}
    {submit('Envoyer ma candidature')}
  </form>
  {success(f, 'Candidature envoyée', 'Merci ! Votre candidature a bien été transmise au service des ressources humaines.')}
</div></section>
<script>document.addEventListener('click',e=>{{const a=e.target.closest('[data-offre]');if(a){{const s=document.getElementById('cand-offre');if(s)s.value=a.dataset.offre;}}}});</script>'''

# ================================================================= FAQ
def faq(prop):
    items = ''.join(f'''<div data-acc data-open="false" data-tags="{t}" class="rounded-2xl border border-black/[.07] bg-white"><button type="button" class="acc-btn flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-[15px] font-semibold" aria-expanded="false">{e(q)}<span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-mint-soft text-brand">{ico('chevron-down','acc-chev transition-transform')}</span></button><div class="acc-panel"><div><p class="px-5 pb-5 text-[14px] leading-relaxed text-muted">{e(a)}</p></div></div></div>''' for t, q, a in FAQ)
    return f'''{hero(prop, 'FAQ & assistance', 'Vos questions, nos réponses', 'Retrouvez les réponses aux questions les plus fréquentes, ou posez la vôtre à notre assistant.', 'images-9.webp', [(None, 'FAQ')])}
<section class="py-16"><div class="wrap grid gap-10 lg:grid-cols-[300px_1fr]" data-filter-scope>
  <aside class="space-y-6 lg:sticky lg:top-28 lg:self-start">
    <div data-field><label class="lbl" for="faq-q">Rechercher</label><div class="relative">{ico('search','pointer-events-none absolute left-4 top-1/2 mt-[3px] -translate-y-1/2 text-muted')}<input id="faq-q" data-search class="fld pl-11" type="search" placeholder="Ex. : taux, pièces, horaires"></div></div>
    <div><p class="lbl">Thèmes</p><div class="mt-2 flex flex-wrap gap-2 lg:flex-col" role="group" aria-label="Thèmes"><button type="button" data-filter="all" class="min-h-[42px] rounded-full px-4 text-left text-[13px] font-medium">Tous les thèmes</button>{''.join(f'<button type="button" data-filter="{k}" class="min-h-[42px] rounded-full px-4 text-left text-[13px] font-medium">{e(l)}</button>' for k, l in FAQ_THEMES)}</div></div>
    <div class="rounded-3xl bg-brand p-6 text-white"><p class="text-[16px] font-semibold">Pas de réponse ?</p><p class="mt-2 text-[13px] text-white/85">Notre assistant et nos conseillers vous répondent du lundi au vendredi, de 7h30 à 16h00.</p><div class="mt-4 flex flex-wrap gap-2"><button type="button" onclick="document.getElementById('chatBtn').click()" class="rounded-full bg-mint px-4 py-2 text-[12px] font-semibold text-brand-deep">Assistant</button><a href="contact.html" class="rounded-full border border-white/40 px-4 py-2 text-[12px] font-semibold">Nous écrire</a></div></div>
  </aside>
  <div><p class="text-[13px] text-muted"><span data-count></span> question(s)</p><div class="mt-4 space-y-3">{items}</div><p data-empty hidden class="mt-4 rounded-2xl bg-cream p-6 text-[14px]">Aucune question ne correspond. Essayez un autre mot ou <a href="contact.html" class="font-semibold text-brand underline">contactez-nous</a>.</p></div>
</div></section>'''

# ================================================================= DOCUMENTS
def documents(prop):
    cats = sorted({d[0] for d in DOCUMENTS})
    rows = ''.join(f'''<li data-tags="{c.lower()}" class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-white p-4 shadow-card"><span class="flex items-center gap-4"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-mint-soft text-[20px] text-brand">{ico('file-text')}</span><span><span class="block text-[15px] font-semibold">{e(t)}</span><span class="text-[12px] text-muted">{e(c)} · {fmt_} · <span class="italic">{e(s)}</span></span></span></span><a href="#" class="inline-flex min-h-[42px] items-center gap-2 rounded-full bg-brand px-5 text-[13px] font-semibold text-white hover:bg-brand-deep" aria-label="Télécharger {e(t)}">{ico('download')}Télécharger</a></li>''' for c, t, fmt_, s in DOCUMENTS)
    return f'''{hero(prop, 'Documents', 'Fiches produits & formulaires', 'Téléchargez nos fiches produits, formulaires et documents institutionnels. Le nombre de téléchargements est suivi depuis le back-office.', 'dedans_acep-1550x700.webp', [(None, 'Documents')])}
<section class="bg-cream py-16"><div class="wrap" data-filter-scope>
  <div class="grid gap-4 md:grid-cols-[1fr_auto] md:items-end"><div data-field><label class="lbl" for="doc-q">Rechercher un document</label><div class="relative">{ico('search','pointer-events-none absolute left-4 top-1/2 mt-[3px] -translate-y-1/2 text-muted')}<input id="doc-q" data-search class="fld pl-11" type="search" placeholder="Ex. : ouverture de compte"></div></div>
  <div class="flex flex-wrap gap-2" role="group" aria-label="Rubriques"><button type="button" data-filter="all" class="min-h-[48px] rounded-full px-4 text-[13px] font-medium">Tous</button>{''.join(f'<button type="button" data-filter="{c.lower()}" class="min-h-[48px] rounded-full px-4 text-[13px] font-medium">{e(c)}</button>' for c in cats)}</div></div>
  <ul class="mt-8 space-y-3">{rows}</ul><p data-empty hidden class="mt-4 rounded-2xl bg-white p-6 text-[14px]">Aucun document trouvé.</p>
  <p class="mt-6 text-[12px] text-muted">Documents en version validée à fournir par ACEP (CDC §4.4.2).</p>
</div></section>'''

# ================================================================= CONTACT & RÉCLAMATIONS
def contact(prop):
    c, r, s = 'ct', 'rec', 'sat'
    tabs = [('contact', 'message-square', 'Nous contacter'), ('reclamation', 'alert-circle', 'Déposer une réclamation'), ('suivi', 'search', 'Suivre une réclamation'), ('satisfaction', 'star', 'Enquête de satisfaction')]
    tabbtn = ''.join(f'<button type="button" role="tab" data-tab="{k}" class="inline-flex min-h-[46px] items-center gap-2 whitespace-nowrap rounded-full px-5 text-[13px] font-semibold transition">{ico(i)}{l}</button>' for k, i, l in tabs)
    note = ''.join(f'<label class="flex cursor-pointer flex-col items-center gap-1 rounded-2xl border border-black/10 p-3 text-[12px] has-[:checked]:border-brand has-[:checked]:bg-mint-soft"><input type="radio" name="note" value="{n}" class="sr-only" {"required" if n == 1 else ""}><span class="text-[22px] font-semibold text-brand">{n}</span>{l}</label>' for n, l in [(1, 'Pas satisfait'), (2, 'Peu'), (3, 'Moyen'), (4, 'Satisfait'), (5, 'Très satisfait')])
    return f'''{hero(prop, 'Contact & réclamations', 'Nous sommes à votre écoute', f'Écrivez-nous, déposez une réclamation ou suivez son traitement. Nos agences vous accueillent {CONTACT["horaires"].lower()}.', 'dedans_acep-1550x700.webp', [(None, 'Contact')])}
<section class="py-14"><div class="wrap grid gap-6 md:grid-cols-3">
  <a href="{CONTACT['tel_href']}" class="flex items-center gap-4 rounded-3xl bg-mint-soft p-6 hover:bg-mint/30"><span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand text-[20px] text-white">{ico('phone')}</span><span><span class="text-[12px] text-muted">Téléphone</span><strong class="block text-[16px]">{CONTACT['tel']}</strong></span></a>
  <a href="{CONTACT['wa_href']}" target="_blank" rel="noopener" class="flex items-center gap-4 rounded-3xl bg-mint-soft p-6 hover:bg-mint/30"><span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand text-[20px] text-white">{ico('message-circle')}</span><span><span class="text-[12px] text-muted">WhatsApp</span><strong class="block text-[16px]">{CONTACT['mobile']}</strong></span></a>
  <a href="mailto:{CONTACT['email_clients']}" class="flex items-center gap-4 rounded-3xl bg-mint-soft p-6 hover:bg-mint/30"><span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand text-[20px] text-white">{ico('mail')}</span><span><span class="text-[12px] text-muted">E-mail service clients</span><strong class="block break-all text-[15px]">{CONTACT['email_clients']}</strong></span></a>
</div></section>
<section class="bg-cream pb-20 pt-14"><div class="wrap" data-tabs data-hash>
  <div role="tablist" aria-label="Type de demande" class="no-scrollbar -mx-6 flex gap-2 overflow-x-auto px-6 pb-2">{tabbtn}</div>
  <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_340px]">
    <div>
      <div data-panel="contact" id="contact" class="scroll-mt-28">
        <form id="{c}" data-form data-ref-prefix="CT" class="space-y-6 rounded-[28px] bg-white p-6 shadow-card md:p-10"><h2 class="text-[24px] font-semibold">Formulaire de contact</h2>
          <div class="grid gap-5 md:grid-cols-2">{field(c,'nom','Nom et prénom',ac='name')}{field(c,'telephone','Téléphone','tel',ac='tel',ph='+226 70 00 00 00')}{field(c,'email','E-mail','email',ac='email',req=False)}{select(c,'sujet','Sujet',[('produit','Information sur un produit'),('compte','Mon compte'),('partenariat','Partenariat'),('autre','Autre')])}{textarea(c,'message','Votre message',span='md:col-span-2')}</div>
          {captcha_consent(c, 'répondre à votre demande (conservation : 12 mois)')}{submit('Envoyer mon message')}</form>
        {success(c, 'Message envoyé', 'Merci, votre message a bien été reçu. Un conseiller vous répond dans les meilleurs délais [délai de réponse à confirmer par ACEP].')}
      </div>
      <div data-panel="reclamation" id="reclamation" class="scroll-mt-28">
        <form id="{r}" data-form data-ref-prefix="REC" class="space-y-6 rounded-[28px] bg-white p-6 shadow-card md:p-10"><div><h2 class="text-[24px] font-semibold">Déposer une réclamation</h2><p class="mt-2 text-[14px] text-muted">Vous recevez immédiatement un numéro de suivi. Votre réclamation est enregistrée au statut « Reçue » et transmise au responsable désigné.</p></div>
          <fieldset class="grid gap-5 md:grid-cols-2"><legend class="mb-3 text-[13px] font-semibold uppercase tracking-[.12em] text-brand">Vos coordonnées</legend>{field(r,'nom','Nom et prénom',ac='name')}{field(r,'telephone','Téléphone','tel',ac='tel',ph='+226 70 00 00 00')}{field(r,'email','E-mail','email',ac='email',req=False,hint='Pour recevoir l’accusé de réception par e-mail.')}{field(r,'compte','Numéro de compte client',req=False)}</fieldset>
          <fieldset class="grid gap-5 md:grid-cols-2"><legend class="mb-3 text-[13px] font-semibold uppercase tracking-[.12em] text-brand">Votre réclamation</legend>{agence_select(r)}{select(r,'objet','Objet',[('credit','Crédit'),('epargne','Épargne / compte'),('frais','Frais et commissions'),('accueil','Accueil en agence'),('digital','SMS Banking / Mobile Money'),('autre','Autre')])}{textarea(r,'description','Description des faits',rows=5,span='md:col-span-2',ph='Décrivez la situation : date, opération concernée, montant…')}{upload(r,'piece','Pièce justificative',span='md:col-span-2')}</fieldset>
          {captcha_consent(r, 'traiter votre réclamation')}{submit('Envoyer ma réclamation')}</form>
        {success(r, 'Réclamation enregistrée', 'Votre réclamation est au statut « Reçue ». Conservez votre numéro de suivi : il vous permet de suivre son traitement.', '<a href="#suivi" onclick="document.querySelector(\'[data-tab=suivi]\').click()" class="mt-4 inline-flex rounded-full bg-brand px-5 py-2.5 text-[13px] font-semibold text-white">Suivre ma réclamation</a>')}
      </div>
      <div data-panel="suivi" id="suivi" class="scroll-mt-28"><div class="rounded-[28px] bg-white p-6 shadow-card md:p-10"><h2 class="text-[24px] font-semibold">Suivre une réclamation</h2><p class="mt-2 text-[14px] text-muted">Saisissez le numéro de suivi reçu lors du dépôt.</p>
        <form data-track class="mt-6 flex flex-wrap items-start gap-3"><div data-field class="min-w-[240px] flex-1"><label class="lbl" for="track-ref">Numéro de suivi</label><input id="track-ref" class="fld uppercase" placeholder="REC-2026-123456" autocomplete="off"></div><button class="mt-[26px] inline-flex min-h-[48px] items-center gap-2 rounded-full bg-brand px-6 text-[14px] font-semibold text-white">{ico('search')}Suivre</button></form>
        <div data-track-result hidden class="mt-8 rounded-3xl bg-cream p-6"><p class="text-[13px] text-muted">Réclamation <strong class="text-ink" data-track-ref></strong> · démonstration</p>
          <ol class="mt-5 grid gap-3 sm:grid-cols-4">{''.join(f'<li class="rounded-2xl p-4 {c_}"><span class="text-[11px] font-semibold uppercase tracking-[.12em]">{n}</span><span class="mt-1 block text-[13px]">{t}</span></li>' for n, t, c_ in [('1. Reçue', 'Enregistrée, accusé envoyé', 'bg-brand text-white'), ('2. En cours', 'Analyse par le service', 'bg-mint text-brand-deep'), ('3. Traitée', 'Réponse apportée', 'bg-white text-muted'), ('4. Clôturée', 'Dossier clos', 'bg-white text-muted')])}</ol>
          <p class="mt-4 text-[12px] text-muted">Statut mis à jour par l’équipe habilitée depuis le back-office, avec historique des échanges.</p></div></div></div>
      <div data-panel="satisfaction" id="satisfaction" class="scroll-mt-28">
        <form id="{s}" data-form data-ref-prefix="SAT" class="space-y-6 rounded-[28px] bg-white p-6 shadow-card md:p-10"><h2 class="text-[24px] font-semibold">Enquête de satisfaction</h2>
          <fieldset data-field><legend class="lbl">Globalement, êtes-vous satisfait(e) d’ACEP Burkina ? <span class="req">*</span></legend><div class="mt-2 grid grid-cols-5 gap-2">{note}</div></fieldset>
          <div class="grid gap-5 md:grid-cols-2">{agence_select(s, req=False)}{select(s,'recommande','Recommanderiez-vous ACEP ?',[('oui','Oui'),('peut-etre','Peut-être'),('non','Non')])}{textarea(s,'suggestion','Vos suggestions',req=False,span='md:col-span-2')}</div>
          {captcha_consent(s, 'améliorer nos services (conservation : 12 mois)')}{submit('Envoyer mon avis')}</form>
        {success(s, 'Merci pour votre avis', 'Vos réponses nous aident à améliorer nos services.')}
      </div>
    </div>
    <aside class="space-y-5 lg:sticky lg:top-28 lg:self-start">
      <div class="rounded-3xl bg-brand p-6 text-white"><p class="text-[16px] font-semibold">Siège</p><p class="mt-2 text-[13px] text-white/85">{CONTACT['siege']}</p><p class="mt-3 text-[13px] text-white/85">{CONTACT['horaires']}</p><a href="agences.html" class="mt-4 inline-flex items-center gap-2 text-[13px] font-semibold text-mint">Toutes nos agences {ico('arrow-right')}</a></div>
      <div class="rounded-3xl bg-white p-6 shadow-card"><p class="text-[15px] font-semibold">Suivre une demande de crédit ?</p><p class="mt-2 text-[13px] text-muted">Téléchargez l’application ACEPBF Mobile.</p>{APP_BTN}</div>
      <div class="rounded-3xl bg-white p-6 shadow-card"><p class="text-[15px] font-semibold">Réponse rapide</p><p class="mt-2 text-[13px] text-muted">Consultez la <a href="faq.html" class="font-semibold text-brand underline">FAQ</a> ou ouvrez l’assistant en bas de l’écran.</p></div>
    </aside>
  </div>
</div></section>'''

# ================================================================= MENTIONS LÉGALES
def legal(prop):
    sec = lambda i, t, b: f'<section id="{i}" class="scroll-mt-28 border-t border-black/5 py-10"><h2 class="text-[24px] font-semibold">{t}</h2><div class="mt-4 space-y-3 text-[15px] leading-relaxed text-muted">{b}</div></section>'
    dur = ''.join(f'<tr class="border-t border-black/5"><td class="py-3 pr-4">{a}</td><td class="py-3">{b}</td></tr>' for a, b in [('Demandes de crédit et d’ouverture de compte', '24 mois après le dernier contact'), ('Contacts et enquêtes de satisfaction', '12 mois'), ('Candidatures', '24 mois après le dépôt'), ('Réclamations', 'Durée réglementaire, à préciser par la conformité'), ('Mesure d’audience', '14 mois')])
    return f'''<div class="bg-cream"><div class="wrap max-w-[860px] py-12">{crumbs([(None, 'Mentions légales')])}<h1 class="mt-6 text-[36px] font-semibold md:text-[48px]">Mentions légales & confidentialité</h1><p class="mt-3 text-[14px] text-muted">Textes à fournir et valider par le référent conformité d’ACEP (CDC §5.10).</p></div></div>
<div class="wrap max-w-[860px] pb-20">{sec('mentions', 'Mentions légales', f'<p>Éditeur : ACEP Burkina SA, institution de microfinance. Siège : {CONTACT["siege"]}. Tél. : {CONTACT["tel"]}. [RCCM, IFU, agrément, capital social, directeur de publication à compléter.]</p><p>Hébergement : [hébergeur, adresse].</p>')}
{sec('confidentialite', 'Politique de confidentialité', '<p>Les données collectées par les formulaires sont utilisées uniquement pour traiter vos demandes, conformément à la réglementation nationale, au cadre UEMOA et au RGPD pour les visiteurs concernés. Vous disposez d’un droit d’accès, de rectification et d’opposition : [procédure et contact à préciser].</p><table class="mt-4 w-full text-left text-[14px]"><caption class="sr-only">Durées de conservation</caption><thead><tr><th class="pb-2 font-semibold text-ink">Données</th><th class="pb-2 font-semibold text-ink">Durée proposée</th></tr></thead><tbody>' + dur + '</tbody></table>')}
{sec('cookies', 'Cookies', '<p>Les traceurs de mesure d’audience ne sont déposés qu’après votre consentement. [Bandeau de consentement à intégrer.]</p>')}
{sec('cgu', 'Conditions d’utilisation', '<p>Les résultats des simulateurs sont des estimations non contractuelles. [Conditions à compléter.]</p>')}</div>'''
