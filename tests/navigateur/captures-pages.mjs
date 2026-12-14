// Captures plein écran de pages du site (ordinateur 1366 px et téléphone 390 px), pour un contrôle à l'œil.
// node tests/navigateur/captures-pages.mjs <dossier> [/chemin …]
import puppeteer from 'puppeteer-core';
import fs from 'node:fs';
const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const [dossier, ...chemins] = process.argv.slice(2);
fs.mkdirSync(dossier, { recursive: true });
const nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
try {
  for (const chemin of chemins) {
    for (const [nom, largeur, mobile] of [['pc', 1366, false], ['tel', 390, true]]) {
      const page = await nav.newPage();
      await page.setViewport({ width: largeur, height: 900, isMobile: mobile, hasTouch: mobile, deviceScaleFactor: 1 });
      await page.goto(SITE + chemin, { waitUntil: 'networkidle2', timeout: 60000 });
      await new Promise((r) => setTimeout(r, 600));
      const fichier = `${dossier}/${(chemin.replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '') || 'accueil')}-${nom}.png`;
      await page.screenshot({ path: fichier, fullPage: true });
      await page.close();
    }
  }
} finally { await nav.close(); }
