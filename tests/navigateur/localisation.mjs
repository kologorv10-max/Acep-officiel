/**
 * « Trouver l'agence la plus proche » (page Agences) : site en http (le navigateur refuse la position), position
 * refusée par le visiteur, position accordée (Ouagadougou, près du siège). Message clair dans chaque cas.
 *   node tests/navigateur/localisation.mjs
 */
import puppeteer from 'puppeteer-core';

const SITE = process.env.SITE || 'http://acep-officiel.test';
const CHROME = process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
let echecs = 0;
const verifier = (v, l, d = '') => { if (!v) echecs++; console.log(`${v ? 'ok   ' : 'ÉCHEC'}  ${l} ${v ? '' : JSON.stringify(d)}`); };
const message = async (p) => {
  await p.goto(SITE + '/agences', { waitUntil: 'networkidle2' });
  await p.evaluate(() => [...document.querySelectorAll('[data-ag-proche], [data-ag-near]')].find((b) => b.offsetParent).click());
  await new Promise((r) => setTimeout(r, 2500));
  return p.evaluate(() => [...document.querySelectorAll('[data-ag-status]')].map((s) => s.textContent.trim()).filter(Boolean).join(' | '));
};

// 1. Site en http : le navigateur ne donne pas la position
let nav = await puppeteer.launch({ executablePath: CHROME, headless: true });
let m = await message(await nav.newPage());
verifier(/https/.test(m), 'site en http : l’explication parle du site sécurisé', m);
await nav.close();

// 2 et 3. Site traité comme sécurisé (comme acep.bf en https)
nav = await puppeteer.launch({ executablePath: CHROME, headless: true, args: [`--unsafely-treat-insecure-origin-as-secure=${SITE}`] });
const ctx = nav.defaultBrowserContext();
const p = await nav.newPage();
await ctx.overridePermissions(SITE, []);
m = await message(p);
verifier(/autorisé/.test(m) && /ville/.test(m), 'position refusée : comment l’autoriser, ou choisir une ville', m);
await ctx.overridePermissions(SITE, ['geolocation']);
await p.setGeolocation({ latitude: 12.3686, longitude: -1.5275 });
m = await message(p);
verifier(/Agence la plus proche : .+ \(≈ \d+(,\d)? km\)/.test(m), 'position accordée : agence la plus proche, distance à la française', m);
await nav.close();
console.log(echecs ? `\n${echecs} échec(s)` : '\nTout est bon.');
process.exit(echecs ? 1 : 0);
