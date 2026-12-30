// Gera favicon, ícones PWA e imagem de compartilhamento a partir do ícone de chave (Phosphor).
import { readFileSync, writeFileSync } from 'node:fs';
import { chromium } from '@playwright/test';

const ACCENT = '#0F766E';
const glyph = readFileSync('resources/icons/key-round.svg', 'utf8')
    .replace(/<!--[\s\S]*?-->/g, '')
    .replace(/^[\s\S]*?<svg[\s\S]*?>/, '')
    .replace('</svg>', '')
    .trim();

/** Selo do produto: quadrado turquesa com a chave; `scale` é a fração ocupada pela chave. */
function seal(radius, scale) {
    const size = 512 * scale;
    const offset = (512 - size) / 2;

    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><rect width="512" height="512" rx="${radius}" fill="${ACCENT}"/><g transform="translate(${offset} ${offset}) scale(${size / 256})" fill="#fff">${glyph}</g></svg>`;
}

const favicon = seal(112, 0.66);
writeFileSync('public/favicon.svg', `${favicon}\n`);
writeFileSync('public/icon.svg', `${favicon}\n`);

const browser = await chromium.launch({ channel: 'chrome' });
const page = await browser.newPage();

async function png(html, width, height, omitBackground = true) {
    await page.setViewportSize({ width, height });
    await page.setContent(
        `<style>*{margin:0;padding:0;box-sizing:border-box}svg{display:block}</style>${html}`
    );
    await page.evaluate(() => document.fonts.ready);

    return page.screenshot({ omitBackground });
}

const sized = (svg, size) => svg.replace('<svg ', `<svg width="${size}" height="${size}" `);

for (const size of [192, 512]) {
    writeFileSync(`public/icon-${size}.png`, await png(sized(favicon, size), size, size));
    writeFileSync(
        `public/icon-maskable-${size}.png`,
        await png(sized(seal(0, 0.5), size), size, size)
    );
}
writeFileSync('public/apple-touch-icon.png', await png(sized(seal(0, 0.6), 180), 180, 180));

// ICO de uma única imagem PNG 32×32.
const small = await png(sized(favicon, 32), 32, 32);
const header = Buffer.alloc(22);
header.writeUInt16LE(1, 2);
header.writeUInt16LE(1, 4);
header.writeUInt8(32, 6);
header.writeUInt8(32, 7);
header.writeUInt16LE(1, 10);
header.writeUInt16LE(32, 12);
header.writeUInt32LE(small.length, 14);
header.writeUInt32LE(22, 18);
writeFileSync('public/favicon.ico', Buffer.concat([header, small]));

const font = (family, weight) =>
    readFileSync(
        `node_modules/@fontsource/${family}/files/${family}-latin-${weight}-normal.woff2`
    ).toString('base64');

const og = `<style>
@font-face{font-family:D;src:url(data:font/woff2;base64,${font('public-sans', 400)})}
@font-face{font-family:L;src:url(data:font/woff2;base64,${font('newsreader', 600)})}
body{width:1200px;height:630px;background:#F6F4EF;color:#1C1917;font-family:D;display:flex;flex-direction:column;justify-content:center;gap:36px;padding:0 96px;border-bottom:18px solid ${ACCENT}}
.brand{display:flex;align-items:center;gap:24px;font:600 56px L}
p{font:600 72px/1.1 L;max-width:940px;letter-spacing:-.02em}
small{font-size:28px;color:#57534E}
</style><div class="brand">${sized(favicon, 96)}Kemora</div><p>Every rent of the month, from due date to receipt.</p><small>Payments, numbered PDF receipts and a tenant portal for individual landlords.</small>`;
writeFileSync('public/og.png', await png(og, 1200, 630, false));

await browser.close();
