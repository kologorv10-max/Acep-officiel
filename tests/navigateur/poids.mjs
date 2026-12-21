// Poids et vitesse d'une page sur téléphone en 3G lente (400 Ko/s ÷ 8, 400 ms) : node tests/navigateur/poids.mjs [/chemin]
import puppeteer from 'puppeteer-core';
const nav = await puppeteer.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
const p = await nav.newPage(); await p.setViewport({ width: 390, height: 844, isMobile: true, deviceScaleFactor: 2 });
const c = await p.createCDPSession(); await c.send('Network.enable'); await c.send('Network.setCacheDisabled', { cacheDisabled: true });
await c.send('Network.emulateNetworkConditions', { offline: false, latency: 400, downloadThroughput: 50000, uploadThroughput: 50000 });
let n = 0, o = 0; const t = {}; const noms = {}; c.on('Network.responseReceived', (e) => { noms[e.requestId] = [e.type, e.response.url]; if (e.type === 'Document') console.log('HTML :', e.response.headers['Content-Encoding'] || 'non compressé'); }); const gros = [];
c.on('Network.loadingFinished', (e) => { n++; o += e.encodedDataLength; const [k, u] = noms[e.requestId] || []; t[k] = (t[k] || 0) + Math.round(e.encodedDataLength / 1024); gros.push([Math.round(e.encodedDataLength / 1024), u?.split('/').slice(3).join('/')]); });
const d = Date.now(); await p.goto('http://acep-officiel.test' + (process.argv[2] || '/'), { waitUntil: 'load', timeout: 120000 });
const fcp = await p.evaluate(() => performance.getEntriesByName('first-contentful-paint')[0]?.startTime);
console.log('FCP', Math.round(fcp), 'ms · load', Date.now() - d, 'ms ·', n, 'requêtes ·', Math.round(o / 1024), 'Ko', t); gros.sort((a, b) => b[0] - a[0]); console.log(gros.slice(0, 12).map((x) => x.join(' ')).join('\n'));
await nav.close();
