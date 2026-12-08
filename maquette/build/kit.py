# -*- coding: utf-8 -*-
"""Composants partagés : <head>, en-tête, pied de page, actions rapides, chatbot, héros (3 variantes), éléments d'interface."""
from html import escape as e
from data import CONTACT, CATEGORIES, PROFILS

A = 'assets/'
IMG = 'img/'
PROPS = {'a': ('A', 'Institutionnelle'), 'b': ('B', 'Parcours guidé'), 'c': ('C', 'Système graphique')}

def ico(name, cls=''):
    return f'<i class="ico {cls}" data-icon="{name}"></i>'

def head(title, desc, leaflet=False):
    lf = ('<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="" />\n'
          '  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin="" defer></script>') if leaflet else ''
    return f'''<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>{e(title)}</title>
  <meta name="description" content="{e(desc)}" />
  <meta name="theme-color" content="#02564A" />
  <link rel="icon" href="{IMG}logo-acep.png" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="{A}tw-config.js"></script>
  <link rel="stylesheet" href="{A}acep.css" />
  {lf}
  <script type="application/ld+json">{{"@context":"https://schema.org","@type":"FinancialService","name":"ACEP Burkina","slogan":"La réussite à portée de main","telephone":"{CONTACT['tel']}","email":"{CONTACT['email']}","address":{{"@type":"PostalAddress","addressLocality":"Ouagadougou","addressCountry":"BF"}},"openingHours":"Mo-Fr 07:30-16:00"}}</script>
</head>'''

def review_bar(prop, page):
    links = ''.join(
        f'<a href="../proposition-{k}/{page}" class="rounded-full px-3 py-1 {"bg-mint text-anthracite font-semibold" if k == prop else "text-white/80 hover:text-white"}" '
        f'{"aria-current=\"page\"" if k == prop else ""}>{v[0]} · {v[1]}</a>' for k, v in PROPS.items())
    return f'''<div class="review-bar bg-anthracite text-[11px] text-white">
  <div class="wrap flex flex-wrap items-center justify-between gap-2 py-1.5">
    <a href="../index.html" class="font-medium text-white/80 hover:text-white">← Maquettes ACEP · comparer les propositions</a>
    <nav aria-label="Propositions de maquette" class="flex flex-wrap gap-1">{links}</nav>
  </div>
</div>'''

NAV = [('qui-sommes-nous.html', 'nav.about', 'Qui sommes-nous'), ('produits.html', 'nav.products', 'Produits & services'),
       ('simulateurs.html', 'nav.sim', 'Simulateurs'), ('agences.html', 'nav.agencies', 'Agences'),
       ('actualites.html', 'nav.news', 'Actualités')]

def header(active):
    cats = ''.join(f'<li><a href="produits.html#{k}" class="flex items-start gap-3 rounded-xl px-3 py-2.5 hover:bg-mint-soft"><span><span class="block text-[13px] font-semibold text-ink">{e(n)}</span><span class="block text-[11px] text-muted">{e(d)}</span></span></a></li>' for k, n, d in CATEGORIES)
    profs = ''.join(f'<li><a href="produits.html#profil-{k}" class="block rounded-xl px-3 py-2 text-[13px] hover:bg-mint-soft">Je suis <strong class="font-semibold">{e(n)}</strong></a></li>' for k, n, _ in PROFILS)
    items = ''
    for href, key, label in NAV:
        on = href == active
        cls = 'bg-white text-brand font-semibold shadow-sm' if on else 'hover:bg-white'
        cur = ' aria-current="page"' if on else ''
        if href == 'produits.html':
            items += f'''<li class="dd relative"><a href="produits.html" class="flex items-center gap-1 whitespace-nowrap rounded-full px-3 py-2 {cls}"{cur}><span data-i18n="{key}">{label}</span>{ico("chevron-down","text-[12px]")}</a>
          <div class="dd-menu absolute left-0 top-full z-50 pt-2"><div class="grid w-[560px] grid-cols-[1.4fr_1fr] gap-2 rounded-2xl bg-white p-3 shadow-pop">
            <ul>{cats}</ul><div class="rounded-xl bg-mint-soft p-2"><p class="eyebrow px-3 pb-1 pt-2 text-brand">Par profil</p><ul>{profs}</ul>
            <a href="documents.html" class="mt-2 flex items-center gap-2 rounded-xl px-3 py-2 text-[12px] font-semibold text-brand hover:bg-white">{ico("download")}Fiches & documents</a></div></div></div></li>'''
        else:
            items += f'<li><a href="{href}" class="block whitespace-nowrap rounded-full px-3 py-2 {cls}"{cur} data-i18n="{key}">{label}</a></li>'
    mob = ''.join(f'<a href="{h}" class="flex items-center justify-between border-b border-black/5 py-3.5 text-[16px] font-medium {"text-brand" if h == active else ""}"><span data-i18n="{k}">{l}</span>{ico("chevron-right","text-muted")}</a>' for h, k, l in NAV)
    return f'''<a href="#main" class="skip">Aller au contenu</a>
<div class="hidden bg-brand text-[12px] text-white/90 lg:block">
  <div class="wrap flex h-9 items-center justify-between">
    <ul class="flex items-center gap-5">
      <li class="flex items-center gap-1.5">{ico("clock")}<span data-i18n="top.hours">{CONTACT["horaires_court"]}</span></li>
      <li><a href="{CONTACT["tel_href"]}" class="flex items-center gap-1.5 hover:text-mint">{ico("phone")}{CONTACT["tel"]}</a></li>
      <li><a href="{CONTACT["wa_href"]}" target="_blank" rel="noopener" class="flex items-center gap-1.5 hover:text-mint">{ico("message-circle")}WhatsApp {CONTACT["mobile"]}</a></li>
    </ul>
    <ul class="flex items-center gap-5">
      <li><a href="carrieres.html" class="hover:text-mint" data-i18n="nav.careers">Carrières</a></li>
      <li><a href="faq.html" class="hover:text-mint" data-i18n="nav.faq">FAQ</a></li>
      <li><a href="documents.html" class="hover:text-mint" data-i18n="nav.docs">Documents</a></li>
      <li><a href="contact.html" class="hover:text-mint" data-i18n="nav.contact">Contact</a></li>
      <li class="flex items-center gap-1" aria-label="Langue">{ico("globe")}<button type="button" data-lang="fr" class="px-1">FR</button><span aria-hidden="true">|</span><button type="button" data-lang="en" class="px-1">EN</button></li>
    </ul>
  </div>
</div>
<header id="siteHeader" class="sticky top-0 z-40 bg-white/95 backdrop-blur transition-shadow">
  <div class="wrap flex h-[76px] items-center justify-between gap-4">
    <a href="index.html" class="shrink-0" aria-label="ACEP Burkina — accueil"><img src="{IMG}logo-acep.png" alt="ACEP — La réussite à portée de main" width="146" height="55" class="h-[46px] w-auto"></a>
    <nav class="hidden xl:block" aria-label="Navigation principale"><ul class="flex items-center gap-0.5 rounded-full bg-mint-soft p-1.5 text-[13px] font-medium">{items}</ul></nav>
    <div class="hidden items-center gap-2 lg:flex">
      <a href="demande.html?type=compte" class="whitespace-nowrap rounded-full border border-brand px-4 py-2.5 text-[13px] font-semibold text-brand transition hover:bg-brand hover:text-white" data-i18n="cta.client">Devenir client</a>
      <a href="demande.html" class="group flex items-center gap-2 whitespace-nowrap rounded-full bg-brand px-4 py-2.5 text-[13px] font-semibold text-white transition hover:bg-brand-deep"><span data-i18n="cta.credit">Demander un crédit</span>{ico("arrow-right","transition-transform group-hover:translate-x-0.5")}</a>
    </div>
    <button id="menuBtn" type="button" class="grid h-11 w-11 place-items-center rounded-full bg-mint-soft text-xl text-brand xl:hidden" aria-label="Menu" aria-expanded="false" aria-controls="mobileMenu">{ico("menu")}</button>
  </div>
  <div id="mobileMenu" hidden class="fixed inset-x-0 bottom-0 top-[76px] z-40 overflow-y-auto bg-white xl:hidden">
    <nav class="wrap py-4" aria-label="Navigation mobile">{mob}
      <div class="mt-5 grid gap-2"><a href="demande.html" class="rounded-full bg-brand py-3.5 text-center text-[14px] font-semibold text-white" data-i18n="cta.credit">Demander un crédit</a><a href="demande.html?type=compte" class="rounded-full border border-brand py-3.5 text-center text-[14px] font-semibold text-brand" data-i18n="cta.client">Devenir client</a></div>
      <div class="mt-5 grid grid-cols-2 gap-2 text-center text-[12px] font-medium sm:grid-cols-4"><a href="carrieres.html" class="rounded-xl bg-cream py-3">Carrières</a><a href="faq.html" class="rounded-xl bg-cream py-3">FAQ</a><a href="documents.html" class="rounded-xl bg-cream py-3">Documents</a><a href="contact.html" class="rounded-xl bg-cream py-3">Contact</a></div>
      <p class="mt-5 flex items-center gap-2 text-[13px]">{ico("globe","text-brand")}<button type="button" data-lang="fr">Français</button> · <button type="button" data-lang="en">English</button></p>
      <p data-lang-note hidden class="mt-2 text-[12px] text-muted" data-i18n="lang.note">Version anglaise : interface prête, contenus à fournir par ACEP.</p>
    </nav>
  </div>
</header>'''

ACTIONS = [('simulateurs.html', 'calculator', 'act.sim', 'Simuler'), ('agences.html', 'map-pin', 'act.agency', 'Agence'),
           ('contact.html', 'message-square', 'act.contact', 'Contacter'), ('demande.html', 'file-text', 'act.request', 'Demande'),
           ('contact.html#reclamation', 'alert-circle', 'act.claim', 'Réclamer')]

def quick_actions():
    dock = ''.join(f'<li><a href="{h}" class="group flex items-center gap-3 rounded-full py-2.5 pl-3 pr-3 text-white transition hover:bg-white/10"><span class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-[17px] group-hover:bg-mint group-hover:text-brand-deep">{ico(i)}</span><span class="pr-2 text-[13px] font-medium" data-i18n="{k}">{l}</span></a></li>' for h, i, k, l in ACTIONS)
    mob = ''.join(f'<li><a href="{h}" class="flex flex-col items-center gap-1 py-2 text-[10px] font-medium text-brand">{ico(i,"text-[20px]")}<span data-i18n="{k}">{l}</span></a></li>' for h, i, k, l in ACTIONS)
    return f'''<aside id="dock" aria-label="Actions rapides" class="fixed bottom-6 left-6 z-30 hidden lg:block">
  <details class="group rounded-[28px] bg-brand-deep shadow-pop open:pb-2">
    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full bg-brand px-5 py-3.5 text-[13px] font-semibold text-white shadow-pop hover:bg-brand-deep [&::-webkit-details-marker]:hidden">{ico("plus","transition-transform group-open:rotate-45")}<span data-i18n="act.title">Actions rapides</span></summary>
    <ul class="px-2 pt-2">{dock}</ul>
  </details>
</aside>
<nav id="mobile-actions" aria-label="Actions rapides" class="fixed inset-x-0 bottom-0 z-30 border-t border-black/5 bg-white/95 shadow-[0_-8px_24px_rgba(2,86,74,.08)] backdrop-blur lg:hidden">
  <ul class="grid grid-cols-5">{mob}</ul>
</nav>
<div id="chatbot" class="fixed bottom-[88px] right-4 z-40 lg:bottom-6 lg:right-6">
  <div id="chatPanel" hidden role="dialog" aria-label="Assistant ACEP" class="mb-3 flex h-[460px] max-h-[70vh] w-[340px] max-w-[calc(100vw-32px)] flex-col overflow-hidden rounded-3xl bg-white shadow-pop">
    <div class="flex items-center justify-between bg-brand px-4 py-3 text-white"><p class="flex items-center gap-2 text-[14px] font-semibold">{ico("bot")}<span data-i18n="chat.title">Assistant ACEP</span></p><button id="chatClose" type="button" class="grid h-9 w-9 place-items-center rounded-full hover:bg-white/10" aria-label="Fermer">{ico("x")}</button></div>
    <div id="chatLog" class="flex-1 space-y-2 overflow-y-auto p-4" aria-live="polite"></div>
    <form id="chatForm" class="flex gap-2 border-t border-black/5 p-3"><label class="sr-only" for="chatIn">Votre question</label><input id="chatIn" class="fld !mt-0 !min-h-[42px] !py-2 text-[13px]" placeholder="Votre question…" autocomplete="off"><button class="grid h-[42px] w-[42px] shrink-0 place-items-center rounded-full bg-brand text-white" aria-label="Envoyer">{ico("send")}</button></form>
    <p class="px-4 pb-3 text-[10px] text-muted">Réponses indicatives issues de la FAQ. Pour votre dossier, un conseiller vous répond.</p>
  </div>
  <button id="chatBtn" type="button" aria-expanded="false" aria-controls="chatPanel" class="ml-auto grid h-14 w-14 place-items-center rounded-full bg-mint text-[24px] text-brand-deep shadow-pop transition hover:scale-105" aria-label="Ouvrir l’assistant ACEP">{ico("message-circle")}</button>
</div>'''

def footer():
    col = lambda t, ls: f'<nav aria-label="{t}"><p class="eyebrow text-mint">{t}</p><ul class="mt-4 space-y-2.5 text-[13px] text-white/80">' + ''.join(f'<li><a href="{h}" class="hover:text-white">{l}</a></li>' for h, l in ls) + '</ul></nav>'
    return f'''<footer class="bg-brand-deep text-white">
  <div class="wrap pb-8 pt-16">
    <div class="grid gap-10 md:grid-cols-2 lg:grid-cols-[1.4fr_1fr_1fr_1fr_1fr]">
      <div>
        <img src="{IMG}logo-acep-blanc.png" alt="ACEP — La réussite à portée de main" width="146" height="55" class="h-[48px] w-auto">
        <p class="mt-5 max-w-[300px] text-[12px] leading-relaxed text-white/80">Siège : {CONTACT["siege"]}.<br>{CONTACT["horaires"]}.</p>
        <p class="mt-4 text-[13px] font-semibold"><a href="{CONTACT["tel_href"]}" class="hover:text-mint">{CONTACT["tel"]}</a> · <a href="{CONTACT["wa_href"]}" class="hover:text-mint">{CONTACT["mobile"]}</a></p>
        <p class="mt-2 text-[13px] font-semibold"><a href="mailto:{CONTACT["email"]}" class="hover:text-mint">{CONTACT["email"]}</a></p>
        <div class="mt-5 flex gap-2" aria-label="Réseaux sociaux">
          <a href="{CONTACT["facebook"]}" target="_blank" rel="noopener" aria-label="Facebook (nouvel onglet)" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 hover:bg-mint hover:text-brand-deep">{ico("facebook")}</a>
          <a href="{CONTACT["wa_href"]}" target="_blank" rel="noopener" aria-label="WhatsApp (nouvel onglet)" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 hover:bg-mint hover:text-brand-deep">{ico("message-circle")}</a>
          <a href="{CONTACT["linkedin"]}" target="_blank" rel="noopener" aria-label="LinkedIn (nouvel onglet, lien à fournir)" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 hover:bg-mint hover:text-brand-deep">{ico("linkedin")}</a>
        </div>
      </div>
      {col("ACEP", [("qui-sommes-nous.html", "Qui sommes-nous"), ("qui-sommes-nous.html#valeurs", "Mission & valeurs"), ("qui-sommes-nous.html#gouvernance", "Gouvernance"), ("actualites.html", "Actualités"), ("carrieres.html", "Carrières")])}
      {col("Produits", [("produits.html#credit", "Crédit"), ("produits.html#epargne", "Épargne"), ("produits.html#signature", "Cautions & garanties"), ("produits.html#digital", "Solutions digitales"), ("simulateurs.html", "Simulateurs")])}
      {col("Entrer en relation", [("demande.html", "Demande de crédit"), ("demande.html?type=compte", "Ouverture de compte"), ("contact.html", "Contact"), ("contact.html#reclamation", "Réclamation"), ("contact.html#satisfaction", "Enquête de satisfaction")])}
      <div>
        <p class="eyebrow text-mint" data-i18n="footer.app">Suivez votre demande avec ACEPBF Mobile</p>
        <div class="mt-4 grid gap-2">
          <a href="{CONTACT["app"]}" class="flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-2.5 hover:bg-white/15">{ico("smartphone","text-[22px] text-mint")}<span class="text-[11px] leading-tight text-white/80">Télécharger sur<br><strong class="text-[14px] text-white">Google Play</strong></span></a>
          <a href="{CONTACT["app"]}" class="flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-2.5 hover:bg-white/15">{ico("smartphone","text-[22px] text-mint")}<span class="text-[11px] leading-tight text-white/80">Télécharger sur<br><strong class="text-[14px] text-white">App Store</strong></span></a>
        </div>
      </div>
    </div>
    <div class="mt-12 flex flex-col gap-3 border-t border-white/15 pt-6 text-[11px] text-white/70 md:flex-row md:items-center md:justify-between">
      <p>© 2026 ACEP Burkina SA · <a href="mentions-legales.html" class="hover:text-white" data-i18n="footer.legal">Mentions légales</a> · <a href="mentions-legales.html#confidentialite" class="hover:text-white" data-i18n="footer.privacy">Politique de confidentialité</a> · <a href="mentions-legales.html#cgu" class="hover:text-white" data-i18n="footer.terms">Conditions d’utilisation</a></p>
      <p class="flex items-center gap-2">{ico("globe")}<button type="button" data-lang="fr">FR</button>|<button type="button" data-lang="en">EN</button></p>
    </div>
  </div>
</footer>'''

def page(prop, fname, title, desc, active, body, leaflet=False, extra_js=''):
    return (head(f'{title} — ACEP Burkina', desc, leaflet) + '\n<body class="bg-white font-sans text-ink">\n' +
            review_bar(prop, fname) + '\n' + header(active) + f'\n<main id="main">\n{body}\n</main>\n' + footer() + '\n' + quick_actions() +
            f'\n<script src="{A}data.js"></script>\n<script src="{A}acep.js"></script>\n' + (extra_js or '') + '</body>\n</html>\n')

# ---------------------------------------------------------------- éléments
def crumbs(items, dark=False):
    c = 'text-white/75' if dark else 'text-muted'; s = 'text-white' if dark else 'text-ink'
    out = [f'<a href="index.html" class="hover:underline">Accueil</a>'] + [f'<a href="{h}" class="hover:underline">{e(l)}</a>' if h else f'<span class="font-medium {s}" aria-current="page">{e(l)}</span>' for h, l in items]
    return f'<nav aria-label="Fil d’Ariane" class="text-[12px] {c}">' + ' <span aria-hidden="true">/</span> '.join(out) + '</nav>'

def btn(href, label, kind='primary', icon='arrow-right', extra=''):
    k = {'primary': 'bg-brand text-white hover:bg-brand-deep', 'mint': 'bg-mint text-brand-deep hover:bg-mint-hover',
         'soft': 'bg-mint-soft text-brand hover:bg-mint/40', 'outline': 'border border-brand text-brand hover:bg-brand hover:text-white',
         'ghost-dark': 'border border-white/40 text-white hover:bg-white hover:text-brand', 'white': 'bg-white text-brand hover:bg-mint-soft'}[kind]
    ic = ico(icon, 'transition-transform group-hover:translate-x-0.5') if icon else ''
    return f'<a href="{href}" class="group inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full px-6 text-[14px] font-semibold transition hover:-translate-y-0.5 {k} {extra}">{e(label)}{ic}</a>'

def sec_head(eyebrow, title, sub='', center=False, dark=False, h='h2'):
    a = 'text-center mx-auto' if center else ''
    ec = 'text-mint' if dark else 'text-brand'; tc = 'text-white' if dark else 'text-ink'; sc = 'text-white/80' if dark else 'text-muted'
    sub_html = f'<p class="mt-3 max-w-[640px] text-[15px] leading-relaxed {sc} {"mx-auto" if center else ""}">{sub}</p>' if sub else ''
    return f'<div class="{a} max-w-[760px]"><p class="eyebrow {ec}">{e(eyebrow)}</p><{h} class="mt-2 text-[26px] font-semibold leading-[1.12] tracking-[-.02em] md:text-[36px] {tc}">{title}</{h}>{sub_html}</div>'

def pills(dark=False):
    return f'<span class="pills {"on-dark" if dark else ""}" aria-hidden="true"><i></i><i></i></span>'

# ---------------------------------------------------------------- héros : une variante par proposition
def hero(prop, eyebrow, title, sub, img, crumb, ctas='', stats=None):
    if prop == 'a':   # bandeau photo plein, voile vert
        return f'''<section class="relative isolate overflow-hidden bg-brand text-white">
  <img src="{IMG}{img}" alt="" class="absolute inset-0 -z-10 h-full w-full object-cover opacity-35">
  <div class="absolute inset-0 -z-10 bg-gradient-to-r from-brand via-brand/90 to-brand/40"></div>
  <div class="wrap py-8 md:py-12">{crumbs(crumb, True)}
    <p class="eyebrow mt-5 text-mint">{e(eyebrow)}</p>
    <h1 class="mt-2 max-w-[760px] text-[32px] font-semibold leading-[1.08] tracking-[-.02em] md:text-[46px]">{title}</h1>
    <p class="mt-3 max-w-[620px] text-[15px] leading-relaxed text-white/85 md:text-[17px]">{sub}</p>
    {f'<div class="mt-6 flex flex-wrap gap-3">{ctas}</div>' if ctas else ''}
  </div>
</section>'''
    if prop == 'b':   # scindé, photo dans une pilule
        return f'''<section class="relative overflow-hidden bg-white">
  <div class="wrap grid items-center gap-10 py-10 md:py-14 lg:grid-cols-[1.1fr_.9fr]">
    <div>{crumbs(crumb)}
      <p class="eyebrow mt-8 text-brand">{e(eyebrow)}</p>
      <h1 class="mt-3 text-[36px] font-semibold leading-[1.08] tracking-[-.02em] text-ink md:text-[54px]">{title}</h1>
      <p class="mt-5 max-w-[560px] text-[16px] leading-relaxed text-muted md:text-[18px]">{sub}</p>
      {f'<div class="mt-8 flex flex-wrap gap-3">{ctas}</div>' if ctas else ''}
    </div>
    <div class="relative mx-auto w-full max-w-[520px]">
      <span class="pill-deco -left-6 top-6 h-14 w-40 bg-mint/70" aria-hidden="true"></span>
      <span class="pill-deco -right-4 bottom-8 h-14 w-28 bg-brand" aria-hidden="true"></span>
      <div class="relative aspect-[5/4] overflow-hidden rounded-[999px_999px_999px_120px] bg-mint-soft"><img src="{IMG}{img}" alt="" class="h-full w-full object-cover"></div>
    </div>
  </div>
</section>'''
    st = ''
    if stats:
        st = '<ul class="mt-10 flex flex-wrap gap-4">' + ''.join(f'<li class="grid h-[120px] w-[120px] place-items-center rounded-full bg-mint text-center text-brand-deep md:h-[136px] md:w-[136px]"><span><strong class="block text-[24px] font-semibold leading-none md:text-[28px]">{e(v)}</strong><span class="mt-1 block px-3 text-[10px] font-medium leading-tight">{e(l)}</span></span></li>' for v, l in stats) + '</ul>'
    return f'''<section class="relative overflow-hidden bg-brand text-white">
  <span class="pill-deco hero-pill -right-10 top-10 h-16 w-72 bg-mint" aria-hidden="true"></span><span class="pill-deco hero-pill right-64 top-10 h-16 w-16 bg-white/15" aria-hidden="true"></span>
  <span class="pill-deco hero-pill -right-24 top-32 h-16 w-96 bg-white/10" aria-hidden="true"></span><span class="pill-deco hero-pill right-[300px] top-32 h-16 w-28 bg-mint/80" aria-hidden="true"></span>
  <div class="wrap relative py-14 md:py-20">{crumbs(crumb, True)}
    <p class="eyebrow mt-8 text-mint">{e(eyebrow)}</p>
    <h1 class="mt-3 max-w-[720px] text-[36px] font-semibold leading-[1.08] tracking-[-.02em] md:text-[56px]">{title}</h1>
    <p class="mt-5 max-w-[600px] text-[16px] leading-relaxed text-white/85 md:text-[18px]">{sub}</p>
    {f'<div class="mt-8 flex flex-wrap gap-3">{ctas}</div>' if ctas else ''}{st}
  </div>
</section>'''
