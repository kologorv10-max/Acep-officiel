/* Scripts propres à une page de la maquette (retirés des vues : pas de script en ligne sur le site). */
/* index.html (fin de page) */
/* a-propos.html */
document.addEventListener('click',e=>{const a=e.target.closest('[data-offre]');if(a){const s=document.getElementById('cand-offre');if(s)s.value=a.dataset.offre;}});
