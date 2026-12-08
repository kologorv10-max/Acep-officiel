{{-- Pied de page (maquette officielle v2) --}}
<footer class="bg-brand-deep text-white">
  <div class="wrap pb-6 pt-10">
    <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-[1.5fr_1fr_1fr_1fr_1.1fr]">
      <div>
        <img src="{{ asset('images/logo-acep-blanc.png') }}" alt="ACEP — La réussite à portée de main" width="146" height="55" class="h-[44px] w-auto">
        <ul class="mt-5 space-y-2.5 text-[14px]">
          <li><a href="{{ $parametres->telephoneLien() }}" class="flex items-center gap-3 font-semibold hover:text-mint"><span class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-mint"><i class="ico " data-icon="phone"></i></span>{{ $parametres->telephone }}</a></li>
          <li><a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" class="flex items-center gap-3 font-semibold hover:text-mint"><span class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-mint"><i class="ico " data-icon="message-circle"></i></span>WhatsApp {{ $parametres->whatsapp }}</a></li>
          <li class="flex items-center gap-3"><span class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-mint"><i class="ico " data-icon="clock"></i></span><span data-i18n="top.hours">{{ $parametres->horairesCourts() }}</span></li>
          <li class="flex items-start gap-3 text-[12px] text-white/80"><span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white/10 text-mint"><i class="ico " data-icon="map-pin"></i></span><span class="pt-1">Siège : En face du Commissariat central de police, Ouagadougou (agence de Koulouba)</span></li>
        </ul>
      </div>
      <nav aria-label="Crédit"><p class="eyebrow text-mint">Crédit</p><ul class="mt-3 space-y-2 text-[13px] text-white/85"><li><a href="{{ url('/produits/credit-tpe') }}" class="inline-flex items-center gap-2 hover:text-white">Crédit TPE</a></li><li><a href="{{ url('/produits/credit-pme') }}" class="inline-flex items-center gap-2 hover:text-white">Crédit PME</a></li><li><a href="{{ url('/produits/cautions') }}" class="inline-flex items-center gap-2 hover:text-white">Cautions et garanties</a></li><li><a href="{{ url('/credit') }}#simulateur" class="inline-flex items-center gap-2 hover:text-white">Simulateur</a></li></ul></nav>
      <nav aria-label="Épargne & services"><p class="eyebrow text-mint">Épargne & services</p><ul class="mt-3 space-y-2 text-[13px] text-white/85"><li><a href="{{ url('/epargne') }}" class="inline-flex items-center gap-2 hover:text-white">Épargne</a></li><li><a href="{{ url('/services') }}#mobile" class="inline-flex items-center gap-2 hover:text-white">ACEPBF Mobile</a></li><li><a href="{{ url('/produits/sms-banking') }}" class="inline-flex items-center gap-2 hover:text-white">SMS Banking</a></li><li><a href="{{ url('/services') }}#accompagnement" class="inline-flex items-center gap-2 hover:text-white">Accompagnement</a></li></ul></nav>
      <nav aria-label="ACEP"><p class="eyebrow text-mint">ACEP</p><ul class="mt-3 space-y-2 text-[13px] text-white/85"><li><a href="{{ url('/qui-sommes-nous') }}" class="inline-flex items-center gap-2 hover:text-white">Qui sommes-nous</a></li><li><a href="{{ url('/agences') }}" class="inline-flex items-center gap-2 hover:text-white">Agences</a></li><li><a href="{{ url('/actualites') }}" class="inline-flex items-center gap-2 hover:text-white">Actualités</a></li><li><a href="{{ url('/faq') }}" class="inline-flex items-center gap-2 hover:text-white">Questions fréquentes</a></li><li><a href="{{ url('/documents') }}" class="inline-flex items-center gap-2 hover:text-white">Documents</a></li><li><a href="{{ url('/contact') }}" class="inline-flex items-center gap-2 hover:text-white">Contact</a></li><li><a href="{{ url('/recrutements') }}" class="inline-flex items-center gap-2 hover:text-white"><i class="ico text-mint" data-icon="briefcase"></i>Recrutements</a></li><li><a href="{{ url('/contact') }}#signaler" class="inline-flex items-center gap-2 hover:text-white"><i class="ico text-mint" data-icon="alert-circle"></i>Signaler un problème</a></li><li><a href="{{ url('/demande') }}#suivi" class="inline-flex items-center gap-2 hover:text-white"><i class="ico text-mint" data-icon="file-search"></i>Suivre ma demande</a></li></ul></nav>
      <div>
        <p class="eyebrow text-mint" data-i18n="footer.app">Suivez votre demande avec ACEPBF Mobile</p>
        <div class="mt-3 grid gap-2">
          <a href="{{ $parametres->application_android }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-2 hover:bg-white/15"><i class="ico text-[22px] text-mint" data-icon="smartphone"></i><span class="text-[11px] leading-tight text-white/80">Télécharger sur<br><strong class="text-[14px] text-white">Google Play</strong></span></a>
          <a href="{{ $parametres->application_ios }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-2xl bg-white/10 px-4 py-2 hover:bg-white/15"><i class="ico text-[22px] text-mint" data-icon="smartphone"></i><span class="text-[11px] leading-tight text-white/80">Télécharger sur<br><strong class="text-[14px] text-white">App Store</strong></span></a>
        </div>
        <div class="mt-4 flex gap-2" aria-label="Réseaux sociaux">
          <a href="{{ $parametres->facebook }}" target="_blank" rel="noopener" aria-label="Facebook (nouvel onglet)" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 hover:bg-mint hover:text-brand-deep"><i class="ico " data-icon="facebook"></i></a>
          <a href="{{ $parametres->whatsappLien() }}" target="_blank" rel="noopener" aria-label="WhatsApp (nouvel onglet)" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 hover:bg-mint hover:text-brand-deep"><i class="ico " data-icon="message-circle"></i></a>
        </div>
      </div>
    </div>
    <div class="mt-8 flex flex-col gap-2 border-t border-white/15 pt-5 text-[11px] text-white/70 md:flex-row md:items-center md:justify-between">
      <p>© 2026 ACEP Burkina SA · <a href="{{ url('/mentions-legales') }}" class="hover:text-white" data-i18n="footer.legal">Mentions légales</a> · <a href="{{ url('/confidentialite') }}" class="hover:text-white" data-i18n="footer.privacy">Confidentialité</a></p>
      <p class="flex items-center gap-1"><i class="ico " data-icon="globe"></i><button type="button" data-lang="fr" class="px-1">FR</button>|<button type="button" data-lang="en" class="px-1">EN</button></p>
    </div>
  </div>
</footer>
