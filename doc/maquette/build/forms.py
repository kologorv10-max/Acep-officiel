# -*- coding: utf-8 -*-
"""Champs de formulaire accessibles (label, aide, erreur), captcha, consentement, accusé de réception."""
from html import escape as e
from kit import ico
from data import AGENCES, CONTACT

def _id(form, name): return f'{form}-{name}'

def field(form, name, label, type='text', req=True, hint='', ph='', ac='', span='', val='', extra=''):
    i = _id(form, name)
    r = ' required' if req else ''
    return f'''<div data-field class="{span}"><label class="lbl" for="{i}">{e(label)}{' <span class="req" aria-hidden="true">*</span>' if req else ' <span class="text-muted font-normal">(facultatif)</span>'}</label>
<input class="fld" id="{i}" name="{name}" type="{type}"{r}{f' placeholder="{e(ph)}"' if ph else ''}{f' autocomplete="{ac}"' if ac else ''}{f' value="{e(val)}"' if val else ''} {extra}>{f'<p class="hint">{hint}</p>' if hint else ''}</div>'''

def select(form, name, label, options, req=True, span='', hint='', first='Choisir…'):
    i = _id(form, name)
    opts = (f'<option value="">{first}</option>' if first else '') + ''.join(
        f'<option value="{e(v)}">{e(l)}</option>' if not isinstance(v, tuple) else '' for v, l in options)
    return f'''<div data-field class="{span}"><label class="lbl" for="{i}">{e(label)}{' <span class="req" aria-hidden="true">*</span>' if req else ''}</label>
<select class="fld" id="{i}" name="{name}"{' required' if req else ''}>{opts}</select>{f'<p class="hint">{hint}</p>' if hint else ''}</div>'''

def textarea(form, name, label, req=True, rows=4, span='', ph=''):
    i = _id(form, name)
    return f'''<div data-field class="{span}"><label class="lbl" for="{i}">{e(label)}{' <span class="req" aria-hidden="true">*</span>' if req else ''}</label>
<textarea class="fld" id="{i}" name="{name}" rows="{rows}"{' required' if req else ''}{f' placeholder="{e(ph)}"' if ph else ''} minlength="{10 if req else 0}"></textarea></div>'''

def upload(form, name, label, req=False, accept='.pdf,.jpg,.jpeg,.png', mb=5, span=''):
    i = _id(form, name)
    return f'''<div data-field class="{span}"><span class="lbl" id="{i}-lbl">{e(label)}{' <span class="req" aria-hidden="true">*</span>' if req else ' <span class="text-muted font-normal">(facultatif)</span>'}</span>
<label for="{i}" class="mt-1.5 flex cursor-pointer items-center gap-3 rounded-xl border border-dashed border-brand/40 bg-mint-soft/50 px-4 py-3 text-[13px] hover:bg-mint-soft">
<span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white text-brand">{ico("upload")}</span>
<span><span class="font-semibold text-brand">Joindre un fichier</span><br><span class="text-[12px] text-muted" data-file-name="{name}">Aucun fichier choisi</span></span></label>
<input class="sr-only" id="{i}" name="{name}" type="file" accept="{accept}" data-max-mb="{mb}"{' required' if req else ''} aria-labelledby="{i}-lbl">
<p class="hint">Formats : {accept.replace(",", ", ")} · {mb} Mo maximum.</p></div>'''

def agence_select(form, span='', req=True):
    opts = [(a['id'], f"{a['ville']} — {a['nom']}{' (siège)' if a.get('siege') else ''}") for a in AGENCES]
    return select(form, 'agence', 'Agence la plus proche de vous', opts, req=req, span=span)

def captcha_consent(form, purpose):
    return f'''<div class="space-y-4 rounded-2xl bg-cream p-4">
<div data-field><label class="flex items-start gap-3 text-[13px] leading-relaxed"><input type="checkbox" name="consentement" required class="mt-0.5 h-5 w-5 shrink-0 accent-[#02564A]" data-msg="Votre accord est nécessaire pour traiter votre demande.">
<span>J’accepte qu’ACEP Burkina traite ces informations pour {purpose}, conformément à la <a href="mentions-legales.html#confidentialite" class="font-semibold text-brand underline">politique de confidentialité</a>. <span class="req" aria-hidden="true">*</span></span></label></div>
<div data-field class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-black/10 bg-white p-3">
<label class="flex items-center gap-3 text-[14px]"><input type="checkbox" name="captcha" required class="h-6 w-6 accent-[#02564A]" data-msg="Merci de confirmer que vous n’êtes pas un robot.">Je ne suis pas un robot</label>
<span class="text-[10px] text-muted">Emplacement du captcha (reCAPTCHA / hCaptcha)</span></div>
<p class="text-[11px] text-muted"><span class="req">*</span> Champs obligatoires. Vos informations sont conservées en cas d’erreur de saisie.</p>
<p data-form-alert hidden role="alert" class="rounded-xl bg-[#FEF3F2] px-4 py-3 text-[13px] font-medium text-[#B42318]"></p></div>'''

def success(form_id, title, text, extra=''):
    return f'''<div data-success hidden class="rounded-3xl bg-mint-soft p-8 text-center" role="status">
<span class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-brand text-[28px] text-white">{ico("check")}</span>
<h3 class="mt-5 text-[24px] font-semibold text-ink">{title}</h3>
<p class="mx-auto mt-3 max-w-[520px] text-[14px] leading-relaxed text-muted">{text}</p>
<p class="mx-auto mt-5 inline-flex flex-wrap items-center gap-2 rounded-full bg-white px-5 py-2.5 text-[14px]">Votre numéro : <strong class="font-semibold text-brand" data-ref></strong></p>
<p class="mt-2 text-[11px] text-muted">Enregistré le <span data-when></span> · un accusé de réception vous est envoyé par e-mail ou SMS.</p>
{extra}
<button type="button" data-reset-form="#{form_id}" class="mt-6 rounded-full border border-brand px-5 py-2.5 text-[13px] font-semibold text-brand hover:bg-brand hover:text-white">Faire une autre demande</button>
</div>'''

APP_BTN = f'<a href="{CONTACT["app"]}" class="mt-4 inline-flex items-center gap-2 rounded-full bg-brand px-5 py-2.5 text-[13px] font-semibold text-white">{ico("smartphone")}Suivre ma demande sur ACEPBF Mobile</a>'

def submit(label, icon='send'):
    return f'<button type="submit" class="group inline-flex min-h-[50px] items-center gap-2 rounded-full bg-brand px-7 text-[14px] font-semibold text-white transition hover:bg-brand-deep">{e(label)}{ico(icon)}</button>'
