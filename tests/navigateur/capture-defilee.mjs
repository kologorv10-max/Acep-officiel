// Capture pleine page après défilement (images chargées à la demande comprises).
// node tests/navigateur/capture-defilee.mjs /chemin sortie.png [largeur]
import puppeteer from 'puppeteer-core';
const [chemin, sortie, largeur = '1366'] = process.argv.slice(2);
const b = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe' });
const p = await b.newPage();
const tel = Number(largeur) < 700;
await p.setViewport({ width: Number(largeur), height: 900, isMobile: tel, hasTouch: tel });
await p.goto('http://acep-officiel.test' + chemin, { waitUntil: 'networkidle2' });
await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 500) { window.scrollTo(0, y); await new Promise((r) => setTimeout(r, 120)); } window.scrollTo(0, 0); });
await p.evaluate(() => document.querySelectorAll('img[loading=lazy]').forEach((i) => { i.loading = 'eager'; }));
await new Promise((r) => setTimeout(r, 2500));
await p.screenshot({ path: sortie, fullPage: true });
await b.close();
