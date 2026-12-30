// Gera as capturas do README e o GIF de prévia a partir de um banco descartável.
// Uso: npm run screenshots  (REVIEW_DIR=/caminho captura também as demais telas)
import { chromium } from '@playwright/test';
import { spawn, execFileSync } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const assetsDir = path.join(root, 'docs', 'assets');
const tmpDir = path.join(root, 'storage', 'screenshots-tmp');
const dbPath = path.join(root, 'database', 'screenshots.sqlite');
const reviewDir = process.env.REVIEW_DIR;
const port = 18089;
const baseURL = `http://127.0.0.1:${port}`;
const desktop = { width: 1440, height: 900 };
const mobile = { width: 390, height: 844 };

const env = {
    ...process.env,
    APP_ENV: 'local',
    APP_DEBUG: 'false',
    APP_URL: baseURL,
    APP_LOCALE: 'en',
    DB_CONNECTION: 'sqlite',
    DB_DATABASE: dbPath,
    SESSION_DRIVER: 'file',
    CACHE_STORE: 'file',
    QUEUE_CONNECTION: 'sync',
    MAIL_MAILER: 'log',
    KEMORA_RATE_LIMIT: '1000',
};

const run = (command, args) => execFileSync(command, args, { cwd: root, env, stdio: 'pipe' });

async function waitForServer() {
    for (let attempt = 0; attempt < 60; attempt++) {
        try {
            if ((await fetch(`${baseURL}/up`)).ok) return;
        } catch {
            // O servidor ainda está subindo.
        }
        await new Promise((resolve) => setTimeout(resolve, 300));
    }
    throw new Error(`Servidor não respondeu em ${baseURL}`);
}

async function visit(page, url, label) {
    await page.goto(new URL(url, baseURL).href, { waitUntil: 'networkidle' });
    await page.waitForTimeout(400);
    const overflow = await page.evaluate(
        () => document.documentElement.scrollWidth - document.documentElement.clientWidth
    );
    if (overflow > 2) throw new Error(`Overflow horizontal em ${label}: +${overflow}px`);
}

async function login(page) {
    await visit(page, '/entrar', 'entrar');
    await page.getByLabel('Email').fill('demo@kemora.example');
    await page.getByLabel('Password', { exact: true }).fill('senha-demo-1234');
    await page.getByRole('button', { name: 'Sign in' }).click();
    await page.waitForURL(/\/painel/);
}

function buildGif(frames) {
    const list = path.join(tmpDir, 'frames.txt');
    const entries = [...frames, frames.at(-1)].map((file) => `file '${file}'\nduration 1.4`);
    fs.writeFileSync(list, `${entries.join('\n')}\nfile '${frames.at(-1)}'\n`);
    run('ffmpeg', [
        '-y',
        ...['-f', 'concat', '-safe', '0', '-i', list],
        '-vf',
        'fps=8,scale=960:-1:flags=lanczos,split[a][b];[a]palettegen[p];[b][p]paletteuse',
        ...['-loop', '0', path.join(assetsDir, 'preview.gif')],
    ]);
}

async function capture(browser) {
    const errors = [];
    const open = async (viewport, theme = 'light') => {
        const context = await browser.newContext({
            viewport,
            locale: 'en-US',
            reducedMotion: 'reduce',
        });
        await context.addInitScript((value) => localStorage.setItem('kemora-theme', value), theme);
        const page = await context.newPage();
        page.on('pageerror', (error) => errors.push(error.message));
        page.on('console', (message) => {
            if (message.type() === 'error') errors.push(message.text());
        });
        return page;
    };
    const shot = async (page, name, dir = assetsDir, fullPage = false) =>
        page.screenshot({ path: path.join(dir, `${name}.png`), fullPage });

    for (const [suffix, viewport] of [
        ['1440', desktop],
        ['390', mobile],
    ]) {
        const page = await open(viewport);
        await visit(page, '/', 'landing');
        await shot(page, suffix === '1440' ? 'landing-inicial-1440' : 'landing-390');
        await login(page);
        await visit(page, '/painel', 'painel');
        await shot(page, `sistema-${suffix}`);
        await page.context().close();
    }

    const page = await open(desktop);
    const frames = [];
    const frame = async () => {
        const file = path.join(tmpDir, `frame-${frames.length}.png`);
        await page.screenshot({ path: file });
        frames.push(file);
    };
    await visit(page, '/', 'landing');
    await frame();
    await login(page);
    await frame();
    await page.getByRole('button', { name: 'Record payment' }).first().click();
    await page.waitForTimeout(400);
    await frame();
    await page.keyboard.press('Escape');
    for (const url of ['/imoveis', '/recibos', '/relatorios']) {
        await visit(page, url, url);
        await frame();
    }
    buildGif(frames);
    await page.context().close();

    if (reviewDir) await captureReview(open, shot);
    if (errors.length) throw new Error(`Erros de console:\n${errors.join('\n')}`);
}

async function captureReview(open, shot) {
    fs.mkdirSync(reviewDir, { recursive: true });
    for (const [size, viewport, theme] of [
        ['1440', desktop, 'light'],
        ['1440-dark', desktop, 'dark'],
        ['390', mobile, 'light'],
    ]) {
        const page = await open(viewport, theme);
        for (const url of ['/', '/entrar', '/registro']) {
            await visit(page, url, url);
            await shot(page, `${url.slice(1) || 'landing'}-${size}`, reviewDir, true);
        }
        await login(page);
        await visit(page, '/imoveis', 'imoveis');
        const contract = await page
            .getByRole('link', { name: 'Open lease' })
            .first()
            .getAttribute('href');
        await visit(page, '/recibos', 'recibos');
        const receipt = await page.getByRole('link', { name: /^KM-/ }).first().getAttribute('href');
        const targets = {
            painel: '/painel',
            imoveis: '/imoveis',
            'imovel-novo': '/imoveis/novo',
            contrato: contract,
            'contrato-documentos': `${contract}?tab=documents`,
            'contrato-reajuste': `${contract}?tab=adjustment`,
            portal: contract.replace(/.*\/contratos\//, '/portal/'),
            recibos: '/recibos',
            recibo: receipt,
            relatorios: '/relatorios',
            'relatorios-carne': '/relatorios?tab=tax',
            servicos: '/servicos/contratos',
            'servico-novo': '/servicos/contratos/novo',
            conta: '/conta',
        };
        for (const [name, url] of Object.entries(targets)) {
            await visit(page, url, name);
            await shot(page, `${name}-${size}`, reviewDir, true);
        }
        await visit(page, targets.portal, 'portal');
        const share = (await page.locator('#portal-share-url').innerText()).trim();
        const tenant = await open(viewport, theme);
        await visit(tenant, share, 'portal do inquilino');
        await shot(tenant, `inquilino-${size}`, reviewDir, true);
        await tenant.context().close();
        await visit(page, '/painel', 'painel');
        await page.getByRole('button', { name: 'Record payment' }).first().click();
        await page.waitForTimeout(400);
        await shot(page, `dialogo-${size}`, reviewDir);
        await page.context().close();
    }
}

fs.mkdirSync(assetsDir, { recursive: true });
fs.mkdirSync(tmpDir, { recursive: true });
fs.writeFileSync(dbPath, '');
run('php', ['artisan', 'migrate:fresh', '--seed', '--force']);
run('npm', ['run', 'build']);
const server = spawn('php', ['artisan', 'serve', '--host=127.0.0.1', `--port=${port}`], {
    cwd: root,
    env,
    stdio: 'ignore',
});
try {
    await waitForServer();
    const browser = await chromium.launch({ channel: 'chrome' });
    try {
        await capture(browser);
    } finally {
        await browser.close();
    }
} finally {
    server.kill('SIGTERM');
    fs.rmSync(tmpDir, { recursive: true, force: true });
    fs.rmSync(dbPath, { force: true });
}
