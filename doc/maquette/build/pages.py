# -*- coding: utf-8 -*-
"""Pages du site ACEP Burkina — itération 2 (direction : Proposition A).
Principe directeur : l'image, le pictogramme et le chiffre d'abord, le texte ensuite."""
import re
from html import escape as e
from kit import ico, IMG, hero, btn, sec_head, crumbs
from forms import field, select, textarea, upload, agence_select, captcha_consent, success, submit, APP_BTN
from layout import callback_form, ACTIVITES
from data import *
import pages_shared as S
import pages_variants as V

def fmt(n): return f'{n:,}'.replace(',', ' ')

# ------------------------------------------------------------------ petits composants visuels
def picto(icon, label, sub='', tone='soft', size='md'):
    bg = {'soft': 'bg-mint-soft text-brand', 'brand': 'bg-brand text-white', 'mint': 'bg-mint text-brand-deep', 'white': 'bg-white text-brand'}[tone]
    s = 'h-16 w-16 text-[30px]' if size == 'lg' else 'h-12 w-12 text-[22px]'
    return f'<li class="flex flex-col items-center gap-2 text-center"><span class="grid {s} place-items-center rounded-2xl {bg}">{ico(icon)}</span><span class="text-[13px] font-semibold leading-tight">{e(label)}</span>{f"<span class=\"text-[11px] leading-tight text-muted\">{e(sub)}</span>" if sub else ""}</li>'

def cta_callback(btn_cls='bg-brand text-white hover:bg-brand-deep', act=''):
    return f'<button type="button" data-callback="{act}" class="group inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full px-6 text-[14px] font-semibold transition hover:-translate-y-0.5 {btn_cls}">{ico("phone-incoming")}Être rappelé</button>'

def contact_trio(dark=False):
    sec = 'bg-white/10 text-white hover:bg-white/20' if dark else 'bg-mint-soft text-brand hover:bg-mint/40'
    return (cta_callback('bg-mint text-brand-deep hover:bg-mint-hover' if dark else 'bg-brand text-white hover:bg-brand-deep', 'commerce') +
            f'<a href="{CONTACT["tel_href"]}" class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full px-6 text-[14px] font-semibold transition {sec}">{ico("phone")}Appeler</a>'
            f'<a href="{CONTACT["wa_href"]}" target="_blank" rel="noopener" class="inline-flex min-h-[48px] items-center justify-center gap-2 rounded-full px-6 text-[14px] font-semibold transition {sec}">{ico("message-circle")}WhatsApp</a>')

PIECES_PICTOS = [('id-card', 'CNIB ou passeport', 'photocopie'), ('camera', '3 photos', 'd’identité'), ('clipboard-list', 'Registre de commerce + IFU', 'photocopie'),
                 ('receipt', 'Justificatif de domicile', 'eau, électricité ou bail'), ('scroll-text', 'Acte de naissance', 'ou jugement supplétif')]
CONDITIONS_PICTOS = [('id-card', 'Nationalité burkinabè', ''), ('map-pin', 'Résider au Burkina Faso', ''), ('calendar', 'Activité depuis 1 an', 'dans un local')]

def pieces_block(id_='pieces'):
    return f'''<div id="{id_}" class="scroll-mt-24 rounded-[28px] bg-white p-6 shadow-card md:p-8"><h3 class="flex items-center gap-3 text-[20px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-xl bg-brand text-white">{ico("file-text")}</span>Pièces à fournir</h3>
<ul class="mt-6 grid grid-cols-2 gap-x-4 gap-y-6 sm:grid-cols-3 lg:grid-cols-5">{"".join(picto(i, l, s, size="lg") for i, l, s in PIECES_PICTOS)}</ul>
<p class="mt-5 text-[12px] text-muted">Personne morale : statuts, RCCM, IFU et PV de l’assemblée constitutive en plus. Votre conseiller vous aide.</p></div>'''

def steps_block(steps, dark=False):
    return '<ol class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">' + ''.join(
        f'<li class="relative flex items-center gap-4 rounded-[24px] {"bg-white/10" if dark else "bg-white shadow-card"} p-5"><span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl {"bg-mint text-brand-deep" if k == 0 else ("bg-white/15 text-mint" if dark else "bg-mint-soft text-brand")} text-[26px]">{ico(i)}</span><span><span class="block text-[12px] font-semibold {"text-mint" if dark else "text-brand"}">Étape {k + 1}</span><span class="block text-[15px] font-semibold leading-snug">{e(t)}</span></span></li>'
        for k, (i, t) in enumerate(steps)) + '</ol>'

def callback_section(uid='inline'):
    return f'''<section id="etre-rappele" class="scroll-mt-20 bg-brand py-9 text-white"><div class="wrap grid items-center gap-8 lg:grid-cols-[1fr_440px]">
  <div><p class="eyebrow text-mint">Être rappelé</p><h2 class="mt-2 text-[28px] font-semibold leading-tight md:text-[36px]">Laissez votre numéro, on vous rappelle</h2>
    <ol class="mt-6 grid max-w-[520px] grid-cols-3 gap-3 text-center text-[12px] font-semibold">
      <li class="flex flex-col items-center gap-2"><span class="grid h-16 w-16 place-items-center rounded-2xl bg-mint text-[28px] text-brand-deep">{ico("phone-incoming")}</span>1. Votre numéro</li>
      <li class="flex flex-col items-center gap-2"><span class="grid h-16 w-16 place-items-center rounded-2xl bg-white/15 text-[28px] text-mint">{ico("message-square")}</span>2. SMS de suivi</li>
      <li class="flex flex-col items-center gap-2"><span class="grid h-16 w-16 place-items-center rounded-2xl bg-white/15 text-[28px] text-mint">{ico("phone")}</span>3. Appel du conseiller</li>
    </ol></div>
  <div class="rounded-[28px] bg-white p-5 text-ink shadow-pop md:p-7">{callback_form(uid)}</div>
</div></section>'''

def acepbf_mobile(full=False):
    feats = [('file-search', 'Suivre ma demande', 'ACEPBF Mobile'), ('bell', 'Alerte à chaque opération', 'SMS Banking'),
             ('wallet', 'Rembourser et épargner', 'Moov Money'), ('message-circle', 'Parler au conseiller', 'WhatsApp')]
    phone = f'''<div class="relative mx-auto w-[250px]" aria-hidden="true"><span class="pill-deco -left-10 top-10 h-12 w-28 bg-mint"></span><span class="pill-deco -right-8 bottom-16 h-12 w-20 bg-brand"></span>
  <div class="relative rounded-[40px] border-[10px] border-anthracite bg-white p-4 shadow-pop">
    <div class="mx-auto mb-3 h-1.5 w-16 rounded-full bg-black/10"></div>
    <img src="{IMG}logo-acep.png" alt="" class="h-7 w-auto">
    <div class="mt-4 rounded-2xl bg-brand p-4 text-white"><p class="text-[10px] text-mint-soft">Ma demande</p><p class="mt-1 text-[13px] font-semibold">ACEP-2026-014582</p><p class="mt-3 flex items-center gap-1.5 text-[11px]"><span class="h-2 w-2 rounded-full bg-mint"></span>En cours d’étude</p></div>
    <div class="mt-3 grid grid-cols-3 gap-1 text-center text-[9px] font-semibold"><span class="rounded-xl bg-brand py-2 text-white">Reçue</span><span class="rounded-xl bg-mint py-2 text-brand-deep">Étude</span><span class="rounded-xl bg-mint-soft py-2 text-brand">Accord</span></div>
    <div class="mt-3 flex items-center gap-2 rounded-2xl bg-mint-soft p-3 text-[11px]">{ico("bell", "text-brand")}Échéance le 05/12 <span class="text-muted">· exemple</span></div>
  </div></div>'''
    return f'''<section id="mobile" class="scroll-mt-20 bg-cream py-9"><div class="wrap grid items-center gap-8 lg:grid-cols-[.8fr_1.2fr]">
  {phone}
  <div><p class="eyebrow text-brand">Solutions à distance</p><h2 class="mt-2 text-[28px] font-semibold leading-tight md:text-[36px]">ACEPBF Mobile : <span class="text-brand">votre agence dans la poche</span></h2>
    <ul class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-4">{"".join(f'<li class="flex flex-col items-center gap-2 rounded-[24px] bg-white p-4 text-center shadow-card"><span class="grid h-14 w-14 place-items-center rounded-2xl bg-mint-soft text-[26px] text-brand">{ico(i)}</span><span class="text-[13px] font-semibold leading-tight">{e(t)}</span><span class="rounded-full bg-cream px-2 py-0.5 text-[10px] font-medium text-muted">{e(s)}</span></li>' for i, t, s in feats)}</ul>
    <div class="mt-6 flex flex-wrap gap-2"><a href="{CONTACT["app"]}" class="inline-flex min-h-[52px] items-center gap-3 rounded-2xl bg-anthracite px-5 text-white">{ico("smartphone", "text-[22px]")}<span class="text-[10px] leading-tight">Télécharger sur<br><strong class="text-[14px]">Google Play</strong></span></a><a href="{CONTACT["app"]}" class="inline-flex min-h-[52px] items-center gap-3 rounded-2xl bg-anthracite px-5 text-white">{ico("smartphone", "text-[22px]")}<span class="text-[10px] leading-tight">Télécharger sur<br><strong class="text-[14px]">App Store</strong></span></a>{"" if not full else '<a href="services.html#mobile" class="inline-flex min-h-[52px] items-center gap-2 rounded-2xl px-4 text-[14px] font-semibold text-brand">Tous les services ' + ico("arrow-right") + '</a>'}</div>
  </div>
</div></section>'''

def agences_block(title=True):
    return f'''<section id="agences" class="scroll-mt-20 py-9" data-agences data-item="row"><div class="wrap">
  {"<div class='flex flex-wrap items-end justify-between gap-4'>" + sec_head("Nos agences", "11 agences, 5 villes") + f"<button type='button' data-ag-near class='inline-flex min-h-[48px] items-center gap-2 rounded-full bg-mint px-5 text-[13px] font-semibold text-brand-deep hover:bg-mint-hover'>{ico('navigation')}Agence la plus proche</button></div>" if title else ""}
  <p data-ag-status class="mt-2 text-[12px] text-muted" aria-live="polite"></p>
  <div data-ag-cities class="mt-4 flex flex-wrap gap-2" role="group" aria-label="Filtrer par ville"></div>
  <div class="mt-5 grid gap-5 lg:grid-cols-[360px_1fr]">
    <div data-ag-list class="max-h-[460px] space-y-2 overflow-y-auto pr-1"></div>
    <div class="relative h-[460px] overflow-hidden rounded-[28px] bg-mint-soft"><div data-ag-map class="h-full w-full" role="region" aria-label="Carte des agences"></div><div data-ag-card class="absolute bottom-4 left-4 z-[500] w-[300px] max-w-[calc(100%-32px)] rounded-3xl bg-white p-5 shadow-pop"></div></div>
  </div></div></section>'''

def faq_block(items, id_='faq'):
    acc = ''.join(f'<div data-acc data-open="{"true" if k == 0 else "false"}" class="rounded-2xl border border-black/[.07] bg-white"><button type="button" class="acc-btn flex w-full items-center justify-between gap-4 px-5 py-4 text-left text-[15px] font-semibold" aria-expanded="{"true" if k == 0 else "false"}"><span class="flex items-center gap-3"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-mint-soft text-brand">{ico(i)}</span>{e(q)}</span>{ico("chevron-down", "acc-chev text-brand transition-transform")}</button><div class="acc-panel"><div><p class="px-5 pb-5 pl-[68px] text-[14px] leading-relaxed text-muted">{e(a)}</p></div></div></div>' for k, (i, q, a) in enumerate(items))
    return f'''<section id="{id_}" class="scroll-mt-20 py-9"><div class="wrap grid gap-6 lg:grid-cols-[320px_1fr]">
  <div>{sec_head("FAQ", "Vos questions")}<div class="mt-5 rounded-[24px] bg-mint-soft p-5"><p class="text-[15px] font-semibold">Encore une question ?</p><p class="mt-1 text-[13px] text-muted">{CONTACT["horaires_court"]}</p><div class="mt-4 flex flex-wrap gap-2"><a href="{CONTACT["wa_href"]}" target="_blank" rel="noopener" class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full bg-brand px-4 text-[13px] font-semibold text-white">{ico("message-circle")}WhatsApp</a><a href="{CONTACT["tel_href"]}" class="inline-flex min-h-[44px] items-center gap-1.5 rounded-full bg-white px-4 text-[13px] font-semibold text-brand">{ico("phone")}{CONTACT["tel"]}</a></div></div></div>
  <div data-acc-group class="space-y-2.5">{acc}</div></div></section>'''

FAQ_ICONS = {'credit': 'coins', 'compte': 'id-card', 'epargne': 'wallet', 'services': 'smartphone', 'pratique': 'clock'}
def faq_items(themes=None, n=6):
    return [(FAQ_ICONS[t], q, a) for t, q, a in FAQ if themes is None or t in themes][:n]

def partners_band():
    return f'''<section aria-label="Partenaires" class="border-t border-black/5 bg-white py-7"><div class="wrap flex flex-col items-center gap-5 md:flex-row md:justify-between">
  <p class="shrink-0 text-center text-[12px] font-medium text-muted md:text-left">Ils accompagnent<br class="hidden md:block"> ACEP Burkina</p>
  <ul class="grid w-full grid-cols-3 items-center gap-4 sm:grid-cols-5 lg:grid-cols-9">{"".join(f'<li class="grid h-12 place-items-center"><img src="{IMG}partenaires/{f}.webp" alt="{e(n)}" class="max-h-9 w-auto object-contain opacity-70 grayscale transition hover:opacity-100 hover:grayscale-0"></li>' for f, n in PARTENAIRES)}</ul>
</div></section>'''

# ================================================================== ACCUEIL
PORTRAITS = [('images.webp', 'Crédit atelier', 'Ousmane · exemple', 'bg-brand', 'h-[340px] lg:h-[370px]'),
             ('slide2.2-1550x700-800.webp', 'Épargne projet', 'Mariam · exemple', 'bg-mint', 'h-[380px] lg:h-[440px]'),
             None,
             ('povertyreduction_tailorshop-600x364.webp', 'Crédit TPE', 'Fatou · exemple', 'bg-mint', 'h-[380px] lg:h-[440px]'),
             ('studio-800.webp', 'Crédit PME', 'Karim · exemple', 'bg-brand', 'h-[340px] lg:h-[370px]')]
METIERS = [('credit-tpe.html', 'slide2.2-1550x700-800.webp', 'store', 'Commerçants', 'Dès 100 000 F', 'Stock, boutique', 'commerce'),
           ('credits.html#tpe-plus', 'images.webp', 'scissors', 'Artisans', 'Crédit équipement', 'Machines, outils', 'artisanat'),
           ('credits.html', 'agriculteur.jpg', 'sprout', 'Agriculteurs & éleveurs', 'Crédit campagne', 'Intrants, récolte', 'agriculture'),
           ('credits.html#pme', 'studio-800.webp', 'building', 'PME', 'Jusqu’à 100 M F', 'Marchés, développement', 'entreprise')]

def home():
    portraits = ''
    for p in PORTRAITS:
        if p is None:
            portraits += f'''<div id="heroSim" data-sim="credit" class="h-[420px] w-[86vw] max-w-[360px] shrink-0 snap-center rounded-[24px] bg-brand p-6 text-white shadow-pop lg:h-[430px] lg:w-[340px] lg:max-w-none">
  <p class="flex items-center gap-2 text-[13px] font-medium text-mint-soft">{ico("calculator", "text-mint")}Simulateur express</p>
  <label for="hs-amount" class="mt-5 block text-[11px] text-white/75">Montant</label>
  <p class="mt-1 text-[28px] font-semibold tracking-tight"><span data-out="amount"></span> FCFA</p>
  <input id="hs-amount" type="range" name="amount" class="rng rng-dark mt-3" min="100000" max="5000000" step="50000" value="1500000" aria-label="Montant du crédit en FCFA">
  <input type="hidden" name="months" value="12">
  <div class="mt-5 grid grid-cols-4 gap-1.5" role="group" aria-label="Durée">{"".join(f'<button type="button" data-pick="months" data-value="{m}" data-on="bg-mint text-brand-deep" data-off="bg-white/10 text-white" class="rounded-full py-2 text-[11px] font-semibold">{m} mois</button>' for m in (6, 12, 18, 24))}</div>
  <div class="mt-5 rounded-2xl bg-brand-deep px-4 py-3.5"><p class="text-[10px] text-white/70">Mensualité · exemple</p><p class="mt-1 text-[24px] font-semibold text-mint" aria-live="polite">≈ <span data-out="monthly"></span> FCFA</p></div>
  <button type="button" data-callback="commerce" class="mt-4 flex min-h-[48px] w-full items-center justify-center gap-2 rounded-full bg-mint text-[14px] font-semibold text-brand-deep hover:bg-mint-hover">{ico("phone-incoming")}Être rappelé</button>
</div>'''
        else:
            img, tag, who, bg, h = p
            portraits += f'<figure class="relative {h} w-[72vw] max-w-[260px] shrink-0 snap-center overflow-hidden rounded-[24px] {bg} transition duration-300 hover:-translate-y-1 hover:shadow-pop sm:w-[240px] lg:w-auto lg:max-w-none lg:flex-1"><img src="{IMG}{img}" alt="" class="h-full w-full object-cover"><figcaption class="absolute bottom-3 left-3 rounded-xl bg-white px-3 py-2 shadow-card"><p class="text-[12px] font-semibold leading-tight">{e(tag)}</p><p class="text-[10px] text-muted">{e(who)}</p></figcaption></figure>'
    metiers = ''.join(f'''<a href="{h}" class="group flex flex-col overflow-hidden rounded-[24px] bg-white shadow-card transition hover:-translate-y-1 hover:shadow-pop"><div class="relative"><img src="{IMG}{img}" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy"><span class="absolute -bottom-6 left-4 grid h-12 w-12 place-items-center rounded-2xl bg-brand text-[22px] text-white shadow-card">{ico(i)}</span></div><div class="flex flex-1 flex-col p-4 pt-8"><p class="text-[18px] font-semibold leading-tight">{e(t)}</p><p class="mt-1 text-[12px] text-muted">{e(d)}</p><p class="mt-3 text-[16px] font-semibold text-brand">{e(c)}</p><span class="mt-auto pt-3 inline-flex items-center gap-1.5 text-[13px] font-semibold text-brand">Découvrir {ico("arrow-right", "transition group-hover:translate-x-1")}</span></div></a>''' for h, img, i, t, c, d, _ in METIERS)
    metiers += f'''<a href="epargne.html" class="group flex flex-col overflow-hidden rounded-[24px] bg-brand text-white shadow-card transition hover:-translate-y-1 hover:shadow-pop"><div class="relative"><img src="{IMG}epargne-800.webp" alt="" class="aspect-[4/3] w-full object-cover" loading="lazy"><span class="absolute -bottom-6 left-4 grid h-12 w-12 place-items-center rounded-2xl bg-mint text-[22px] text-brand-deep shadow-card">{ico("wallet")}</span></div><div class="flex flex-1 flex-col p-4 pt-8"><p class="text-[18px] font-semibold leading-tight">Épargne</p><p class="mt-1 text-[12px] text-mint-soft">École, maison, projet</p><p class="mt-3 text-[16px] font-semibold text-mint">Jusqu’à 8 % l’an</p><span class="mt-auto pt-3 inline-flex items-center gap-1.5 text-[13px] font-semibold text-mint">Découvrir {ico("arrow-right", "transition group-hover:translate-x-1")}</span></div></a>'''
    amts = [100000, 250000, 500000, 1000000, 1500000, 3000000, 5000000, 10000000, 15000000, 25000000, 50000000, 100000000]
    chip = 'cursor-pointer appearance-none rounded-full bg-mint-soft px-4 py-1.5 font-semibold text-brand focus:outline-none focus-visible:ring-2 focus-visible:ring-mint'
    stats = [('map-pin', '11 agences', 'Ouagadougou, Bobo-Dioulasso, Koudougou, Kaya, Ouahigouya'), ('calendar', '10 ans', 'au service des entrepreneurs du Burkina Faso'),
             ('globe', '+25 ans', 'd’expérience du réseau ACEP en Afrique'), ('coins', '100 M FCFA', 'plafond du crédit PME, dès 100 000 FCFA')]
    temoins = [('povertyreduction_tailorshop-600x364.webp', 'Mon salon a trois fauteuils de plus et deux apprenties. Le crédit ACEP a été remboursé avant la date prévue.', 'Fatou Zongo · Coiffeuse, Bobo-Dioulasso'),
               ('images.webp', '200 tables-bancs livrées à l’école du quartier grâce à mon crédit atelier.', 'Ousmane · Menuisier'),
               ('studio-800.webp', 'La caution ACEP m’a permis de répondre à mon premier marché public.', 'Karim · Chef d’entreprise')]
    tem = f'''<figure class="flex flex-col rounded-[28px] bg-brand p-6 text-white md:p-8 lg:row-span-2"><img src="{IMG}{temoins[0][0]}" alt="" class="h-[220px] w-full rounded-2xl object-cover md:h-[260px]">{ico("quote", "mt-6 text-[28px] text-mint")}<blockquote class="mt-3 text-[19px] font-medium leading-snug md:text-[23px]">«&nbsp;{e(temoins[0][1])}&nbsp;»</blockquote><figcaption class="mt-4 flex flex-wrap items-center gap-2 text-[12px] text-white/80">{e(temoins[0][2])}<span class="rounded-full bg-mint px-2 py-0.5 text-[10px] font-semibold text-brand-deep">Exemple</span></figcaption></figure>''' + ''.join(
        f'''<figure class="flex items-center gap-4 rounded-[28px] bg-white p-4 shadow-card"><img src="{IMG}{i}" alt="" class="h-32 w-28 shrink-0 rounded-2xl object-cover md:h-40 md:w-36" loading="lazy"><div><blockquote class="text-[15px] font-medium leading-snug md:text-[18px]">«&nbsp;{e(q)}&nbsp;»</blockquote><figcaption class="mt-3 flex flex-wrap items-center gap-2 text-[11px] text-muted">{e(w)}<span class="rounded-full bg-mint-soft px-2 py-0.5 text-[10px] font-semibold text-brand">Exemple</span></figcaption></div></figure>''' for i, q, w in temoins[1:])
    avatars = ''.join(f'<img src="{IMG}{i}" alt="" class="h-14 w-14 rounded-full object-cover ring-4 ring-brand md:h-[68px] md:w-[68px]">' for i in ['images.webp', 'slide2.2-1550x700-800.webp', 'partenaire1.webp', 'povertyreduction_tailorshop-600x364.webp', 'studio-800.webp'])
    return f'''
<!-- 1. Bandeau -->
<section class="overflow-hidden pb-7 pt-5 md:pt-7">
  <div class="wrap text-center">
    <div class="inline-flex items-center gap-2 rounded-full bg-mint-soft py-1 pl-1 pr-3 text-[12px] font-medium text-ink/80"><span class="flex -space-x-1.5">{"".join(f'<img src="{IMG}{i}" alt="" class="h-6 w-6 rounded-full object-cover ring-2 ring-mint-soft">' for i in ["images.webp", "slide2.2-1550x700-800.webp", "studio-800.webp"])}</span>Des milliers d’entrepreneurs accompagnés depuis 10 ans</div>
    <h1 class="mx-auto mt-4 max-w-[1100px] text-[38px] font-semibold leading-[1.05] tracking-[-.02em] sm:text-[54px] lg:text-[68px]">Votre réussite a un visage.<br><span class="text-brand">Le vôtre.</span></h1>
    <p class="mx-auto mt-3 max-w-[600px] text-[15px] leading-relaxed text-muted md:text-[17px]">Crédits de 100 000 à 100 millions FCFA, épargne et cautions. Chez ACEP, on finance des personnes avant de financer des projets.</p>
    <div class="mt-5 flex flex-col items-center justify-center gap-3 sm:flex-row">{btn("#simulateur", "Simuler mon crédit", "primary", "calculator", "w-full sm:w-auto")}<a href="{CONTACT["wa_href"]}" target="_blank" rel="noopener" class="inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-full bg-mint-soft px-6 text-[14px] font-semibold text-brand transition hover:-translate-y-0.5 hover:bg-mint/40 sm:w-auto">{ico("message-circle")}Écrire sur WhatsApp</a></div>
  </div>
  <div class="relative mx-auto mt-7 max-w-[1420px]"><div id="heroRow" class="no-scrollbar flex snap-x snap-mandatory items-end gap-4 overflow-x-auto px-6 pb-2 lg:snap-none lg:overflow-visible lg:px-4">{portraits}</div></div>
</section>

<!-- 2. Une offre pour chaque métier -->
<section id="offres" class="bg-mint-soft py-9"><div class="wrap">
  <div class="flex flex-wrap items-end justify-between gap-4">{sec_head("Pour qui ?", "Une offre pour chaque métier")}{btn("credits.html", "Voir tous les crédits", "white", "arrow-right", "shadow-card")}</div>
  <div class="mt-6 grid grid-cols-1 gap-4 min-[480px]:grid-cols-2 md:grid-cols-3 lg:grid-cols-5">{metiers}</div>
</div></section>

<!-- 3. Comment ça marche -->
<section class="py-9"><div class="wrap">
  <div class="flex flex-wrap items-end justify-between gap-4">{sec_head("Comment ça marche", "3 étapes, et on avance ensemble")}{btn("#simulateur", "Commencer ma simulation", "primary", "arrow-right")}</div>
  <ol class="mt-6 grid gap-4 md:grid-cols-3">{"".join(f'<li class="flex items-center gap-4 rounded-[24px] bg-white p-5 shadow-card"><span class="relative grid h-16 w-16 shrink-0 place-items-center rounded-2xl {"bg-brand text-white" if k == 0 else "bg-mint-soft text-brand"} text-[28px]">{ico(i)}<span class="absolute -right-2 -top-2 grid h-7 w-7 place-items-center rounded-full bg-mint text-[13px] font-semibold text-brand-deep">{k + 1}</span></span><span><span class="block text-[16px] font-semibold">{t}</span><span class="block text-[12px] text-muted">{d}</span></span></li>' for k, (i, t, d) in enumerate([("calculator", "Simulez en ligne", "Montant, durée : la mensualité s’affiche."), ("phone-incoming", "Un conseiller vous rappelle", "Il vous dit quelles pièces préparer."), ("pen-line", "Signez, recevez les fonds", "Signature en agence, fonds sur votre compte.")]))}</ol>
</div></section>

<!-- 4. Simulateur complet -->
<section id="simulateur" class="scroll-mt-20 bg-cream py-9"><div class="wrap max-w-[960px]">
  <div data-sim="credit" class="rounded-[32px] bg-white p-6 text-center shadow-card md:p-10">
    <p class="eyebrow text-brand">Simulateur</p>
    <p class="mt-4 flex flex-wrap items-center justify-center gap-x-3 gap-y-3 text-[18px] text-muted md:text-[24px]">J’emprunte <label><span class="sr-only">Montant</span><select name="amount" class="{chip}">{"".join(f'<option value="{a}"{" selected" if a == 1500000 else ""}>{fmt(a)} FCFA</option>' for a in amts)}</select></label> sur <label><span class="sr-only">Durée</span><select name="months" class="{chip}">{"".join(f'<option value="{m}"{" selected" if m == 12 else ""}>{m} mois</option>' for m in (6, 12, 18, 24, 36))}</select></label></p>
    <p class="mt-6 flex flex-wrap items-end justify-center gap-x-4" aria-live="polite"><span data-out="monthly" class="text-[64px] font-semibold leading-none tracking-[-.04em] text-brand md:text-[112px]"></span><span class="pb-2 text-[20px] font-semibold text-brand md:pb-4 md:text-[26px]">FCFA / mois</span></p>
    <p class="mt-4 text-[13px] text-muted">Coût total estimé : <strong class="text-ink"><span data-out="total"></span> FCFA</strong> · taux indicatif de 2 % par mois, non contractuel.</p>
    <div class="mt-6 flex flex-wrap justify-center gap-3">{cta_callback()}<a href="credits.html#pieces" class="inline-flex min-h-[48px] items-center gap-2 rounded-full bg-mint-soft px-6 text-[14px] font-semibold text-brand">{ico("file-text")}Pièces à fournir</a></div>
  </div>
</div></section>

<!-- 5. Une institution solide -->
<section class="bg-brand py-9 text-white"><div class="wrap grid items-center gap-8 lg:grid-cols-[420px_1fr]">
  <figure class="relative mx-auto aspect-[4/5] w-full max-w-[420px] overflow-hidden rounded-[28px] bg-mint-soft lg:aspect-[4/4.6]"><img src="{IMG}partenaire1.webp" alt="Un client ACEP reçu en agence" class="h-full w-full object-cover" loading="lazy"><figcaption class="absolute bottom-4 left-4 rounded-xl bg-white px-3.5 py-2.5 text-ink shadow-card"><p class="text-[12px] font-semibold">Clients et conseillers ACEP</p><p class="text-[10px] text-muted">Remise de kit en agence</p></figcaption></figure>
  <div><p class="eyebrow text-mint">Pourquoi ACEP</p><h2 class="mt-2 text-[28px] font-semibold leading-[1.12] md:text-[38px]">Une institution solide, des conseillers qui vous ressemblent</h2>
    <dl class="mt-6 grid gap-3 sm:grid-cols-2">{"".join(f'<div class="flex items-center gap-4 rounded-[24px] bg-white/10 p-4"><span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-mint text-[26px] text-brand-deep">{ico(i)}</span><div><dt class="text-[26px] font-semibold leading-tight text-mint md:text-[30px]">{v}</dt><dd class="text-[12px] text-white/80">{l}</dd></div></div>' for i, v, l in stats)}</dl></div>
</div></section>

<!-- 6. ACEPBF Mobile -->
{acepbf_mobile(full=True)}

<!-- 7. Témoignages -->
<section class="bg-mint-soft py-9"><div class="wrap">{sec_head("Histoires de clients", "Ils racontent ACEP mieux que nous")}
  <div class="mt-6 grid gap-4 lg:grid-cols-2">{tem}</div></div></section>

<!-- 8. Agences -->
{agences_block()}

<!-- 9. FAQ -->
<div class="bg-cream">{faq_block(faq_items(n=6))}</div>

<!-- 10. Appel final -->
<section class="bg-brand py-10 text-center text-white"><div class="wrap max-w-[820px]">
  <div class="flex justify-center -space-x-3">{avatars}</div>
  <h2 class="mt-6 text-[32px] font-semibold leading-[1.1] md:text-[50px]">Et si le prochain visage, c’était le vôtre ?</h2>
  <p class="mt-3 text-[15px] text-white/85">Simulez en une minute. Un conseiller ACEP vous rappelle dans la journée.</p>
  <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">{btn("#simulateur", "Simuler mon crédit", "mint", "calculator")}{cta_callback("border border-white/40 text-white hover:bg-white hover:text-brand")}</div>
</div></section>

<!-- 11. Partenaires -->
{partners_band()}'''

HOME_JS = '''<script>
/* Accueil : sur mobile, le carrousel des portraits s'ouvre centré sur le simulateur express */
(() => { const r = document.getElementById('heroRow'), s = document.getElementById('heroSim'); if (!r || !s) return;
  const c = () => { if (innerWidth < 1024) r.scrollLeft = s.offsetLeft - (r.clientWidth - s.clientWidth) / 2; }; c(); addEventListener('load', c); })();
</script>
'''

# ================================================================== CRÉDIT
def credits():
    gamme = [('tpe', 'credit-tpe.html', 'slide2.2-1550x700-800.webp', 'store', 'Crédit TPE', 'Dès', '100 000 F', 'Stock, boutique, fonds de roulement', 'commerce'),
             ('tpe-plus', '#simulateur', 'images.webp', 'trending-up', 'Crédit TPE Plus', 'Dès', '15 000 000 F', 'TPE en croissance, équipements', 'artisanat'),
             ('pme', '#simulateur', 'studio-800.webp', 'building', 'Crédit PME', 'Jusqu’à', '100 000 000 F', 'Investissement, développement', 'entreprise')]
    cards = ''.join(f'''<article id="{i}" class="scroll-mt-24 flex flex-col overflow-hidden rounded-[28px] bg-white shadow-card"><div class="relative"><img src="{IMG}{img}" alt="" class="aspect-[16/10] w-full object-cover" loading="lazy"><span class="absolute -bottom-7 left-5 grid h-14 w-14 place-items-center rounded-2xl bg-brand text-[26px] text-white shadow-card">{ico(ic)}</span></div>
<div class="flex flex-1 flex-col p-5 pt-10"><h3 class="text-[20px] font-semibold">{n}</h3><p class="mt-2 text-[12px] font-medium text-muted">{pre}</p><p class="text-[28px] font-semibold leading-none tracking-tight text-brand">{amt}</p><p class="mt-3 flex items-center gap-2 text-[13px] text-muted">{ico("check", "text-mint-hover")}{d}</p>
<div class="mt-auto flex flex-wrap gap-2 pt-5">{cta_callback("bg-brand text-white hover:bg-brand-deep", act)}<a href="{h}" class="inline-flex min-h-[48px] items-center gap-1.5 rounded-full bg-mint-soft px-5 text-[14px] font-semibold text-brand">{"Voir la fiche" if h.endswith(".html") else "Simuler"} {ico("arrow-right" if h.endswith(".html") else "calculator")}</a></div></div></article>''' for i, h, img, ic, n, pre, amt, d, act in gamme)
    cautions = [('file-text', 'Soumission', 'Répondre aux appels d’offres'), ('coins', 'Avance de démarrage', 'Obtenir l’avance du marché'), ('shield-check', 'Bonne fin', '≈ 5 % du marché'), ('hourglass', 'Retenue de garantie', 'Libérer les sommes retenues')]
    cards += f'''<article id="cautions" class="scroll-mt-24 flex flex-col overflow-hidden rounded-[28px] bg-anthracite text-white shadow-card md:col-span-2 lg:col-span-3 lg:flex-row"><img src="{IMG}signature.webp" alt="Vos engagements par signature" class="aspect-[16/10] w-full object-cover lg:aspect-auto lg:w-[340px]" loading="lazy">
<div class="flex flex-1 flex-col p-6"><div class="flex items-center gap-3"><span class="grid h-14 w-14 place-items-center rounded-2xl bg-mint text-[26px] text-brand-deep">{ico("pen-line")}</span><div><h3 class="text-[22px] font-semibold">Cautions et garanties</h3><p class="text-[13px] text-white/75">Pour les marchés publics et privés</p></div></div>
<ul class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-4">{"".join(f'<li class="flex flex-col items-center gap-2 rounded-2xl bg-white/10 p-3 text-center"><span class="grid h-12 w-12 place-items-center rounded-xl bg-white/15 text-[22px] text-mint">{ico(i)}</span><span class="text-[13px] font-semibold leading-tight">{t}</span><span class="text-[11px] leading-tight text-white/70">{d}</span></li>' for i, t, d in cautions)}</ul>
<div class="mt-5 flex flex-wrap gap-2">{cta_callback("bg-mint text-brand-deep hover:bg-mint-hover", "entreprise")}</div></div></article>'''
    steps = [('calculator', 'Je simule'), ('phone-incoming', 'Le conseiller me rappelle'), ('file-text', 'Je prépare mes pièces'), ('pen-line', 'Je signe en agence')]
    sim = V.sim_credit('a', 'cr', amort=True).replace('<a href="contact.html" class="mt-2 flex min-h-[46px] items-center justify-center rounded-full border border-white/30 text-[13px] font-semibold">Être conseillé</a>',
        f'<button type="button" data-callback class="mt-2 flex min-h-[46px] w-full items-center justify-center gap-2 rounded-full border border-white/30 text-[13px] font-semibold">{ico("phone-incoming")}Être rappelé</button>')
    return f'''{hero("a", "Crédit", "Le crédit qui fait <span class='text-mint'>grandir votre activité</span>", "De 100 000 F à 100 millions F. Sans épargne préalable.", "slide2.2-1550x700-800.webp", [(None, "Crédit")], cta_callback("bg-mint text-brand-deep hover:bg-mint-hover", "commerce") + btn("#simulateur", "Simuler", "ghost-dark", "calculator"))}

<!-- 1. La gamme -->
<section id="gamme" class="bg-cream py-9"><div class="wrap">{sec_head("La gamme", "Choisissez votre crédit")}
  <div class="mt-6 grid gap-5 md:grid-cols-2 lg:grid-cols-3">{cards}</div></div></section>

<!-- 2. Comment obtenir un crédit -->
<section class="py-9"><div class="wrap">{sec_head("Comment obtenir un crédit", "4 étapes simples")}
  <div class="mt-6">{steps_block(steps)}</div>
  <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_2fr]">
    <div class="rounded-[28px] bg-mint-soft p-6"><h3 class="flex items-center gap-3 text-[20px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-xl bg-brand text-white">{ico("check-circle")}</span>Conditions</h3><ul class="mt-6 grid grid-cols-3 gap-3">{"".join(picto(i, l, s, "white", "lg") for i, l, s in CONDITIONS_PICTOS)}</ul><p class="mt-5 text-[12px] font-medium text-brand">Crédit direct, sans épargne préalable.</p></div>
    {pieces_block()}
  </div>
</div></section>

<!-- 3. Simulateur -->
<section id="simulateur" class="scroll-mt-20 bg-cream py-9"><div class="wrap">{sec_head("Simulateur", "Calculez votre mensualité")}<div class="mt-6">{sim}</div></div></section>

<!-- 4. Appel à l'action -->
<section class="py-9"><div class="wrap"><div class="flex flex-col items-start justify-between gap-6 rounded-[32px] bg-brand p-7 text-white md:flex-row md:items-center md:p-10">
  <div class="flex items-center gap-5"><span class="hidden h-20 w-20 shrink-0 place-items-center rounded-3xl bg-mint text-[38px] text-brand-deep sm:grid">{ico("phone-incoming")}</span><div><h2 class="text-[26px] font-semibold leading-tight md:text-[32px]">Un conseiller vous rappelle</h2><p class="mt-1 text-[14px] text-white/85">Gratuit · {CONTACT["horaires_court"]}</p></div></div>
  <div class="flex flex-wrap gap-3">{contact_trio(dark=True)}</div></div></div></section>'''

# ================================================================== FICHE CRÉDIT TPE
def credit_tpe():
    pour = [('store', 'Commerçants'), ('scissors', 'Couture & artisanat'), ('utensils', 'Restauration'), ('truck', 'Transport'), ('shopping-bag', 'Vente au marché'), ('wrench', 'Réparation & services')]
    usages = [('shopping-bag', 'Stock'), ('store', 'Boutique'), ('coins', 'Fonds de roulement')]
    faqs = [('id-card', 'Qui peut obtenir un Crédit TPE ?', 'Toute personne de nationalité burkinabè, résidant au Burkina Faso, qui exerce une activité rentable depuis au moins un an dans un local.'),
            ('coins', 'Quel montant puis-je emprunter ?', 'À partir de 100 000 FCFA. Au-delà de 15 000 000 FCFA, c’est le Crédit TPE Plus. Le montant final dépend de l’étude de votre activité.'),
            ('wallet', 'Faut-il épargner avant ?', 'Non. Le crédit ACEP est direct, sans épargne préalable.'),
            ('smartphone', 'Puis-je rembourser par Mobile Money ?', 'Oui, vous pouvez rembourser vos échéances via Moov Money, sans vous déplacer.'),
            ('hourglass', 'En combien de temps ai-je une réponse ?', '[Délai à confirmer par ACEP.] Après votre demande, un conseiller vous rappelle pour étudier votre projet.')]
    return f'''<section class="bg-cream"><div class="wrap grid items-center gap-7 py-6 md:py-9 lg:grid-cols-[1.1fr_.9fr]">
  <div>{crumbs([("credits.html", "Crédit"), (None, "Crédit TPE")])}
    <div class="mt-5 flex items-center gap-4"><span class="grid h-16 w-16 shrink-0 place-items-center rounded-2xl bg-brand text-[30px] text-white">{ico("store")}</span><div><h1 class="text-[34px] font-semibold leading-none tracking-[-.02em] md:text-[48px]">Crédit TPE</h1><p class="mt-2 text-[15px] text-muted">Stock · Boutique · Fonds de roulement</p></div></div>
    <p class="mt-5 inline-flex items-baseline gap-2 rounded-2xl bg-white px-5 py-3 shadow-card"><span class="text-[13px] font-medium text-muted">Dès</span><span class="text-[32px] font-semibold leading-none tracking-tight text-brand md:text-[40px]">100 000 F</span></p>
    <div class="mt-5 grid gap-2 sm:flex sm:flex-wrap">{contact_trio()}</div>
  </div>
  <div class="relative"><img src="{IMG}slide2.2-1550x700-800.webp" alt="Une commerçante dans sa boutique" class="aspect-[4/3] w-full rounded-[28px] object-cover"><span class="absolute -bottom-4 right-5 inline-flex items-center gap-2 rounded-full bg-mint px-4 py-2 text-[13px] font-semibold text-brand-deep shadow-card">{ico("check")}Sans épargne préalable</span></div>
</div></section>

<!-- Pour qui -->
<section id="pour-qui" class="py-9"><div class="wrap grid gap-5 lg:grid-cols-[1.4fr_1fr]">
  <div class="rounded-[28px] bg-white p-6 shadow-card"><h2 class="flex items-center gap-3 text-[22px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-xl bg-brand text-white">{ico("users")}</span>Pour qui ?</h2>
    <ul class="mt-6 grid grid-cols-3 gap-x-3 gap-y-5 sm:grid-cols-6">{"".join(picto(i, l, size="lg") for i, l in pour)}</ul></div>
  <div class="rounded-[28px] bg-mint-soft p-6"><h2 class="flex items-center gap-3 text-[22px] font-semibold"><span class="grid h-10 w-10 place-items-center rounded-xl bg-brand text-white">{ico("target")}</span>Pour quoi ?</h2>
    <ul class="mt-6 grid grid-cols-3 gap-3">{"".join(picto(i, l, tone="white", size="lg") for i, l in usages)}</ul></div>
</div></section>

<!-- Montant et durée -->
<section id="montant" class="bg-brand py-9 text-white"><div class="wrap">
  <div class="grid gap-4 md:grid-cols-3">
    <div class="rounded-[28px] bg-white/10 p-6"><p class="flex items-center gap-2 text-[13px] font-semibold text-mint">{ico("arrow-right", "rotate-90")}Minimum</p><p class="mt-2 text-[44px] font-semibold leading-none tracking-tight md:text-[52px]">100 000 F</p></div>
    <div class="rounded-[28px] bg-white/10 p-6"><p class="flex items-center gap-2 text-[13px] font-semibold text-mint">{ico("arrow-right", "-rotate-90")}Maximum</p><p class="mt-2 text-[44px] font-semibold leading-none tracking-tight md:text-[52px]">15 M F</p><p class="mt-2 text-[12px] text-white/75">[Plafond à confirmer] · au-delà : <a href="credits.html#tpe-plus" class="font-semibold text-mint underline">Crédit TPE Plus</a></p></div>
    <div class="rounded-[28px] bg-mint p-6 text-brand-deep"><p class="flex items-center gap-2 text-[13px] font-semibold">{ico("hourglass")}Durée</p><p class="mt-2 text-[44px] font-semibold leading-none tracking-tight md:text-[52px]">6 – 36 <span class="text-[22px]">mois</span></p><p class="mt-2 text-[12px]">Indicatif · selon la grille ACEP [à confirmer]</p></div>
  </div>
  <ul class="mt-5 grid grid-cols-3 gap-3 text-white">{"".join(f'<li class="flex flex-col items-center gap-2 rounded-2xl bg-white/5 p-3 text-center"><span class="grid h-12 w-12 place-items-center rounded-xl bg-white/15 text-[22px] text-mint">{ico(i)}</span><span class="text-[12px] font-semibold leading-tight">{l}</span></li>' for i, l, _ in CONDITIONS_PICTOS)}</ul>
</div></section>

<!-- Pièces -->
<section class="bg-cream py-9"><div class="wrap">{pieces_block("pieces")}</div></section>

<!-- Simulateur -->
<section id="simulateur" class="scroll-mt-20 py-9"><div class="wrap">{sec_head("Simulateur", "Ma mensualité")}<div class="mt-6">{V.sim_credit("a", "tpe", amort=False).replace('<a href="contact.html" class="mt-2 flex min-h-[46px] items-center justify-center rounded-full border border-white/30 text-[13px] font-semibold">Être conseillé</a>', f'<button type="button" data-callback="commerce" class="mt-2 flex min-h-[46px] w-full items-center justify-center gap-2 rounded-full border border-white/30 text-[13px] font-semibold">{ico("phone-incoming")}Être rappelé</button>')}</div></div></section>

<!-- FAQ produit -->
<div class="bg-cream">{faq_block(faqs, "faq-tpe")}</div>

<!-- Être rappelé (formulaire ouvert, visible sur mobile) -->
{callback_section("inline")}'''

# ================================================================== ÉPARGNE
def epargne():
    prods = [('dat', 'epargne-800.webp', 'coins', 'Dépôt à terme', 'Jusqu’à 8 %', 'l’an', 'Placer une somme', ''),
             ('mbeog-neere', 'beogo.webp', 'graduation-cap', 'Épargne Éducation « M’Beog Neere »', '4 %', 'dès 5 000 F', 'École des enfants', ''),
             ('mroogo', 'roogo-800.webp', 'home', 'Épargne Logement « M’Roogo »', '4 %', 'dès 10 000 F', 'Ma maison', ''),
             ('djigui', 'images-3.webp', 'target', 'Épargne Projet « Djigui »', '3,5 %', 'en 6 mois', 'Mon projet', ''),
             ('libre', '2020170433_argent.webp', 'wallet', 'Épargne libre', '[Taux]', 'à confirmer', 'Les imprévus', '')]
    cards = ''.join(f'''<article id="{i}" class="scroll-mt-24 flex flex-col overflow-hidden rounded-[28px] bg-white shadow-card"><img src="{IMG}{img}" alt="" class="aspect-[16/10] w-full object-cover object-top" loading="lazy"><div class="flex flex-1 flex-col p-5"><div class="flex items-center gap-3"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand text-[22px] text-white">{ico(ic)}</span><span class="text-[13px] font-semibold text-muted">{e(use)}</span></div><h3 class="mt-3 text-[17px] font-semibold leading-snug">{e(n)}</h3><p class="mt-2 flex items-baseline gap-2"><span class="text-[34px] font-semibold leading-none tracking-tight text-brand">{e(r)}</span><span class="text-[13px] text-muted">{e(s)}</span></p><div class="mt-auto pt-4">{cta_callback("bg-mint-soft text-brand hover:bg-mint/40")}</div></div></article>''' for i, img, ic, n, r, s, use, _ in prods)
    steps = [('map-pin', 'Je viens en agence'), ('id-card', 'J’apporte mes pièces'), ('wallet', 'Je fais mon 1er dépôt'), ('smartphone', 'J’épargne via Mobile Money')]
    return f'''{hero("a", "Épargne", "Mettez de côté, <span class='text-mint'>à votre rythme</span>", "École, maison, projet : votre argent travaille pour vous.", "epargne-800.webp", [(None, "Épargne")], cta_callback("bg-mint text-brand-deep hover:bg-mint-hover") + btn("#simulateur", "Simuler", "ghost-dark", "calculator"))}
<section class="bg-cream py-9"><div class="wrap">{sec_head("Nos formules", "Une épargne pour chaque objectif")}<div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">{cards}</div><p class="mt-4 text-[12px] text-muted">Taux affichés sur le site actuel d’ACEP, à confirmer par la grille épargne.</p></div></section>
<section id="simulateur" class="scroll-mt-20 py-9"><div class="wrap">{sec_head("Simulateur", "Combien vais-je avoir ?")}<div class="mt-6">{V.sim_epargne("a")}</div></div></section>
<section class="bg-cream py-9"><div class="wrap">{sec_head("Ouvrir un compte", "4 étapes")}<div class="mt-6">{steps_block(steps)}</div><div class="mt-5">{pieces_block("pieces-epargne")}</div></div></section>'''

# ================================================================== SERVICES (+ signaler un problème, contact)
def services():
    c, r = 'ct', 'rec'
    blocks = [('sms', 'bell', 'SMS Banking', 'Un SMS à chaque opération au guichet. Votre solde, même sans internet.', 'images-7.webp', ['ACEP : dépôt de 50 000 FCFA reçu. Solde : 350 000 FCFA.', 'Rappel : échéance de 141 840 FCFA le 05/11.']),
              ('mobile-money', 'wallet', 'Mobile Money', 'Remboursez vos échéances et épargnez via Moov Money, sans vous déplacer.', 'images-7.webp', None),
              ('accompagnement', 'users', 'Accompagnement des entrepreneurs', 'Formations et conseils pour développer votre activité. [Programme à préciser par ACEP]', 'non-financier-800.webp', None)]
    bl = ''.join(f'''<article id="{i}" class="scroll-mt-24 grid overflow-hidden rounded-[28px] bg-white shadow-card md:grid-cols-[300px_1fr]"><img src="{IMG}{img}" alt="" class="h-full min-h-[200px] w-full object-cover" loading="lazy"><div class="p-6"><div class="flex items-center gap-3"><span class="grid h-14 w-14 place-items-center rounded-2xl bg-brand text-[26px] text-white">{ico(ic)}</span><h3 class="text-[22px] font-semibold">{t}</h3></div><p class="mt-3 text-[14px] text-muted">{d}</p>{"".join(f'<p class="mt-2 max-w-[360px] rounded-xl bg-mint-soft px-3.5 py-2.5 text-[12px]">{x} <span class="text-muted">· exemple</span></p>' for x in (sms or []))}<div class="mt-4">{cta_callback("bg-mint-soft text-brand hover:bg-mint/40")}</div></div></article>''' for i, ic, t, d, img, sms in blocks)
    att = ''.join(f'<li class="flex items-center gap-3 rounded-2xl bg-white p-3 text-[13px] font-medium shadow-card"><span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-mint-soft text-brand">{ico("file-text")}</span>{e(a)}</li>' for a in ATTESTATIONS)
    rec_form = f'''<form id="{r}" data-form data-ref-prefix="REC" class="space-y-5 rounded-[28px] bg-white p-6 shadow-card md:p-8">
  <div class="grid gap-4 md:grid-cols-2">{field(r, 'nom', 'Nom complet', ac='name')}{field(r, 'telephone', 'Téléphone', 'tel', ac='tel', ph='+226 70 00 00 00')}{agence_select(r)}{select(r, 'objet', 'Le problème concerne', [('credit', 'Mon crédit'), ('epargne', 'Mon épargne / compte'), ('frais', 'Des frais'), ('accueil', 'L’accueil en agence'), ('digital', 'SMS Banking / Mobile Money'), ('autre', 'Autre')])}{textarea(r, 'description', 'Décrivez le problème', rows=4, span='md:col-span-2', ph='Date, opération, montant…')}{upload(r, 'piece', 'Photo ou document', span='md:col-span-2')}</div>
  {captcha_consent(r, 'traiter votre signalement')}{submit('Envoyer')}</form>
{success(r, 'Problème signalé', 'Votre signalement est enregistré. Gardez votre numéro de suivi.', '<a href="demande.html#suivi" class="mt-4 inline-flex rounded-full bg-brand px-5 py-2.5 text-[13px] font-semibold text-white">Suivre mon dossier</a>')}'''
    ct_form = f'''<form id="{c}" data-form data-ref-prefix="CT" class="space-y-5 rounded-[28px] bg-white p-6 shadow-card md:p-8">
  <div class="grid gap-4 md:grid-cols-2">{field(c, 'nom', 'Nom complet', ac='name')}{field(c, 'telephone', 'Téléphone', 'tel', ac='tel', ph='+226 70 00 00 00')}{textarea(c, 'message', 'Votre message', span='md:col-span-2')}</div>
  {captcha_consent(c, 'répondre à votre message')}{submit('Envoyer')}</form>{success(c, 'Message envoyé', 'Un conseiller vous répond rapidement.')}'''
    return f'''{hero("a", "Services", "Votre compte, <span class='text-mint'>sans vous déplacer</span>", "Application, SMS, Mobile Money et accompagnement.", "images-7.webp", [(None, "Services")], btn("#mobile", "ACEPBF Mobile", "mint", "smartphone") + btn("#signaler", "Signaler un problème", "ghost-dark", "alert-circle"))}
<nav aria-label="Dans cette page" class="sticky top-[72px] z-20 border-b border-black/5 bg-white/95 backdrop-blur"><ul class="wrap no-scrollbar flex gap-1 overflow-x-auto py-2 text-[13px] font-medium">{"".join(f'<li><a href="#{a}" class="flex items-center gap-1.5 whitespace-nowrap rounded-full px-3.5 py-2 hover:bg-mint-soft">{ico(i, "text-brand")}{l}</a></li>' for a, i, l in [("mobile", "smartphone", "ACEPBF Mobile"), ("sms", "bell", "SMS Banking"), ("mobile-money", "wallet", "Mobile Money"), ("accompagnement", "users", "Accompagnement"), ("attestations", "file-text", "Attestations"), ("signaler", "alert-circle", "Signaler un problème"), ("contact", "message-square", "Contact")])}</ul></nav>
{acepbf_mobile()}
<section class="py-9"><div class="wrap space-y-5">{bl}</div></section>
<section id="attestations" class="scroll-mt-24 bg-cream py-9"><div class="wrap">{sec_head("En agence", "Attestations et documents")}<ul class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">{att}</ul><p class="mt-4 text-[12px] text-muted">Aussi : relevés, RIB, ordres de paiement, carnets, dépôt de chèques.</p></div></section>
<section id="signaler" class="scroll-mt-24 py-9"><div class="wrap grid gap-6 lg:grid-cols-[1fr_1.5fr]">
  <div>{sec_head("Signaler un problème", "Un souci ? On s’en occupe.")}<ul class="mt-6 grid grid-cols-3 gap-3">{picto("pen-line", "Vous signalez", size="lg")}{picto("message-square", "N° de suivi par SMS", size="lg")}{picto("check-circle", "Réponse et clôture", size="lg")}</ul><p class="mt-5 text-[13px] text-muted">Ou appelez le <a href="{CONTACT["tel_href"]}" class="font-semibold text-brand">{CONTACT["tel"]}</a>.</p></div>
  <div>{rec_form}</div></div></section>
<section id="contact" class="scroll-mt-24 bg-cream py-9"><div class="wrap grid gap-6 lg:grid-cols-[1fr_1.5fr]">
  <div>{sec_head("Contact", "Écrivez-nous")}<div class="mt-6 grid gap-3">{"".join(f'<a href="{h}" class="flex items-center gap-4 rounded-[24px] bg-white p-4 shadow-card"><span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand text-[22px] text-white">{ico(i)}</span><span><span class="block text-[12px] text-muted">{l}</span><strong class="text-[15px]">{v}</strong></span></a>' for h, i, l, v in [(CONTACT["tel_href"], "phone", "Téléphone", CONTACT["tel"]), (CONTACT["wa_href"], "message-circle", "WhatsApp", CONTACT["mobile"]), ("mailto:" + CONTACT["email_clients"], "mail", "E-mail", CONTACT["email_clients"])])}</div></div>
  <div>{ct_form}</div></div></section>'''

# ================================================================== AGENCES
def agences():
    return f'''{hero("a", "Agences", "11 agences <span class='text-mint'>près de chez vous</span>", f"{CONTACT['horaires']}.", "siege_n-800.webp", [(None, "Agences")])}
{agences_block()}
<section class="pb-9"><div class="wrap grid gap-4 md:grid-cols-3">{"".join(f'<figure class="overflow-hidden rounded-3xl"><img src="{IMG}{i}" alt="{e(a)}" class="aspect-[4/3] w-full object-cover" loading="lazy"><figcaption class="bg-cream px-4 py-2 text-[12px] text-muted">{e(a)}</figcaption></figure>' for i, a in [("siege_n-800.webp", "Siège — Koulouba, Ouagadougou"), ("acepbobo3-1550x700-800.webp", "Bobo-Dioulasso"), ("dedans_acep-1550x700.webp", "Espace d’accueil")])}</div>
<p class="wrap mt-3 text-[12px] text-muted">Liste du site actuel (11 agences). Adresses et positions GPS officielles à fournir par ACEP.</p></section>'''

# ================================================================== QUI SOMMES-NOUS (+ carrières, mentions)
def a_propos():
    q = S.qui('a').replace('sticky top-[76px]', 'sticky top-[72px]')
    car = S.carrieres('a')
    car = car[car.index('</section>') + len('</section>'):]  # sans le bandeau d'en-tête
    car = car.replace('<section id="offres" class="scroll-mt-28', '<section id="carrieres" class="scroll-mt-28', 1)
    legal = f'''<section id="mentions" class="scroll-mt-24 bg-cream py-9"><div class="wrap max-w-[860px]"><h2 class="text-[24px] font-semibold">Mentions légales & confidentialité</h2>
<div class="mt-4 space-y-3 text-[14px] leading-relaxed text-muted"><p>Éditeur : ACEP Burkina SA, institution de microfinance. Siège : {CONTACT["siege"]}. Tél. : {CONTACT["tel"]}. [RCCM, IFU, agrément, directeur de publication à compléter.]</p>
<p>Les données des formulaires servent uniquement à traiter vos demandes, conformément à la réglementation nationale, au cadre UEMOA et au RGPD. Les résultats des simulateurs sont indicatifs et non contractuels. [Textes à valider par le référent conformité.]</p></div></div></section>'''
    return q + car + legal

# ================================================================== DEMANDE (+ suivi)
def demande():
    d = V.demande('a')
    suivi = f'''<section id="suivi" class="scroll-mt-24 py-9"><div class="wrap grid items-center gap-6 lg:grid-cols-[1fr_1fr]">
  <div class="rounded-[28px] bg-white p-6 shadow-card md:p-8"><h2 class="flex items-center gap-3 text-[24px] font-semibold"><span class="grid h-12 w-12 place-items-center rounded-2xl bg-brand text-[22px] text-white">{ico("file-search")}</span>Suivre ma demande</h2>
    <p class="mt-2 text-[14px] text-muted">Saisissez le numéro reçu par SMS.</p>
    <form data-track class="mt-5 flex flex-wrap items-start gap-3"><div data-field class="min-w-[220px] flex-1"><label class="lbl" for="track-ref">Numéro de dossier</label><input id="track-ref" class="fld uppercase tracking-wider" placeholder="ACEP-2026-123456" autocomplete="off"></div><button class="mt-[22px] inline-flex min-h-[48px] items-center gap-2 rounded-full bg-brand px-6 text-[14px] font-semibold text-white">{ico("search")}Suivre</button></form>
    <div data-track-result hidden class="mt-6 rounded-3xl bg-cream p-5"><p class="text-[13px] text-muted">Dossier <strong class="text-ink" data-track-ref></strong> · démonstration</p>
      <ol class="mt-4 grid grid-cols-4 gap-2 text-center text-[11px] font-semibold">{"".join(f'<li class="flex flex-col items-center gap-1.5"><span class="grid h-11 w-11 place-items-center rounded-full {c_} text-[18px]">{ico(i)}</span>{t}</li>' for i, t, c_ in [("check", "Reçue", "bg-brand text-white"), ("hourglass", "En étude", "bg-mint text-brand-deep"), ("check-circle", "Accord", "bg-white text-muted"), ("pen-line", "Signature", "bg-white text-muted")])}</ol></div>
  </div>
  <div class="rounded-[28px] bg-brand p-6 text-white md:p-8"><span class="grid h-14 w-14 place-items-center rounded-2xl bg-mint text-[26px] text-brand-deep">{ico("smartphone")}</span><h2 class="mt-4 text-[24px] font-semibold">Suivez tout sur ACEPBF Mobile</h2><p class="mt-2 text-[14px] text-white/85">L’état de votre demande, à tout moment.</p>{APP_BTN.replace("bg-brand", "bg-mint text-brand-deep").replace("text-white", "")}</div>
</div></section>'''
    return d + suivi

# ================================================================== ACTUALITÉS
def actualites():
    return S.actus('a')
