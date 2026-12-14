{{-- Assistant du site : réponses de la FAQ données par le serveur (AssistantController, App\Support\Assistant), script initChat de site.js --}}
<div id="chatbot" class="fixed bottom-[84px] right-4 z-30 lg:bottom-6 lg:right-6">
  <div id="chatPanel" hidden role="dialog" aria-label="{{ __('Assistant ACEP') }}" class="mb-3 flex h-[440px] max-h-[65vh] w-[340px] max-w-[calc(100vw-32px)] flex-col overflow-hidden rounded-3xl bg-white shadow-pop">
    <div class="flex items-center justify-between bg-brand px-4 py-3 text-white"><p class="flex items-center gap-2 text-[14px] font-semibold"><i class="ico " data-icon="bot"></i><span data-i18n="chat.title">{{ __('Assistant ACEP') }}</span></p><button id="chatClose" type="button" class="grid h-9 w-9 place-items-center rounded-full hover:bg-white/10" aria-label="{{ __('Fermer') }}"><i class="ico " data-icon="x"></i></button></div>
    <div id="chatLog" class="flex-1 space-y-2 overflow-y-auto p-4" aria-live="polite"></div>
    <form id="chatForm" class="flex gap-2 border-t border-black/5 p-3">@csrf<label class="sr-only" for="chatIn">{{ __('Votre question') }}</label><input id="chatIn" class="fld !mt-0 !min-h-[42px] !py-2 text-[13px]" placeholder="{{ __('Votre question…') }}" autocomplete="off"><button class="grid h-[42px] w-[42px] shrink-0 place-items-center rounded-full bg-brand text-white" aria-label="{{ __('Envoyer') }}"><i class="ico " data-icon="send"></i></button></form>
  </div>
  <button id="chatBtn" type="button" aria-expanded="false" aria-controls="chatPanel" class="ml-auto grid h-12 w-12 place-items-center rounded-full bg-mint text-[22px] text-brand-deep shadow-pop transition hover:scale-105" aria-label="{{ __('Ouvrir l’assistant ACEP') }}"><i class="ico " data-icon="message-circle"></i></button>
</div>
