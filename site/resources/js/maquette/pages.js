/* Scripts propres à une page de la maquette (retirés des vues : pas de script en ligne sur le site). */
/* index.html (fin de page) */
/* Accueil : sur mobile, le carrousel des portraits s'ouvre centré sur le simulateur express */
(() => { const r = document.getElementById('heroRow'), s = document.getElementById('heroSim'); if (!r || !s) return;
  const c = () => { if (innerWidth < 1024) r.scrollLeft = s.offsetLeft - (r.clientWidth - s.clientWidth) / 2; }; c(); addEventListener('load', c); })();

/* a-propos.html */
document.addEventListener('click',e=>{const a=e.target.closest('[data-offre]');if(a){const s=document.getElementById('cand-offre');if(s)s.value=a.dataset.offre;}});
