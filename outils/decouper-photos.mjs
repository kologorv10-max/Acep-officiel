// Photos de la maquette définitive en WebP dans site/public/images/maquette/, à partir des captures du dossier
// Refonte_Acep (1920 × 1080) : la photothèque de « Fondation » (vignettes de 300 px, agence en 1 152 px) quand la photo
// y figure, sinon la photo découpée dans la capture de la page « Acep » (zones arrêtées au-dessus des pastilles,
// légendes et téléphone, que le site redessine en HTML).
// Chaque photo est agrandie deux fois (lissage de qualité) puis rendue plus nette (masque flou) : les captures ne
// donnent pas mieux, et sans cela le navigateur agrandissait lui-même les petites découpes, d'où des photos floues.
// Usage (depuis la racine) : node outils/decouper-photos.mjs "<dossier Refonte_Acep>"
// Le dossier source est lu seulement. Photos générées ou Freepik (licence gratuite, attribution requise).
import { createRequire } from 'node:module';
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';

const require = createRequire(new URL('../site/package.json', import.meta.url));
const puppeteer = require('puppeteer-core');

// Photothèque (Fondation, capture 162735) : vignettes de 300 × 300, colonnes x = 24, 340, 656… ; lignes y = 74, 390, 706
const vignette = (x, y) => ['Fondation', '162735', x, y, 300, 300];

// nom : [dossier, capture, x, y, largeur, hauteur, (option) retouche]
const PHOTOS = {
  // Accueil, « Une offre pour chaque métier »
  'offre-commerce': vignette(24, 74),
  'offre-artisanat': vignette(1288, 74),
  'offre-agriculture': vignette(24, 390),
  'offre-pme': vignette(24, 706),
  'offre-epargne': vignette(340, 74),
  // Accueil, ACEPBF Mobile : photo carrée entière (460 px dans la maquette) ; la partie cachée par le téléphone vient
  // de la vignette de la photothèque, le reste de la capture
  'mobile-cliente': ['Acep', '154314', 1092, 80, 460, 460, 'mobile'],
  // Accueil, cartes des agences : la façade en grand (Fondation), bande du bas (portes, cliente, motos) au format 2:1
  'agence-facade': ['Fondation', '162759', 384, 400, 1152, 576],
  // Page Crédit, « Choisissez votre crédit » (TPE = même photo que l'offre Commerce, en grand)
  'credit-tpe': vignette(24, 74),
  'credit-pme': ['Acep', '154819', 777, 553, 366, 140],
  'credit-equipement': ['Acep', '154819', 1185, 553, 350, 140],
  'credit-agricole': ['Acep', '154902', 369, 36, 366, 140],
  'credit-cautions': ['Acep', '154902', 777, 36, 366, 140],
  // Accueil, témoignage sur téléphone (photo du salon)
  'temoignage-salon': ['Acep', '155459', 788, 215, 344, 235],
  // Fiche Crédit TPE, bandeau (au-dessus de la légende)
  'fiche-commercante': ['Acep', '155009', 1060, 124, 512, 412],
  // Portraits des visages (bandeau de l'accueil, témoignages, « Et si le prochain visage… ») : photos du site
  'visage-ousmane': ['site', 'ousmane.jpg', 0, 0, 300, 366],
  'visage-mariam': ['site', 'mariam.jpg', 0, 0, 300, 464],
  'visage-fatou': ['site', 'fatou.jpg', 0, 0, 302, 464],
  'visage-karim': ['site', 'karim.jpg', 0, 0, 302, 366],
  'visage-elhadj': ['site', 'elhadj.jpg', 0, 0, 0, 0],
};

const racine = process.argv[2];
const sortie = new URL('../site/public/images/maquette/', import.meta.url);
mkdirSync(sortie, { recursive: true });

const nav = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const page = await nav.newPage();
const captures = {};
const charger = (dossier, heure) => captures[dossier + heure] ??= dossier === 'site'
  ? 'data:image/jpeg;base64,' + readFileSync(new URL(`../site/public/images/${heure}`, import.meta.url)).toString('base64')
  : 'data:image/png;base64,' + readFileSync(join(racine, dossier, `Capture d'écran 2026-12-10 ${heure}.png`)).toString('base64');
const mobileVignette = charger('Fondation', '162735');

for (const [nom, [dossier, heure, x, y, l, h, retouche]] of Object.entries(PHOTOS)) {
  const url = await page.evaluate(async (src, x, y, l, h, retouche, vignette) => {
    const image = async s => { const i = new Image(); i.src = s; await i.decode(); return i; };
    const img = await image(src);
    if (!l) { l = img.naturalWidth; h = img.naturalHeight; }   // photo entière
    const base = document.createElement('canvas'); base.width = l; base.height = h;
    const g = base.getContext('2d'); g.imageSmoothingQuality = 'high';
    if (retouche === 'mobile') {
      // Vignette (même cadrage) agrandie dessous, capture par-dessus sauf sous le téléphone et dans les coins arrondis
      g.drawImage(await image(vignette), 340, 390, 300, 300, 0, 0, l, h);
      g.save(); g.beginPath(); g.roundRect(3, 3, l - 6, h - 6, 27); g.rect(0, 52, 132, 324); g.clip('evenodd');
      g.drawImage(img, x, y, l, h, 0, 0, l, h); g.restore();
    } else g.drawImage(img, x, y, l, h, 0, 0, l, h);
    // Agrandissement × 2 (grande photo : réduite à 900 px de large), puis netteté : image + 0,7 × (image − image floutée)
    const k = l >= 800 ? 900 / l : 2, c = document.createElement('canvas'); c.width = Math.round(l * k); c.height = Math.round(h * k);
    const gc = c.getContext('2d'); gc.imageSmoothingQuality = 'high'; gc.drawImage(base, 0, 0, c.width, c.height);
    const flou = document.createElement('canvas'); flou.width = c.width; flou.height = c.height;
    const gf = flou.getContext('2d'); gf.filter = 'blur(1.4px)'; gf.drawImage(c, 0, 0);
    const a = gc.getImageData(0, 0, c.width, c.height), b = gf.getImageData(0, 0, c.width, c.height).data, d = a.data;
    for (let n = 0; n < d.length; n += 4) for (let m = 0; m < 3; m++) d[n + m] = Math.max(0, Math.min(255, d[n + m] + 0.7 * (d[n + m] - b[n + m])));
    gc.putImageData(a, 0, 0);
    return c.toDataURL('image/webp', 0.88);
  }, charger(dossier, heure), x, y, l, h, retouche ?? null, mobileVignette);
  writeFileSync(new URL(`${nom}.webp`, sortie), Buffer.from(url.split(',')[1], 'base64'));
}
await nav.close();
console.log(`${Object.keys(PHOTOS).length} photos écrites dans site/public/images/maquette/`);
