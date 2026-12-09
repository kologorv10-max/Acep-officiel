/*
 * Rend modifiables (Réglages › Textes du site) et traduisibles (version anglaise, étape 6) les textes d'une vue Blade.
 * Repris du projet Acep-Burkina (outils/traduire-blade.js), avec l'attribut data-msg (messages des formulaires).
 *
 * Chaque texte entre balises et chaque attribut aria-label / title / placeholder / alt / data-titre / data-msg est
 * entouré de {{ __('…') }} ; les expressions Blade qu'il contient deviennent des paramètres (:n, :n2…).
 * Les directives (@if, @include…), les blocs <script> / <style> / @php et les textes sans lettre
 * sont laissés tels quels. Les clés sont le texte français d'origine.
 *
 * Modifie sur place les vues données (diff à relire) ; ne pas l'appliquer aux gabarits des pages reprises dans
 * l'éditeur (resources/views/pages, produits/corps, partials/bandeau, partials/fiche/pieces) :
 *   node outils/traduire-blade.cjs site/resources/views/partials/pied.blade.php …
 */
const fs = require('fs');

const ENTITES = { amp: '&', nbsp: ' ', lt: '<', gt: '>', quot: '"', apos: "'", rsquo: '’', lsquo: '‘', laquo: '«', raquo: '»', hellip: '…', ndash: '–', mdash: '—', eacute: 'é', egrave: 'è', agrave: 'à', ccedil: 'ç', ecirc: 'ê', rarr: '→', larr: '←', times: '×', middot: '·', thinsp: ' ', euro: '€', copy: '©', shy: '' };
const decoder = t => t
  .replace(/&#(\d+);/g, (_, n) => String.fromCodePoint(+n))
  .replace(/&#x([0-9a-f]+);/gi, (_, n) => String.fromCodePoint(parseInt(n, 16)))
  .replace(/&([a-z]+);/g, (m, e) => ENTITES[e] ?? m);
const chainePhp = t => "'" + t.replace(/\\/g, '\\\\').replace(/'/g, "\\'") + "'";

// Fin d'une parenthèse équilibrée à partir de `i` (qui pointe sur « ( »), chaînes PHP comprises
function finParenthese(s, i) {
  let profondeur = 0, chaine = null;
  for (; i < s.length; i++) {
    const c = s[i];
    if (chaine) { if (c === '\\') i++; else if (c === chaine) chaine = null; continue; }
    if (c === "'" || c === '"') chaine = c;
    else if (c === '(') profondeur++;
    else if (c === ')' && --profondeur === 0) return i + 1;
  }
  return -1;
}

const ECHO = '\u0001', DIRECTIVE = '\u0002', OPAQUE = '\u0003';

/** Remplace les morceaux à ne pas toucher par des repères sans « < » ni « > ». */
function masquer(blade) {
  const morceaux = [];
  const repere = (type, texte) => { morceaux.push(texte); return type + (morceaux.length - 1) + type; };
  let s = blade
    .replace(/\{\{--[\s\S]*?--\}\}/g, m => repere(OPAQUE, m))
    .replace(/<(script|style)\b[\s\S]*?<\/\1>/gi, m => repere(OPAQUE, m))
    .replace(/@php\b(?!\s*\()[\s\S]*?@endphp/g, m => repere(OPAQUE, m))
    .replace(/<svg\b[\s\S]*?<\/svg>/gi, m => repere(OPAQUE, m))
    .replace(/\{!![\s\S]*?!!\}/g, m => repere(ECHO, m))
    .replace(/\{\{[\s\S]*?\}\}/g, m => repere(ECHO, m));
  // Directives : @nom ou @nom(...) (parenthèses équilibrées) ; @@ et adresses e-mail exclues
  let sortie = '';
  for (let i = 0; i < s.length;) {
    const m = /(^|[^\w@])@([a-zA-Z]+)/.exec(s.slice(i));
    if (!m) { sortie += s.slice(i); break; }
    const debut = i + m.index + m[1].length;
    let fin = debut + 1 + m[2].length;
    const espaces = /^\s*/.exec(s.slice(fin))[0].length;
    if (s[fin + espaces] === '(') { const f = finParenthese(s, fin + espaces); if (f > 0) fin = f; }
    sortie += s.slice(i, debut) + repere(DIRECTIVE, s.slice(debut, fin));
    i = fin;
  }
  return { s: sortie, morceaux };
}

const reEcho = new RegExp(`${ECHO}(\\d+)${ECHO}`, 'g');
const reTout = new RegExp(`([${ECHO}${DIRECTIVE}${OPAQUE}])(\\d+)\\1`, 'g');
// Les morceaux peuvent en contenir d'autres (directive masquée avant les echos qu'elle contient)
const restaurer = (s, morceaux) => {
  for (let avant = null; avant !== s;) { avant = s; s = s.replace(reTout, (_, __, n) => morceaux[+n]); }
  return s;
};

/** Expression {{ __('…', [...]) }} pour un texte (repères d'echo → paramètres). */
function expression(texte, morceaux, cles, brut = false) {
  const params = [];
  const cle = decoder(texte.replace(reEcho, (_, n) => {
    const echo = morceaux[+n];
    const code = echo.startsWith('{!!') ? echo.slice(3, -3).trim() : echo.slice(2, -2).trim();
    if (echo.startsWith('{!!')) brut = true;
    const nom = params.length ? 'n' + (params.length + 1) : 'n';
    params.push(`'${nom}' => ${code}`);
    return ':' + nom;
  })).replace(/\s+/g, ' ');
  cles.add(cle);
  const appel = `__(${chainePhp(cle)}${params.length ? ', [' + params.join(', ') + ']' : ''})`;
  return brut ? `{!! ${appel} !!}` : `{{ ${appel} }}`;
}

const aTraduire = t => /\p{L}/u.test(decoder(t.replace(reTout, '')).replace(/&[a-z]+;/g, ''));

/** Traduit un texte entre balises, découpé autour des directives. */
function traduireTexte(texte, morceaux, cles) {
  return texte.split(new RegExp(`([${DIRECTIVE}${OPAQUE}]\\d+[${DIRECTIVE}${OPAQUE}])`)).map(segment => {
    if (segment.startsWith(DIRECTIVE) || segment.startsWith(OPAQUE) || !aTraduire(segment)) return segment;
    // Un echo seul dans un segment (variable déjà traduite ou donnée de la base) n'est pas une clé
    const m = /^(\s*)([\s\S]*?)(\s*)$/.exec(segment);
    if (new RegExp(`^${ECHO}\\d+${ECHO}$`).test(m[2])) return segment;
    // Les {!! !!} (HTML voulu) restent hors de la clé, le texte autour est traduit morceau par morceau
    if (/\{!!/.test(m[2].replace(reEcho, (_, n) => morceaux[+n]))) {
      return m[1] + m[2].split(new RegExp(`(${ECHO}\\d+${ECHO})`)).map(p =>
        p.startsWith(ECHO) && morceaux[+p.slice(1, -1)].startsWith('{!!') ? p
          : aTraduire(p) ? p.replace(/^(\s*)([\s\S]*?)(\s*)$/, (_, a, t, b) => a + expression(t, morceaux, cles) + b) : p
      ).join('') + m[3];
    }
    return m[1] + expression(m[2], morceaux, cles) + m[3];
  }).join('');
}

function traduire(blade) {
  const cles = new Set();
  const { s, morceaux } = masquer(blade);
  let r = s
    // Textes entre balises
    .replace(/>([^<>]+)</g, (_, t) => '>' + traduireTexte(t, morceaux, cles) + '<')
    // Attributs lisibles
    .replace(/(\s(?:aria-label|title|placeholder|alt|data-titre|data-msg)=")([^"]*)"/g, (m, a, v) =>
      aTraduire(v) && !new RegExp(`^${ECHO}\\d+${ECHO}$`).test(v.trim()) ? a + expression(v.trim(), morceaux, cles) + '"' : m);
  return { blade: restaurer(r, morceaux), cles: [...cles] };
}

module.exports = { traduire, chainePhp, decoder };

if (require.main === module) {
  const toutes = new Set();
  for (const f of process.argv.slice(2)) {
    const avant = fs.readFileSync(f, 'utf8');
    const { blade, cles } = traduire(avant);
    if (blade !== avant) fs.writeFileSync(f, blade);
    cles.forEach(c => toutes.add(c));
    console.log(`${f} : ${cles.length} texte(s)`);
  }
  console.log(`${toutes.size} clé(s) au total`);
}
