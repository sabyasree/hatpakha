// D376: the Word-file converter (resources/js/tools/docx.js + zip.js), run by tests/Feature/ToolsTest.php with node.
import { ConvertToASCII, ConvertToUnicode } from 'unicode2ascii';
import { convertDocx, makeDocx, isBijoyFont, chunked, bijoyPartToUnicode, styleFonts, joinNukta } from '../../resources/js/tools/docx.js';
import { readZip, writeZip } from '../../resources/js/tools/zip.js';

const bad = [];
const ok = (cond, what) => { if (!cond) bad.push(what); };
const enc = new TextEncoder();
const dec = new TextDecoder();
const W = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';
// how য় is stored (one code or two) does not matter to a reader; compare the letters
const has = (hay, needle) => hay.normalize('NFC').includes(needle.normalize('NFC'));
const toU = (s) => ConvertToUnicode('bijoy', s);
const toB = (s) => ConvertToASCII('bijoy', s);

ok(isBijoyFont('SutonnyMJ') && isBijoyFont('SutonnyOMJ') && isBijoyFont('TonnyMJ ') && !isBijoyFont('Times New Roman') && !isBijoyFont('Nikosh'), 'font names');
ok(chunked(toU, 'Avwg evsjvq Mvb MvB '.repeat(400) + '\n' + 'Avwg') === toU('Avwg evsjvq Mvb MvB '.repeat(400)) + '\n' + 'আমি', 'long text in chunks gives the same result');

// a Word file: the default font is SutonnyMJ (styles.xml); one word split across two runs (ি before its letter);
// an English run in Times New Roman; a heading style based on a Bijoy style; a tab inside a run; & and < in text
const styles = `<w:styles ${W}><w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="SutonnyMJ" w:hAnsi="SutonnyMJ"/></w:rPr></w:rPrDefault></w:docDefaults>
<w:style w:type="paragraph" w:styleId="Big"><w:rPr><w:rFonts w:ascii="SutonnyOMJ"/></w:rPr></w:style><w:style w:type="paragraph" w:styleId="Head"><w:basedOn w:val="Big"/></w:style></w:styles>`;
const doc = `<w:document ${W}><w:body>
<w:p><w:r><w:rPr><w:sz w:val="32"/><w:b/></w:rPr><w:t>Avwg evsjvq Mvb M</w:t></w:r><w:proofErr w:type="spellStart"/><w:r><w:rPr><w:sz w:val="32"/><w:b/></w:rPr><w:t>vB</w:t></w:r></w:p>
<w:p><w:r><w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman"/></w:rPr><w:t>Hello World &amp; 2026</w:t></w:r></w:p>
<w:p><w:pPr><w:pStyle w:val="Head"/></w:pPr><w:r><w:t>evsjv‡\`k</w:t></w:r></w:p>
<w:p><w:r><w:t>K</w:t><w:tab/><w:t>L</w:t></w:r><w:r><w:t xml:space="preserve">a &lt; b</w:t></w:r></w:p>
<w:sectPr/></w:body></w:document>`;
const files = new Map([['[Content_Types].xml', enc.encode('<Types/>')], ['word/document.xml', enc.encode(doc)], ['word/styles.xml', enc.encode(styles)], ['word/media/x.bin', new Uint8Array([0, 1, 2, 255])]]);
const blob = await writeZip(files);
const r = await convertDocx(await blob.arrayBuffer(), 'bijoy', toU);
const back = await readZip(await r.blob.arrayBuffer());
const out = dec.decode(back.get('word/document.xml'));
ok(has(out, '>আমি বাংলায় গান গাই<'), 'the split word is joined and converted: ' + out.slice(0, 400));
ok(out.includes('<w:szCs w:val="32"/>') && out.includes('<w:bCs/>'), 'size and bold carried to the Bengali (complex script) size and bold');
ok(out.includes('w:cs="Nirmala UI"'), 'Unicode font set');
ok(out.includes('>Hello World &amp; 2026<'), 'English in Times New Roman is left alone');
ok(has(out, '>বাংলাদেশ<'), 'a heading whose style is based on a Bijoy style is converted');
ok(/>ক<\/w:t><w:tab\/><w:t[^>]*>খ</.test(out.normalize('NFC')), 'a run with a tab is converted piece by piece');
ok(r.text.normalize('NFC') === "আমি বাংলায় গান গাই\nHello World & 2026\nবাংলাদেশ\nক\tখধ < ন".normalize('NFC'), 'preview text: ' + JSON.stringify(r.text));
ok(back.get('word/media/x.bin').join() === '0,1,2,255', 'other files untouched');
ok(r.count === 5, 'runs converted: ' + r.count);

// the reverse: Unicode with English inside one run
const doc2 = `<w:document ${W}><w:body><w:p><w:r><w:rPr><w:rFonts w:ascii="Calibri" w:hAnsi="Calibri" w:cs="Nirmala UI"/><w:szCs w:val="28"/></w:rPr><w:t>ABC আমি বাংলায়, গান গাই xyz</w:t></w:r></w:p></w:body></w:document>`;
const r2 = await convertDocx(await (await writeZip(new Map([['word/document.xml', enc.encode(doc2)]]))).arrayBuffer(), 'unicode', toB);
const out2 = dec.decode((await readZip(await r2.blob.arrayBuffer())).get('word/document.xml'));
ok(/Calibri[^]*>ABC <\/w:t>/.test(out2) && out2.includes('w:ascii="SutonnyMJ"') && out2.includes(`>${toB(joinNukta('আমি বাংলায়, গান গাই'))}<`) && /> xyz<\/w:t>/.test(out2), 'Unicode → Bijoy splits Bengali into SutonnyMJ runs: ' + out2);
ok(out2.includes('<w:sz w:val="28"/>'), 'size taken from the complex-script size');

// a file with no Bijoy font: nothing converted, unless asked to convert everything
const plain = `<w:document ${W}><w:body><w:p><w:r><w:t>Avwg</w:t></w:r></w:p></w:body></w:document>`;
ok(bijoyPartToUnicode(plain, toU, styleFonts('')).count === 0, 'no Bijoy font, nothing converted');
ok(bijoyPartToUnicode(plain, toU, styleFonts(''), true).xml.includes('>আমি<'), 'convert everything when asked');

// য় must stay one letter (NFC would split it: a composition exclusion), and a split one is joined before going to Bijoy
ok(out.includes('\u09DF') && !out.includes('\u09AF\u09BC'), 'য় kept as one letter, as the converter gives it');
ok(toB(joinNukta('বাংলায'+'\u09BC')) === toB('বাংলা\u09DF') && toB('বাংলা\u09DF') === 'evsjvq', 'a split য় converts like a whole one');

// a new file from text
const made = await readZip(await (await makeDocx('এক\nদুই & তিন', false)).arrayBuffer());
ok(dec.decode(made.get('word/document.xml')).includes('<w:t xml:space="preserve">দুই &amp; তিন</w:t>'), 'new Word file');
try { await convertDocx(enc.encode('not a zip').buffer, 'bijoy', toU); bad.push('a broken file is refused'); } catch (e) { ok(e.message === 'not-zip', 'error name ' + e.message); }

console.log(bad.length ? bad.join('\n') : 'ok');
