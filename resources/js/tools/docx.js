// D376: convert the Bengali inside a Word (.docx) file between Bijoy (SutonnyMJ and the other "…MJ" fonts) and Unicode,
// keeping the rest of the file as it was. Plain string work on the XML (no DOMParser), so tests/js can run it with node.
import { readZip, writeZip } from './zip.js';

export const UNICODE_FONT = 'Nirmala UI';   // ships with Windows 8 and later; Word picks a Bengali font elsewhere
export const BIJOY_FONT = 'SutonnyMJ';
const BN = '\\u0980-\\u09FF\\u0964\\u0965\\u200C\\u200D';
const BN_RUN = new RegExp(`[${BN}]+(?:[\\s,;:!?'"()\\-–—.]+[${BN}]+)*`, 'g');

/** A Bijoy font: SutonnyMJ, SutonnyOMJ, TonnyMJ, … (Bijoy's fonts end in MJ). */
export const isBijoyFont = (name) => !!name && (/MJ$/i.test(name.trim()) || /^Sutonny/i.test(name.trim()));

const decode = (s) => s.replace(/&(lt|gt|quot|apos|amp|#(\d+)|#x([0-9a-f]+));/gi, (m, e, d, h) =>
    d ? String.fromCodePoint(+d) : h ? String.fromCodePoint(parseInt(h, 16)) : { lt: '<', gt: '>', quot: '"', apos: "'", amp: '&' }[e.toLowerCase()]);
const encode = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

/**
 * য়, ড়, ঢ় written as two codes (য + ়), which is how text often arrives after Unicode normalisation (they are
 * composition exclusions), turned back into the single letters both the converter and Bijoy fonts expect.
 */
export const joinNukta = (s) => s.replace(/\u09AF\u09BC/g, '\u09DF').replace(/\u09A1\u09BC/g, '\u09DC').replace(/\u09A2\u09BC/g, '\u09DD');

/** Long text is converted a line (or about 3,000 letters) at a time: the converter slows down badly on very long strings. */
export function chunked(fn, text) {
    return text.split(/(\r?\n)/).map((line) => {
        if (/^\r?\n$/.test(line) || line.length <= 3000) return line && !/^\r?\n$/.test(line) ? fn(line) : line;
        const parts = line.match(/[\s\S]{1,3000}(?=\s|$)|[\s\S]{1,3000}/g) || [];
        return parts.map((p) => fn(p)).join('');
    }).join('');
}

const attr = (tag, name) => (tag.match(new RegExp(`\\b${name}="([^"]*)"`)) || [])[1];

/** Fonts from styles.xml: the document default and each style's (following basedOn). */
export function styleFonts(stylesXml = '') {
    const def = attr((stylesXml.match(/<w:rPrDefault>[\s\S]*?<\/w:rPrDefault>/) || [''])[0].match(/<w:rFonts[^>]*>/)?.[0] || '', 'w:ascii') || null;
    const styles = {};
    for (const m of stylesXml.matchAll(/<w:style\b([^>]*)>([\s\S]*?)<\/w:style>/g)) {
        const id = attr(m[1], 'w:styleId');
        if (!id) continue;
        const rf = m[2].match(/<w:rFonts[^>]*>/)?.[0];
        styles[id] = { font: rf ? attr(rf, 'w:ascii') : null, basedOn: attr(m[2].match(/<w:basedOn[^>]*>/)?.[0] || '', 'w:val') };
    }
    const fontOf = (id, depth = 0) => {
        const s = id && styles[id];
        if (!s || depth > 10) return null;
        return s.font || fontOf(s.basedOn, depth + 1);
    };
    return { def, fontOf };
}

const runFont = (rPr, pStyle, fonts) => {
    const rf = rPr.match(/<w:rFonts[^>]*>/)?.[0];
    const own = rf && attr(rf, 'w:ascii');
    if (own) return own;
    const rStyle = attr(rPr.match(/<w:rStyle[^>]*>/)?.[0] || '', 'w:val');
    return fonts.fontOf(rStyle) || fonts.fontOf(pStyle) || fonts.fontOf('Normal') || fonts.def;
};

/** A run's properties with a new font (and, going to Unicode, the size, bold and italic copied to the complex-script ones Word uses for Bengali). */
function withFont(rPr, font, toUnicode) {
    let inner = (rPr.match(/^<w:rPr>([\s\S]*)<\/w:rPr>$/) || [, ''])[1];
    inner = inner.replace(/<w:rFonts[^>]*\/>/g, '');
    if (toUnicode) {
        const sz = attr(inner.match(/<w:sz [^>]*>/)?.[0] || '', 'w:val');
        if (sz) inner = inner.replace(/<w:szCs [^>]*\/>/g, '') + `<w:szCs w:val="${sz}"/>`;
        if (/<w:b\/>|<w:b w:val="(1|true|on)"\/>/.test(inner) && !/<w:bCs/.test(inner)) inner += '<w:bCs/>';
        if (/<w:i\/>|<w:i w:val="(1|true|on)"\/>/.test(inner) && !/<w:iCs/.test(inner)) inner += '<w:iCs/>';
    } else {
        const sz = attr(inner.match(/<w:szCs [^>]*>/)?.[0] || '', 'w:val');
        if (sz) inner = inner.replace(/<w:sz [^>]*\/>/g, '') + `<w:sz w:val="${sz}"/>`;
    }
    // w:rFonts must come first after w:rStyle (Word is strict about the order)
    const style = inner.match(/<w:rStyle[^>]*\/>/)?.[0] || '';
    inner = inner.replace(style, '');
    const fontTag = toUnicode ? `<w:rFonts w:ascii="${font}" w:hAnsi="${font}" w:cs="${font}"/>` : `<w:rFonts w:ascii="${font}" w:hAnsi="${font}"/>`;
    return `<w:rPr>${style}${fontTag}${inner}</w:rPr>`;
}

const RUN = /<w:r(?:\s[^>]*)?>((?:(?!<w:r[\s>])[\s\S])*?)<\/w:r>/g;
const textOnly = (body) => /^\s*(<w:rPr>[\s\S]*?<\/w:rPr>)?\s*(<w:t(?:\s[^>]*)?>[^<]*<\/w:t>\s*)+$/.test(body);
const tText = (body) => [...body.matchAll(/<w:t(?:\s[^>]*)?>([^<]*)<\/w:t>/g)].map((m) => decode(m[1])).join('');

/**
 * Bijoy → Unicode in one XML part: runs in a Bijoy font (or every run with `all`) are converted and get a Unicode font.
 * Neighbouring Bijoy runs with the same look are joined first, because Word often splits a word (a ি before its letter) across runs.
 */
export function bijoyPartToUnicode(xml, convert, fonts, all = false) {
    let count = 0;
    let pStyle = null;
    const tokens = [];
    // walk the part in order, remembering the paragraph style that applies to each run
    const re = /<w:p[\s>]|<w:pStyle w:val="([^"]*)"\/>|<w:r(?:\s[^>]*)?>((?:(?!<w:r[\s>])[\s\S])*?)<\/w:r>/g;
    let m;
    while ((m = re.exec(xml))) {
        if (m[0].startsWith('<w:p') && !m[0].startsWith('<w:pS')) { pStyle = null; continue; }
        if (m[1] !== undefined) { pStyle = m[1]; continue; }
        const body = m[2];
        const rPr = body.match(/^\s*(<w:rPr>[\s\S]*?<\/w:rPr>)/)?.[1] || '';
        const bijoy = all ? /<w:t[\s>]/.test(body) : isBijoyFont(runFont(rPr, pStyle, fonts));
        tokens.push({ start: m.index, end: m.index + m[0].length, open: m[0].slice(0, m[0].indexOf('>') + 1), body, rPr, bijoy });
    }
    // group neighbours: Bijoy, text only, same look, nothing but whitespace or proofing marks between
    const groups = [];
    for (const t of tokens) {
        if (!t.bijoy) continue;
        const g = groups[groups.length - 1];
        const prev = g && g[g.length - 1];
        const gap = prev ? xml.slice(prev.end, t.start) : null;
        if (prev && textOnly(prev.body) && textOnly(t.body) && prev.rPr === t.rPr && /^(\s|<w:proofErr[^>]*\/>|<w:bookmark(Start|End)[^>]*\/>)*$/.test(gap)) g.push(t);
        else groups.push([t]);
    }
    let out = '';
    let at = 0;
    for (const g of groups) {
        const first = g[0];
        const last = g[g.length - 1];
        let replaced;
        if (textOnly(first.body)) {
            const text = g.map((t) => tText(t.body)).join('');
            replaced = `${first.open}${withFont(first.rPr || '<w:rPr></w:rPr>', UNICODE_FONT, true)}<w:t xml:space="preserve">${encode(chunked(convert, text))}</w:t></w:r>`;
            // keep what sat between the joined runs (bookmarks) after the new run
            replaced += g.slice(1).map((t, i) => xml.slice(g[i].end, t.start)).join('');
        } else {
            const body = first.body.replace(/(<w:t(?:\s[^>]*)?>)([^<]*)(<\/w:t>)/g, (s, a, txt, b) => `${a.replace(/^<w:t(?=>)/, '<w:t xml:space="preserve"')}${encode(chunked(convert, decode(txt)))}${b}`);
            replaced = `${first.open}${first.rPr ? body.replace(first.rPr, withFont(first.rPr, UNICODE_FONT, true)) : withFont('<w:rPr></w:rPr>', UNICODE_FONT, true) + body}</w:r>`;
        }
        out += xml.slice(at, first.start) + replaced;
        at = last.end;
        count += g.length;
    }
    return { xml: out + xml.slice(at), count };
}

/** Unicode → Bijoy in one XML part: the Bengali stretches of each run become runs in SutonnyMJ; English and the rest keep their font. */
export function unicodePartToBijoy(xml, convert) {
    let count = 0;
    const result = xml.replace(RUN, (whole, body) => {
        if (!textOnly(body)) return whole;
        const text = tText(body);
        if (!new RegExp(`[${BN}]`).test(text)) return whole;
        const open = whole.slice(0, whole.indexOf('>') + 1);
        const rPr = body.match(/^\s*(<w:rPr>[\s\S]*?<\/w:rPr>)/)?.[1] || '';
        const bijoyPr = withFont(rPr || '<w:rPr></w:rPr>', BIJOY_FONT, false);
        let runs = '';
        let at = 0;
        const t = (s) => `<w:t xml:space="preserve">${encode(s)}</w:t>`;
        for (const mm of text.matchAll(BN_RUN)) {
            if (mm.index > at) runs += `${open}${rPr}${t(text.slice(at, mm.index))}</w:r>`;
            runs += `${open}${bijoyPr}${t(chunked(convert, joinNukta(mm[0])))}</w:r>`;
            at = mm.index + mm[0].length;
        }
        if (at < text.length) runs += `${open}${rPr}${t(text.slice(at))}</w:r>`;
        count++;
        return runs;
    });
    return { xml: result, count };
}

/** The parts of a Word file that hold text. */
const TEXT_PART = /^word\/(document|header\d*|footer\d*|footnotes|endnotes|comments)\.xml$/;

/** The text of a part, a paragraph a line (for the preview box). */
export const partText = (xml) => {
    let out = '';
    for (const m of xml.matchAll(/<w:t(?:\s[^>]*)?>([^<]*)<\/w:t>|<\/w:p>|<w:tab\/>|<w:br\/>/g)) {
        out += m[1] !== undefined ? decode(m[1]) : m[0] === '</w:p>' || m[0] === '<w:br/>' ? '\n' : '\t';
    }
    return out.replace(/\n{3,}/g, '\n\n').trim();
};

/**
 * Convert a whole .docx. direction: 'bijoy' (Bijoy → Unicode) or 'unicode' (Unicode → Bijoy).
 * @returns {Promise<{blob: Blob, text: string, count: number}>}
 */
export async function convertDocx(buffer, direction, convert, { all = false } = {}) {
    const files = await readZip(buffer);
    if (!files.has('word/document.xml')) throw new Error('not-docx');
    const dec = new TextDecoder();
    const enc = new TextEncoder();
    const fonts = styleFonts(files.has('word/styles.xml') ? dec.decode(files.get('word/styles.xml')) : '');
    let count = 0;
    let text = '';
    for (const [name, data] of files) {
        if (!TEXT_PART.test(name)) continue;
        const r = direction === 'bijoy' ? bijoyPartToUnicode(dec.decode(data), convert, fonts, all) : unicodePartToBijoy(dec.decode(data), convert);
        count += r.count;
        files.set(name, enc.encode(r.xml));
        if (name === 'word/document.xml') text = partText(r.xml);
    }
    return { blob: await writeZip(files), text, count };
}

/** A new, plain .docx holding the text, a paragraph a line, in the font that suits it. */
export async function makeDocx(text, bijoy) {
    const enc = new TextEncoder();
    const font = bijoy ? `<w:rFonts w:ascii="${BIJOY_FONT}" w:hAnsi="${BIJOY_FONT}"/><w:sz w:val="28"/>` : `<w:rFonts w:ascii="${UNICODE_FONT}" w:hAnsi="${UNICODE_FONT}" w:cs="${UNICODE_FONT}"/><w:sz w:val="24"/><w:szCs w:val="26"/>`;
    const paras = text.split(/\r?\n/).map((line) => `<w:p><w:r><w:rPr>${font}</w:rPr><w:t xml:space="preserve">${encode(line)}</w:t></w:r></w:p>`).join('');
    const files = new Map([
        ['[Content_Types].xml', enc.encode('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>')],
        ['_rels/.rels', enc.encode('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>')],
        ['word/document.xml', enc.encode(`<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>${paras}<w:sectPr/></w:body></w:document>`)],
    ]);
    return writeZip(files);
}

/**
 * D379: a formatted Word file from simple blocks (the biodata maker's "Word" download):
 * {t:'title', text} {t:'h', text} {t:'p', text} {t:'kv', rows:[[label, value]]} {t:'table', head:[], rows:[[]]} {t:'sign', left, right}
 */
export async function makeDocxBlocks(blocks) {
    const enc = new TextEncoder();
    const F = `<w:rFonts w:ascii="${UNICODE_FONT}" w:hAnsi="${UNICODE_FONT}" w:cs="${UNICODE_FONT}"/>`;
    const run = (text, { b = false, sz = 22, color = '' } = {}) => String(text).split('\n').map((line, i) =>
        `${i ? '<w:r><w:br/></w:r>' : ''}<w:r><w:rPr>${F}${b ? '<w:b/><w:bCs/>' : ''}${color ? `<w:color w:val="${color}"/>` : ''}<w:sz w:val="${sz}"/><w:szCs w:val="${sz + 2}"/></w:rPr><w:t xml:space="preserve">${encode(line)}</w:t></w:r>`).join('');
    const para = (inner, { after = 80, before = 0, border = false, jc = '' } = {}) =>
        `<w:p><w:pPr><w:spacing w:before="${before}" w:after="${after}"/>${border ? '<w:pBdr><w:bottom w:val="single" w:sz="6" w:space="1" w:color="E8DCCB"/></w:pBdr>' : ''}${jc ? `<w:jc w:val="${jc}"/>` : ''}</w:pPr>${inner}</w:p>`;
    const cell = (inner, w, { fill = '', lines = true } = {}) => `<w:tc><w:tcPr><w:tcW w:w="${w}" w:type="dxa"/>${fill ? `<w:shd w:val="clear" w:color="auto" w:fill="${fill}"/>` : ''}</w:tcPr>${para(inner, { after: 0 })}</w:tc>`;
    const table = (rows, widths, lines) => {
        const b = lines ? '<w:tblBorders>' + ['top', 'left', 'bottom', 'right', 'insideH', 'insideV'].map((e) => `<w:${e} w:val="single" w:sz="4" w:space="0" w:color="13212C"/>`).join('') + '</w:tblBorders>' : '';
        return `<w:tbl><w:tblPr><w:tblW w:w="9638" w:type="dxa"/>${b}<w:tblCellMar><w:left w:w="80" w:type="dxa"/><w:right w:w="80" w:type="dxa"/></w:tblCellMar></w:tblPr><w:tblGrid>${widths.map((w) => `<w:gridCol w:w="${w}"/>`).join('')}</w:tblGrid>${rows.join('')}</w:tbl>`;
    };
    const body = blocks.map((k) => {
        if (k.t === 'title') return para(run(k.text, { b: true, sz: 40 }), { after: 120 });
        if (k.t === 'small') return para(run(k.text, { b: true, sz: 20, color: 'CB1B32' }), { after: 0 });
        if (k.t === 'h') return para(run(k.text, { b: true, sz: 28 }), { before: 240, after: 100, border: true });
        if (k.t === 'p') return para(run(k.text));
        if (k.t === 'kv') return table(k.rows.map(([l, v]) => `<w:tr>${cell(run(l, { b: true }), 2900)}${cell(run(': ' + v), 6738)}</w:tr>`), [2900, 6738], false);
        if (k.t === 'table') {
            const w = Math.floor(9638 / k.head.length);
            const ws = k.head.map(() => w);
            return table([`<w:tr>${k.head.map((h) => cell(run(h, { b: true, sz: 20 }), w, { fill: 'FBEBD8' })).join('')}</w:tr>`,
                ...k.rows.map((r) => `<w:tr>${r.map((c) => cell(run(c || '', { sz: 20 }), w)).join('')}</w:tr>`)], ws, true);
        }
        if (k.t === 'sign') return para('', { after: 600 }) + table([`<w:tr>${cell(run(k.left), 4819)}${cell(run(k.right), 4819)}</w:tr>`], [4819, 4819], false);
        return '';
    }).join('');
    const sect = '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134" w:header="567" w:footer="567" w:gutter="0"/></w:sectPr>';
    const files = new Map([
        ['[Content_Types].xml', enc.encode('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/></Types>')],
        ['_rels/.rels', enc.encode('<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/></Relationships>')],
        ['word/document.xml', enc.encode(`<?xml version="1.0" encoding="UTF-8" standalone="yes"?><w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"><w:body>${body}${sect}</w:body></w:document>`)],
    ]);
    return writeZip(files);
}
