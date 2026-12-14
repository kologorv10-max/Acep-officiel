// Relève les textes traduits par les scripts du site (étape 6c) : premiers arguments de traduire('…') et sujets de
// l'assistant (tableau SUG) dans resources/js/maquette/site.js → resources/js/maquette/textes.json (clés à envoyer aux
// scripts, traductions dans lang/en.json). À relancer après toute modification des textes des scripts :
//   node doc/outils/textes-scripts.cjs        (depuis la racine ; un test PHP vérifie que la liste est à jour)
const fs = require('fs');
const path = require('path');
const racine = path.join(__dirname, '..', '..');
const js = fs.readFileSync(path.join(racine, 'resources/js/maquette/site.js'), 'utf8');
const cles = new Set();
for (const m of js.matchAll(/traduire\('((?:[^'\\]|\\.)*)'/g)) cles.add(m[1].replace(/\\'/g, "'"));
const sug = js.match(/const SUG = (\[.*?\])\.map/s);
if (sug) for (const m of sug[1].matchAll(/'((?:[^'\\]|\\.)*)'/g)) cles.add(m[1]);
const liste = [...cles].sort((a, b) => a.localeCompare(b, 'fr'));
fs.writeFileSync(path.join(racine, 'resources/js/maquette/textes.json'), JSON.stringify(liste, null, 2) + '\n');
console.log(liste.length + ' textes des scripts');
