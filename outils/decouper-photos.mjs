// Découpe les photos de la maquette définitive (captures du dossier Refonte_Acep/Acep, 1920 × 1080)
// en WebP dans site/public/images/maquette/. Les zones s'arrêtent au-dessus des éléments posés sur les photos
// (pastilles, légendes, téléphone) : le site les redessine en HTML.
// Usage (depuis la racine) : node outils/decouper-photos.mjs "<dossier Acep>"
// Le dossier source est lu seulement. Photos générées ou Freepik (licence gratuite, attribution requise).
import { createRequire } from 'node:module';
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';
import { join } from 'node:path';

const require = createRequire(new URL('../site/package.json', import.meta.url));
const puppeteer = require('puppeteer-core');

// nom : [capture, x, y, largeur, hauteur]
const PHOTOS = {
  // Accueil, « Une offre pour chaque métier »
  'offre-commerce': ['154230', 364, 223, 216, 133],
  'offre-artisanat': ['154230', 609, 223, 216, 133],
  'offre-agriculture': ['154230', 853, 223, 216, 133],
  'offre-pme': ['154230', 1098, 223, 216, 133],
  'offre-epargne': ['154230', 1342, 223, 215, 133],
  // Accueil, ACEPBF Mobile (à droite du téléphone)
  'mobile-cliente': ['154314', 1214, 84, 326, 440],
  // Accueil, cartes des agences (sous la pastille « Ouvert »)
  'agence-facade': ['154354', 329, 108, 392, 152],
  // Page Crédit, « Choisissez votre crédit »
  'credit-tpe': ['154819', 369, 553, 366, 140],
  'credit-pme': ['154819', 777, 553, 366, 140],
  'credit-equipement': ['154819', 1185, 553, 350, 140],
  'credit-agricole': ['154902', 369, 36, 366, 140],
  'credit-cautions': ['154902', 777, 36, 366, 140],
  // Accueil, témoignage sur téléphone (photo du salon)
  'temoignage-salon': ['155459', 788, 215, 344, 235],
  // Fiche Crédit TPE, bandeau (au-dessus de la légende)
  'fiche-commercante': ['155009', 1060, 124, 512, 412],
};

const dossier = process.argv[2];
const sortie = new URL('../site/public/images/maquette/', import.meta.url);
mkdirSync(sortie, { recursive: true });

const nav = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const page = await nav.newPage();
const captures = {};
for (const [nom, [heure, x, y, l, h]] of Object.entries(PHOTOS)) {
  captures[heure] ??= 'data:image/png;base64,' + readFileSync(join(dossier, `Capture d'écran 2026-12-10 ${heure}.png`)).toString('base64');
  const url = await page.evaluate(async (src, x, y, l, h) => {
    const img = new Image(); img.src = src; await img.decode();
    const c = document.createElement('canvas'); c.width = l; c.height = h;
    c.getContext('2d').drawImage(img, x, y, l, h, 0, 0, l, h);
    return c.toDataURL('image/webp', 0.9);
  }, captures[heure], x, y, l, h);
  writeFileSync(new URL(`${nom}.webp`, sortie), Buffer.from(url.split(',')[1], 'base64'));
}
await nav.close();
console.log(`${Object.keys(PHOTOS).length} photos écrites dans site/public/images/maquette/`);
