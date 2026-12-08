# -*- coding: utf-8 -*-
"""Gabarit commun à toutes les pages : <head>, en-tête minimaliste, pied de page, barre d'actions mobile,
tiroir « Être rappelé », assistant. Toute page passe par page() : une seule source pour l'en-tête et le pied."""
import re
from html import escape as e
from kit import ico, IMG, A
from data import CONTACT, AGENCES, VILLES

# ------------------------------------------------------------------ navigation (6 entrées)
MENU = [
    ('credits.html', 'nav.credit', 'Crédit', [
        ('credit-tpe.html', 'store', 'Crédit TPE', 'Dès 100 000 F'),
        ('credits.html#tpe-plus', 'trending-up', 'Crédit TPE Plus', 'Dès 15 000 000 F'),
        ('credits.html#pme', 'building', 'Crédit PME', 'Jusqu’à 100 M F'),
        ('credits.html#cautions', 'pen-line', 'Cautions et garanties', 'Marchés publics et privés'),
        ('credits.html#simulateur', 'calculator', 'Simuler mon crédit', 'Résultat immédiat')]),
    ('epargne.html', 'nav.savings', 'Épargne', [
        ('epargne.html#dat', 'coins', 'Dépôt à terme', 'Jusqu’à 8 % l’an'),
        ('epargne.html#mbeog-neere', 'graduation-cap', 'Épargne Éducation', '4 % · dès 5 000 F'),
        ('epargne.html#mroogo', 'home', 'Épargne Logement', '4 % · dès 10 000 F'),
        ('epargne.html#djigui', 'target', 'Épargne Projet', '3,5 % · 6 mois'),
        ('epargne.html#simulateur', 'calculator', 'Simuler mon épargne', 'Résultat immédiat')]),
    ('services.html', 'nav.services', 'Services', [
        ('services.html#mobile', 'smartphone', 'ACEPBF Mobile', 'Votre compte dans le téléphone'),
        ('services.html#sms', 'bell', 'SMS Banking', 'Alerte à chaque opération'),
        ('services.html#mobile-money', 'wallet', 'Mobile Money', 'Rembourser et épargner'),
        ('services.html#accompagnement', 'users', 'Accompagnement', 'Formations et conseils'),
        ('services.html#attestations', 'file-text', 'Attestations', 'Documents en agence')]),
    ('a-propos.html', 'nav.about', 'Qui sommes-nous', None),
    ('agences.html', 'nav.agencies', 'Agences', None),
    ('actualites.html', 'nav.news', 'Actualités', None),
]

def head(title, desc, leaflet=False, extra_css=''):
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
  <link rel="stylesheet" href="{A}site.css" />
  {lf}{extra_css}
</head>'''

def header(active):
    desk, mob = '', ''
    for href, key, label, sub in MENU:
        on = href == active
        cls = 'text-brand font-semibold after:absolute after:inset-x-3 after:-bottom-[2px] after:h-[3px] after:rounded-full after:bg-mint' if on else 'text-ink hover:text-brand'
        cur = ' aria-current="page"' if on else ''
        if sub:
            items = ''.join(f'<li><a href="{h}" class="flex items-center gap-3 rounded-2xl p-2.5 hover:bg-mint-soft"><span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-mint-soft text-[20px] text-brand">{ico(i)}</span><span><span class="block text-[14px] font-semibold text-ink">{e(t)}</span><span class="block text-[12px] text-muted">{e(d)}</span></span></a></li>' for h, i, t, d in sub)
            desk += f'''<li class="dd relative"><a href="{href}" class="relative flex items-center gap-1 whitespace-nowrap px-3 py-2 {cls}"{cur} aria-haspopup="true"><span data-i18n="{key}">{label}</span>{ico("chevron-down", "text-[12px] opacity-60")}</a>
<div class="dd-menu absolute left-1/2 top-full z-50 -translate-x-1/2 pt-3"><ul class="w-[320px] rounded-3xl bg-white p-2 shadow-pop">{items}</ul></div></li>'''
            msub = ''.join(f'<a href="{h}" class="flex items-center gap-3 py-2.5 pl-2 text-[15px]"><span class="grid h-10 w-10 place-items-center rounded-xl bg-mint-soft text-[18px] text-brand">{ico(i)}</span>{e(t)}</a>' for h, i, t, _ in sub)
            mob += f'''<div data-acc data-open="false" class="border-b border-black/5"><button type="button" class="acc-btn flex w-full items-center justify-between py-4 text-[17px] font-semibold" aria-expanded="false"><span data-i18n="{key}">{label}</span>{ico("chevron-down", "acc-chev text-brand transition-transform")}</button><div class="acc-panel"><div><div class="pb-3">{msub}<a href="{href}" class="mt-1 block py-2 pl-2 text-[14px] font-semibold text-brand">Tout voir →</a></div></div></div></div>'''
        else:
            desk += f'<li><a href="{href}" class="relative block whitespace-nowrap px-3 py-2 {cls}"{cur} data-i18n="{key}">{label}</a></li>'
            mob += f'<a href="{href}" class="flex items-center justify-between border-b border-black/5 py-4 text-[17px] font-semibold"><span data-i18n="{key}">{label}</span>{ico("chevron-right", "text-muted")}</a>'
    lang = '<div class="flex items-center rounded-full border border-black/10 p-0.5 text-[12px]" role="group" aria-label="Langue"><button type="button" data-lang="fr" class="rounded-full px-2.5 py-1.5">FR</button><button type="button" data-lang="en" class="rounded-full px-2.5 py-1.5">EN</button></div>'
    return f'''<a href="#main" class="skip">Aller au contenu</a>
<header id="siteHeader" class="sticky top-0 z-40 bg-white/95 backdrop-blur transition-shadow">
  <div class="wrap flex h-[72px] items-center justify-between gap-4">
    <a href="index.html" class="shrink-0" aria-label="ACEP Burkina — accueil"><img src="{IMG}logo-acep.png" alt="ACEP — La réussite à portée de main" width="146" height="55" class="h-[44px] w-auto"></a>
    <nav class="hidden lg:block" aria-label="Navigation principale"><ul class="flex items-center text-[14px] font-medium">{desk}</ul></nav>
    <div class="flex items-center gap-2">
      <a href="demande.html#suivi" class="group relative grid h-11 w-11 place-items-center rounded-full text-[20px] text-brand hover:bg-mint-soft" aria-label="Suivre ma demande">{ico("file-search")}<span class="pointer-events-none absolute top-full mt-1 hidden whitespace-nowrap rounded-lg bg-anthracite px-2 py-1 text-[11px] text-white group-hover:block" data-i18n="act.track">Suivre ma demande</span></a>
      <div class="hidden sm:block">{lang}</div>
      <button type="button" data-callback class="hidden items-center gap-2 whitespace-nowrap rounded-full bg-brand px-5 py-3 text-[14px] font-semibold text-white transition hover:bg-brand-deep lg:inline-flex">{ico("phone-incoming")}<span data-i18n="cta.callback">Être rappelé</span></button>
      <button id="menuBtn" type="button" class="grid h-11 w-11 place-items-center rounded-full bg-mint-soft text-xl text-brand lg:hidden" aria-label="Menu" aria-expanded="false" aria-controls="mobileMenu">{ico("menu")}</button>
    </div>
  </div>
</header>
  <div id="mobileMenu" hidden class="fixed inset-x-0 bottom-0 top-[72px] z-40 overflow-y-auto bg-white lg:hidden">
    <nav class="wrap pb-28 pt-2" aria-label="Navigation mobile">{mob}
      <div class="mt-5 flex items-center justify-between"><a href="demande.html#suivi" class="flex items-center gap-2 text-[15px] font-semibold text-brand">{ico("file-search")}<span data-i18n="act.track">Suivre ma demande</span></a>{lang}</div>
      <p data-lang-note hidden class="mt-3 text-[12px] text-muted" data-i18n="lang.note">Version anglaise : interface prête, contenus à fournir par ACEP.</p>
    </nav>
  </div>'''

def footer():
    col = lambda t, ls: f'<nav aria-label="{t}"><p class="eyebrow text-mint">{t}</p><ul class="mt-3 space-y-2 text-[13px] text-white/85">' + ''.join(f'<li><a href="{h}" class="inline-flex items-center gap-2 hover:text-white">{ico(i, "text-mint") if i else ""}{l}</a></li>' for h, l, i in ls) + '</ul></nav>'
    return f'''<footer class="bg-brand-deep text-white">
  <div class="wrap pb-6 pt-10">
    <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr_1.1fr]">
      <div>
        <img src="{IMG}logo-acep-blanc.png" alt="ACEP — La réussite à portée de main" width="146" height="55" class="h-[44px] w-auto">
        <ul class="mt-5 space-y-2.5 text-[14px]">
          <li><a href="{CONTACT["tel_href"]}" class="flex items-center gap-3 font-semibold hover:text-mint"><span class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-mint">{ico("phone")}</span>{CONTACT["tel"]}</a></li>
          <li><a href="{CONTACT["wa_href"]}" target="_blank" rel="noopener" class="flex items-center gap-3 font-semibold hover:text-mint"><span class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-mint">{ico("message-circle")}</span>WhatsApp {CONTACT["mobile"]}</a></li>
          <li class="flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-mint">{ico("clock")}</span><span data-i18n="top.hours">{CONTACT["horaires_court"]}</span></li>
          <li class="flex items-start gap-3 text-[12px] text-white/80"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white/10 text-mint">{ico("map-pin")}</span><span class="pt-1">Siège : {CONTACT["siege"]}</span></li>
        </ul>
      </div>
      {col("Crédit", [("credit-tpe.html", "Crédit TPE", ""), ("credits.html#pme", "Crédit PME", ""), ("credits.html#cautions", "Cautions et garanties", ""), ("credits.html#simulateur", "Simulateur", "")])}
      {col("Épargne & services", [("epargne.html", "Épargne", ""), ("services.html#mobile", "ACEPBF Mobile", ""), ("services.html#sms", "SMS Banking", ""), ("services.html#accompagnement", "Accompagnement", "")])}
      {col("ACEP", [("a-propos.html", "Qui sommes-nous", ""), ("agences.html", "Agences", ""), ("actualites.html", "Actualités", ""), ("a-propos.html#carrieres", "Carrières", "briefcase"), ("services.html#signaler", "Signaler un problème", "alert-circle"), ("demande.html#suivi", "Suivre ma demande", "file-search")])}
      <div>
        <p class="eyebrow text-mint" data-i18n="footer.app">Suivez votre demande avec ACEPBF Mobile</p>
        <div class="mt-3 grid gap-2">
          <a href="{CONTACT["app"]}" class="flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-2 hover:bg-white/15">{ico("smartphone", "text-[22px] text-mint")}<span class="text-[11px] leading-tight text-white/80">Télécharger sur<br><strong class="text-[14px] text-white">Google Play</strong></span></a>
          <a href="{CONTACT["app"]}" class="flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-2 hover:bg-white/15">{ico("smartphone", "text-[22px] text-mint")}<span class="text-[11px] leading-tight text-white/80">Télécharger sur<br><strong class="text-[14px] text-white">App Store</strong></span></a>
        </div>
        <div class="mt-4 flex gap-2" aria-label="Réseaux sociaux">
          <a href="{CONTACT["facebook"]}" target="_blank" rel="noopener" aria-label="Facebook (nouvel onglet)" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 hover:bg-mint hover:text-brand-deep">{ico("facebook")}</a>
          <a href="{CONTACT["wa_href"]}" target="_blank" rel="noopener" aria-label="WhatsApp (nouvel onglet)" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 hover:bg-mint hover:text-brand-deep">{ico("message-circle")}</a>
          <a href="{CONTACT["linkedin"]}" target="_blank" rel="noopener" aria-label="LinkedIn (nouvel onglet, lien à fournir)" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 hover:bg-mint hover:text-brand-deep">{ico("linkedin")}</a>
        </div>
      </div>
    </div>
    <div class="mt-8 flex flex-col gap-2 border-t border-white/15 pt-5 text-[11px] text-white/70 md:flex-row md:items-center md:justify-between">
      <p>© 2026 ACEP Burkina SA · <a href="a-propos.html#mentions" class="hover:text-white" data-i18n="footer.legal">Mentions légales</a> · <a href="a-propos.html#mentions" class="hover:text-white" data-i18n="footer.privacy">Confidentialité</a></p>
      <p class="flex items-center gap-1">{ico("globe")}<button type="button" data-lang="fr" class="px-1">FR</button>|<button type="button" data-lang="en" class="px-1">EN</button></p>
    </div>
  </div>
</footer>'''

# ------------------------------------------------------------------ formulaire court « Être rappelé »
ACTIVITES = [('commerce', 'store', 'Commerce'), ('artisanat', 'scissors', 'Artisanat'), ('agriculture', 'sprout', 'Agriculture'),
             ('services', 'utensils', 'Services'), ('transport', 'truck', 'Transport'), ('entreprise', 'building', 'Entreprise / PME')]

def callback_form(uid, title=True):
    f = f'cb-{uid}'
    acts = ''.join(f'''<label class="group flex cursor-pointer flex-col items-center gap-1.5 rounded-2xl border-2 border-black/[.08] bg-white p-2.5 text-center text-[12px] font-semibold transition has-[:checked]:border-brand has-[:checked]:bg-mint-soft has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-mint"><input type="radio" name="activite" value="{v}" class="sr-only"{" required" if k == 0 else ""} data-msg="Choisissez votre activité."><span class="grid h-12 w-12 place-items-center rounded-full bg-mint-soft text-[24px] text-brand group-has-[:checked]:bg-brand group-has-[:checked]:text-white">{ico(i)}</span>{e(l)}</label>''' for k, (v, i, l) in enumerate(ACTIVITES))
    ag = ''.join(f'<optgroup label="{e(v)}">' + ''.join(f'<option value="{a["id"]}">{e(a["nom"])}{" (siège)" if a.get("siege") else ""}</option>' for a in AGENCES if a['ville'] == v) + '</optgroup>' for v in VILLES)
    head_ = f'<div class="flex items-center gap-3"><span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand text-[22px] text-white">{ico("phone-incoming")}</span><div><h2 class="text-[22px] font-semibold leading-tight">Être rappelé</h2><p class="text-[13px] text-muted">Un conseiller vous appelle. C’est gratuit.</p></div></div>' if title else ''
    return f'''<form id="{f}" data-form data-ref-prefix="ACEP" data-success="#{f}-ok" class="space-y-4" novalidate>
  {head_}
  <div data-field><label class="lbl" for="{f}-nom">{ico("user", "mr-1 text-brand")}Nom complet <span class="req" aria-hidden="true">*</span></label><input class="fld" id="{f}-nom" name="nom" autocomplete="name" required placeholder="Ex. : Awa Ouédraogo"></div>
  <div data-field><label class="lbl" for="{f}-tel">{ico("phone", "mr-1 text-brand")}Téléphone <span class="req" aria-hidden="true">*</span></label><input class="fld text-[18px] font-semibold tracking-wide" id="{f}-tel" name="telephone" type="tel" inputmode="tel" autocomplete="tel" required placeholder="+226 70 00 00 00"></div>
  <fieldset data-field><legend class="lbl">{ico("briefcase", "mr-1 text-brand")}Votre activité <span class="req" aria-hidden="true">*</span></legend><div class="mt-2 grid grid-cols-3 gap-2">{acts}</div></fieldset>
  <div data-field><label class="lbl" for="{f}-ag">{ico("map-pin", "mr-1 text-brand")}Agence souhaitée <span class="req" aria-hidden="true">*</span></label><select class="fld" id="{f}-ag" name="agence" required><option value="">Choisir une agence…</option>{ag}</select></div>
  <div data-field><label class="lbl" for="{f}-mail">{ico("mail", "mr-1 text-brand")}E-mail <span class="font-normal text-muted">(facultatif)</span></label><input class="fld" id="{f}-mail" name="email" type="email" autocomplete="email" placeholder="nom@domaine.com"></div>
  <div class="absolute -left-[9999px]" aria-hidden="true"><label>Ne pas remplir <input name="site_web" tabindex="-1" autocomplete="off"></label></div>
  <p data-form-alert hidden role="alert" class="rounded-xl bg-[#FEF3F2] px-4 py-3 text-[13px] font-medium text-[#B42318]"></p>
  <button type="submit" class="flex min-h-[56px] w-full items-center justify-center gap-2 rounded-full bg-brand text-[16px] font-semibold text-white hover:bg-brand-deep">{ico("phone-incoming")}Être rappelé</button>
  <p class="text-center text-[11px] text-muted">Vos informations servent uniquement à vous rappeler. <a href="a-propos.html#mentions" class="underline">Confidentialité</a>. Protection anti-spam invisible.</p>
</form>
<div id="{f}-ok" data-success hidden tabindex="-1" class="py-4 text-center" role="status">
  <span class="mx-auto grid h-20 w-20 place-items-center rounded-full bg-mint text-[36px] text-brand-deep">{ico("check")}</span>
  <h2 class="mt-4 text-[24px] font-semibold">C’est noté !</h2>
  <div class="mx-auto mt-4 flex max-w-[340px] items-center gap-3 rounded-2xl bg-mint-soft p-4 text-left"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-brand text-[22px] text-white">{ico("message-square")}</span><p class="text-[15px] font-semibold leading-snug">Vous allez recevoir un SMS avec votre numéro de suivi</p></div>
  <p class="mt-4 text-[13px] text-muted">Numéro de dossier</p>
  <p class="mt-1 inline-block rounded-full border-2 border-dashed border-brand px-5 py-2 text-[22px] font-semibold tracking-wider text-brand" data-ref></p>
  <ul class="mx-auto mt-5 grid max-w-[340px] grid-cols-3 gap-2 text-[11px] font-medium text-muted">
    <li class="flex flex-col items-center gap-1"><span class="grid h-10 w-10 place-items-center rounded-full bg-brand text-white">{ico("check")}</span>Demande reçue</li>
    <li class="flex flex-col items-center gap-1"><span class="grid h-10 w-10 place-items-center rounded-full bg-mint-soft text-brand">{ico("phone")}</span>Appel du conseiller</li>
    <li class="flex flex-col items-center gap-1"><span class="grid h-10 w-10 place-items-center rounded-full bg-mint-soft text-brand">{ico("map-pin")}</span>Rendez-vous en agence</li>
  </ul>
  <p class="mt-4 text-[11px] text-muted">Démonstration : numéro simulé. Enregistré le <span data-when></span>.</p>
  <div class="mt-5 grid gap-2"><a href="{CONTACT["app"]}" class="flex min-h-[48px] items-center justify-center gap-2 rounded-full bg-mint-soft text-[14px] font-semibold text-brand">{ico("smartphone")}Suivre sur ACEPBF Mobile</a><button type="button" data-reset-form="#{f}" class="min-h-[44px] rounded-full text-[13px] font-semibold text-muted underline">Nouvelle demande</button></div>
</div>'''

def drawer():
    return f'''<div id="cb" hidden class="fixed inset-0 z-[60]" aria-hidden="true">
  <div data-cb-close class="cb-overlay absolute inset-0 bg-anthracite/60"></div>
  <div class="cb-panel absolute inset-x-0 bottom-0 max-h-[94vh] overflow-y-auto rounded-t-[28px] bg-white p-5 pb-8 shadow-pop sm:inset-y-0 sm:left-auto sm:right-0 sm:max-h-none sm:w-[460px] sm:rounded-none sm:rounded-l-[28px] sm:p-7" role="dialog" aria-modal="true" aria-label="Être rappelé">
    <div class="mx-auto mb-3 h-1.5 w-12 rounded-full bg-black/10 sm:hidden" aria-hidden="true"></div>
    <button type="button" data-cb-close class="absolute right-4 top-4 grid h-11 w-11 place-items-center rounded-full bg-cream text-[20px] hover:bg-mint-soft" aria-label="Fermer">{ico("x")}</button>
    {callback_form("drawer")}
  </div>
</div>'''

def mobile_bar():
    it = lambda tag, attrs, icon, label, key, hl=False: f'<li><{tag} {attrs} class="flex flex-col items-center gap-0.5 py-2 text-[11px] font-semibold {"text-white" if hl else "text-brand"}"><span class="grid h-9 w-9 place-items-center rounded-full {"bg-brand" if hl else "bg-mint-soft"} text-[19px]">{ico(icon)}</span><span data-i18n="{key}">{label}</span></{tag}></li>'
    return f'''<nav id="mobile-actions" aria-label="Accès directs" class="fixed inset-x-0 bottom-0 z-30 border-t border-black/5 bg-white/95 backdrop-blur lg:hidden">
  <ul class="grid grid-cols-4">
    {it("a", f'href="{CONTACT["tel_href"]}"', "phone", "Appeler", "act.call")}
    {it("a", f'href="{CONTACT["wa_href"]}" target="_blank" rel="noopener"', "message-circle", "WhatsApp", "act.wa")}
    {it("a", 'href="agences.html"', "map-pin", "Agences", "act.agency")}
    <li class="p-1.5"><button type="button" data-callback class="flex h-full w-full flex-col items-center justify-center gap-0.5 rounded-2xl bg-brand py-1.5 text-[11px] font-semibold text-white"><span class="text-[19px]">{ico("phone-incoming")}</span><span data-i18n="cta.callback">Être rappelé</span></button></li>
  </ul>
</nav>'''

def chatbot():
    return f'''<div id="chatbot" class="fixed bottom-[84px] right-4 z-30 lg:bottom-6 lg:right-6">
  <div id="chatPanel" hidden role="dialog" aria-label="Assistant ACEP" class="mb-3 flex h-[440px] max-h-[65vh] w-[340px] max-w-[calc(100vw-32px)] flex-col overflow-hidden rounded-3xl bg-white shadow-pop">
    <div class="flex items-center justify-between bg-brand px-4 py-3 text-white"><p class="flex items-center gap-2 text-[14px] font-semibold">{ico("bot")}<span data-i18n="chat.title">Assistant ACEP</span></p><button id="chatClose" type="button" class="grid h-9 w-9 place-items-center rounded-full hover:bg-white/10" aria-label="Fermer">{ico("x")}</button></div>
    <div id="chatLog" class="flex-1 space-y-2 overflow-y-auto p-4" aria-live="polite"></div>
    <form id="chatForm" class="flex gap-2 border-t border-black/5 p-3"><label class="sr-only" for="chatIn">Votre question</label><input id="chatIn" class="fld !mt-0 !min-h-[42px] !py-2 text-[13px]" placeholder="Votre question…" autocomplete="off"><button class="grid h-[42px] w-[42px] shrink-0 place-items-center rounded-full bg-brand text-white" aria-label="Envoyer">{ico("send")}</button></form>
  </div>
  <button id="chatBtn" type="button" aria-expanded="false" aria-controls="chatPanel" class="ml-auto grid h-12 w-12 place-items-center rounded-full bg-mint text-[22px] text-brand-deep shadow-pop transition hover:scale-105" aria-label="Ouvrir l’assistant ACEP">{ico("message-circle")}</button>
</div>'''

# ------------------------------------------------------------------ liens hérités → nouvelle arborescence
REMAP = [
    ('produits.html#credit', 'credits.html'), ('produits.html#epargne', 'epargne.html'), ('produits.html#signature', 'credits.html#cautions'),
    ('produits.html#digital', 'services.html#mobile'), ('produits.html#nonfi', 'services.html#accompagnement'), ('produits.html', 'credits.html'),
    ('produit-credit.html', 'credit-tpe.html'), ('produit-epargne.html', 'epargne.html'), ('simulateurs.html#epargne', 'epargne.html#simulateur'),
    ('simulateurs.html', 'credits.html#simulateur'), ('contact.html#reclamation', 'services.html#signaler'), ('contact.html', 'services.html#contact'),
    ('faq.html', 'index.html#faq'), ('documents.html', 'credits.html#pieces'), ('qui-sommes-nous.html', 'a-propos.html'),
    ('carrieres.html', 'a-propos.html#carrieres'), ('mentions-legales.html#confidentialite', 'a-propos.html#mentions'),
    ('mentions-legales.html', 'a-propos.html#mentions'), ('article.html', 'actualites.html'),
]
SPACING = [  # rythme vertical resserré (demande client)
    (r'\bpy-20\b', 'py-10'), (r'\bpy-16\b', 'py-9'), (r'\bpy-14\b', 'py-8'), (r'\bpb-20\b', 'pb-10'), (r'\bpt-14\b', 'pt-8'),
    (r'\bmt-14\b', 'mt-8'), (r'\bmt-12\b', 'mt-7'), (r'\bmt-10\b', 'mt-6'), (r'\bmd:py-20\b', 'md:py-12'), (r'\bmd:py-28\b', 'md:py-14'),
    (r'\bgap-12\b', 'gap-8'), (r'\bspace-y-14\b', 'space-y-8'),
]
def finalize(html):
    def fix_href(m):
        h = m.group(1)
        for a, b in REMAP:
            if h == a or h.startswith(a + '#') or h.startswith(a + '?'):
                return f'href="{b}{h[len(a):] if "#" not in b else ""}"'
        return m.group(0)
    html = re.sub(r'href="([^"]+)"', fix_href, html)
    def fix_cls(m):
        c = m.group(1)
        for a, b in SPACING: c = re.sub(a, b, c)
        return f'class="{c}"'
    return re.sub(r'class="([^"]*)"', fix_cls, html)

def page(fname, title, desc, active, body, leaflet=False, extra_js='', extra_css=''):
    html = (head(title, desc, leaflet, extra_css) + '\n<body class="bg-white font-sans text-ink">\n' + header(active) +
            f'\n<main id="main">\n{body}\n</main>\n' + footer() + '\n' + mobile_bar() + '\n' + chatbot() + '\n' + drawer() +
            f'\n<script src="{A}data.js"></script>\n<script src="{A}site.js"></script>\n' + (extra_js or '') + '</body>\n</html>\n')
    return finalize(html)
