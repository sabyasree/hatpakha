// D376: just enough ZIP to open and save a Word (.docx) file inside the reader's browser, with the browser's own
// (De)CompressionStream; no package, nothing uploaded. Not a general ZIP library: no ZIP64, no encryption.

const CRC_TABLE = (() => {
    const t = new Uint32Array(256);
    for (let n = 0; n < 256; n++) {
        let c = n;
        for (let k = 0; k < 8; k++) c = c & 1 ? 0xedb88320 ^ (c >>> 1) : c >>> 1;
        t[n] = c >>> 0;
    }
    return t;
})();

export function crc32(bytes) {
    let c = 0xffffffff;
    for (let i = 0; i < bytes.length; i++) c = CRC_TABLE[(c ^ bytes[i]) & 0xff] ^ (c >>> 8);
    return (c ^ 0xffffffff) >>> 0;
}

async function pipe(bytes, stream) {
    const out = new Response(new Blob([bytes]).stream().pipeThrough(stream));
    return new Uint8Array(await out.arrayBuffer());
}

export const zipSupported = () => typeof DecompressionStream === 'function' && typeof CompressionStream === 'function';

/** @returns {Promise<Map<string, Uint8Array>>} every file in the archive, in order */
export async function readZip(buffer) {
    const bytes = new Uint8Array(buffer);
    const view = new DataView(buffer instanceof ArrayBuffer ? buffer : bytes.buffer);
    // the end-of-central-directory record is in the last 64 KB
    let eocd = -1;
    for (let i = bytes.length - 22; i >= Math.max(0, bytes.length - 65557); i--) {
        if (view.getUint32(i, true) === 0x06054b50) { eocd = i; break; }
    }
    if (eocd < 0) throw new Error('not-zip');
    const count = view.getUint16(eocd + 10, true);
    let p = view.getUint32(eocd + 16, true);
    const files = new Map();
    const dec = new TextDecoder();
    for (let n = 0; n < count; n++) {
        if (view.getUint32(p, true) !== 0x02014b50) throw new Error('bad-zip');
        const method = view.getUint16(p + 10, true);
        const size = view.getUint32(p + 20, true);
        const nameLen = view.getUint16(p + 28, true);
        const extraLen = view.getUint16(p + 30, true);
        const commentLen = view.getUint16(p + 32, true);
        const local = view.getUint32(p + 42, true);
        const name = dec.decode(bytes.subarray(p + 46, p + 46 + nameLen));
        p += 46 + nameLen + extraLen + commentLen;
        const start = local + 30 + view.getUint16(local + 26, true) + view.getUint16(local + 28, true);
        const raw = bytes.subarray(start, start + size);
        if (method === 0) files.set(name, raw.slice());
        else if (method === 8) files.set(name, await pipe(raw, new DecompressionStream('deflate-raw')));
        else throw new Error('zip-method');
    }
    return files;
}

/** @param {Map<string, Uint8Array>} files @returns {Promise<Blob>} */
export async function writeZip(files, type = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document') {
    const enc = new TextEncoder();
    const parts = [];
    const central = [];
    let offset = 0;
    for (const [name, data] of files) {
        const nameBytes = enc.encode(name);
        const packed = await pipe(data, new CompressionStream('deflate-raw'));
        const crc = crc32(data);
        const head = new DataView(new ArrayBuffer(30));
        head.setUint32(0, 0x04034b50, true); head.setUint16(4, 20, true); head.setUint16(6, 0x0800, true); head.setUint16(8, 8, true);
        head.setUint16(10, 0, true); head.setUint16(12, 0x21, true);   // 1980-01-01, a fixed time so the same text gives the same file
        head.setUint32(14, crc, true); head.setUint32(18, packed.length, true); head.setUint32(22, data.length, true);
        head.setUint16(26, nameBytes.length, true); head.setUint16(28, 0, true);
        parts.push(new Uint8Array(head.buffer), nameBytes, packed);
        const c = new DataView(new ArrayBuffer(46));
        c.setUint32(0, 0x02014b50, true); c.setUint16(4, 20, true); c.setUint16(6, 20, true); c.setUint16(8, 0x0800, true); c.setUint16(10, 8, true);
        c.setUint16(12, 0, true); c.setUint16(14, 0x21, true);
        c.setUint32(16, crc, true); c.setUint32(20, packed.length, true); c.setUint32(24, data.length, true);
        c.setUint16(28, nameBytes.length, true); c.setUint32(42, offset, true);
        central.push(new Uint8Array(c.buffer), nameBytes);
        offset += 30 + nameBytes.length + packed.length;
    }
    const size = central.reduce((s, b) => s + b.length, 0);
    const end = new DataView(new ArrayBuffer(22));
    end.setUint32(0, 0x06054b50, true); end.setUint16(8, files.size, true); end.setUint16(10, files.size, true);
    end.setUint32(12, size, true); end.setUint32(16, offset, true);
    return new Blob([...parts, ...central, new Uint8Array(end.buffer)], { type });
}
