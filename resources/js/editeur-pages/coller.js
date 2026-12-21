/**
 * Coller un texte venu de Word, d'un e-mail ou d'une page web (audit du 19/12/2026) : seuls restent les titres, les
 * paragraphes, les listes, les tableaux (une ligne par rangée), le gras, l'italique, le souligné et les liens. Polices,
 * couleurs, tailles, fausses puces et restes « mso-* » sont retirés : le texte prend le style du site.
 *   - un seul paragraphe : inséré à l'endroit du curseur ;
 *   - plusieurs : ajoutés comme de vrais éléments après le texte en cours (un <p> ne peut pas contenir de liste).
 */
const BLOCS = new Set(['P', 'DIV', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'UL', 'OL', 'LI', 'BLOCKQUOTE', 'TABLE', 'TR', 'SECTION', 'ARTICLE', 'MAIN', 'HEADER', 'FOOTER', 'PRE', 'DL', 'DT', 'DD', 'FIGURE', 'FIGCAPTION']);
const IGNORES = new Set(['STYLE', 'SCRIPT', 'META', 'LINK', 'TITLE', 'XML', 'IMG', 'SVG', 'IFRAME', 'OBJECT', 'INPUT', 'BUTTON', 'O:P']);
const esc = (t) => t.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

/** Contenu d'une ligne : texte et mise en forme permise. */
function enLigne(noeud) {
    if (noeud.nodeType === 3) return esc(noeud.nodeValue.replace(/[\s\u00a0]+/g, ' '));
    if (noeud.nodeType !== 1 || IGNORES.has(noeud.nodeName.toUpperCase())) return '';
    const style = (noeud.getAttribute('style') || '').toLowerCase();
    // Word : numéro ou puce écrits en toutes lettres devant un élément de liste
    if (/mso-list:\s*ignore/.test(style)) return '';
    const nom = noeud.nodeName.toUpperCase();
    if (nom === 'BR') return '<br>';
    let html = [...noeud.childNodes].map(enLigne).join('');
    if (!html.trim()) return html;
    const graisse = /font-weight:\s*(\w+)/.exec(style)?.[1];
    if (graisse ? graisse === 'bold' || +graisse >= 600 : nom === 'B' || nom === 'STRONG') html = `<strong>${html}</strong>`;
    if (/font-style:\s*italic/.test(style) || nom === 'I' || nom === 'EM') html = `<em>${html}</em>`;
    if (nom === 'U') html = `<u>${html}</u>`;
    if (nom === 'A') {
        const adresse = (noeud.getAttribute('href') || '').trim();
        if (/^(https?:\/\/|mailto:|tel:|\/(?!\/))/i.test(adresse)) html = `<a href="${esc(adresse).replace(/"/g, '&quot;')}">${html}</a>`;
    }
    return html;
}

const propre = (html) => html.replace(/<\/(strong|em|u)><\1>/g, '').replace(/^(\s|<br>)+|(\s|<br>)+$/g, '').replace(/ {2,}/g, ' ');

/** @returns {{tag: string, html?: string, elements?: string[]}[]} éléments à poser, dans l'ordre */
export function nettoyerCollage(source) {
    const corps = new DOMParser().parseFromString(source.replace(/<!\[if[\s\S]*?\]>|<!\[endif\]>/gi, ''), 'text/html').body;
    const sortie = [];
    const ajouter = (tag, html) => { const t = propre(html); if (t) sortie.push({ tag, html: t }); };
    const element = (tag, html) => {
        const t = propre(html); if (!t) return;
        const dernier = sortie[sortie.length - 1];
        dernier?.elements && dernier.tag === tag ? dernier.elements.push(t) : sortie.push({ tag, elements: [t] });
    };
    const parcourir = (parent) => {
        let ligne = '';
        const vider = () => { ajouter('p', ligne); ligne = ''; };
        [...parent.childNodes].forEach((n) => {
            const nom = n.nodeName.toUpperCase();
            const contientBloc = n.nodeType === 1 && !BLOCS.has(nom) && [...n.querySelectorAll('*')].some((e) => BLOCS.has(e.nodeName));
            if (n.nodeType !== 1 || (!BLOCS.has(nom) && !contientBloc)) { ligne += enLigne(n); return; }
            vider();
            const style = (n.getAttribute('style') || '').toLowerCase();
            if (/^H[1-6]$/.test(nom)) ajouter(+nom[1] <= 2 ? 'h2' : 'h3', enLigne(n).replace(/<\/?strong>/g, ''));
            else if (nom === 'P' && (/mso-list:/.test(style) || /MsoListParagraph/.test(n.className))) {
                const marque = [...n.querySelectorAll('span')].find((s) => /mso-list:\s*ignore/i.test(s.getAttribute('style') || ''))?.textContent || n.textContent.slice(0, 4);
                element(/^\s*(\d+|[a-z])[.)]/i.test(marque) ? 'ol' : 'ul', enLigne(n).replace(/^[\s·•\-–§oü]*(?=\S)/, (m) => (/[·•§]/.test(m) ? '' : m)));
            } else if (nom === 'UL' || nom === 'OL') {
                [...n.children].forEach((li) => {
                    element(nom.toLowerCase(), [...li.childNodes].filter((c) => !['UL', 'OL'].includes(c.nodeName)).map(enLigne).join(''));
                    [...li.children].filter((c) => ['UL', 'OL'].includes(c.nodeName)).forEach((c) => [...c.children].forEach((s) => element(nom.toLowerCase(), enLigne(s))));
                });
            } else if (nom === 'TR') ajouter('p', [...n.children].map((c) => propre(enLigne(c))).filter(Boolean).join(' — '));
            else if (nom === 'BLOCKQUOTE') ajouter('blockquote', enLigne(n));
            else if ([...n.querySelectorAll('*')].some((e) => BLOCS.has(e.nodeName))) parcourir(n);
            else ajouter('p', enLigne(n));
        });
        vider();
    };
    parcourir(corps);
    return sortie;
}

export function brancherColler(editeur, config, informer) {
    const article = /texte-riche/.test(config.classeCadre || '');
    // Classes de la page (actualités : aucune, .texte-riche met en forme) ; écrites en entier pour Tailwind
    const classes = (tag, p) => (article ? '' : { p, h2: 'text-[26px] font-semibold leading-tight text-ink', h3: 'text-[20px] font-semibold text-ink', ul: 'list-disc space-y-1 pl-5 ' + p, ol: 'list-decimal space-y-1 pl-5 ' + p, blockquote: 'border-l-4 border-mint pl-4 italic ' + p }[tag]);

    const coller = async (e) => {
        const composant = editeur.getEditing();
        const donnees = e.clipboardData;
        if (!composant || !donnees || !composant.getEl()?.contains(e.target)) return;
        const html = donnees.getData('text/html');
        const texte = donnees.getData('text/plain');
        const blocs = html ? nettoyerCollage(html) : texte.split(/\r?\n+/).map((l) => l.trim()).filter(Boolean).map((l) => ({ tag: 'p', html: esc(l) }));
        if (!blocs.length) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        const balise = (composant.get('tagName') || '').toLowerCase();
        const doc = editeur.Canvas.getDocument();
        if (blocs.length === 1 && !blocs[0].elements || !/^(p|h[1-6]|blockquote)$/.test(balise)) {
            // Mot, phrase, ou élément qui ne peut pas être coupé (bouton, élément de liste) : à l'endroit du curseur
            doc.execCommand('insertHTML', false, blocs.flatMap((b) => b.elements || [b.html]).join('<br>'));
            return;
        }
        const ancienTexte = composant.getEl().textContent.trim();
        const vide = !ancienTexte || (config.textesExemple || []).includes(ancienTexte);
        const modele = (composant.getClasses() || []).join(' ');
        await composant.view.disableEditing?.();
        const parent = composant.parent();
        const poses = parent.append(blocs.map((b) => {
            const c = classes(b.tag, balise === 'p' ? modele : '');
            const interieur = b.elements ? b.elements.map((l) => `<li>${l}</li>`).join('') : b.html;
            return `<${b.tag}${c ? ` class="${c}"` : ''}>${interieur}</${b.tag}>`;
        }).join(''), { at: composant.index() + 1 });
        if (vide) composant.remove();
        editeur.select(poses[poses.length - 1]);
        informer(`Texte collé : ${poses.length} éléments, mis en forme comme le site.`, 'success');
    };
    editeur.on('load', () => editeur.Canvas.getDocument().addEventListener('paste', coller, true));
}
