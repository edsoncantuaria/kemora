import { expect, Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

export const viewports = [
    { name: '1440', width: 1440, height: 900 },
    { name: '768', width: 768, height: 1024 },
    { name: '390', width: 390, height: 844 },
] as const;

export async function setTheme(page: Page, theme: 'light' | 'dark') {
    await page.addInitScript((t) => {
        try {
            localStorage.setItem('kemora-theme', t);
        } catch {
            /* ignore */
        }
    }, theme);
}

export async function assertNoHorizontalOverflow(page: Page) {
    const overflow = await page.evaluate(() => {
        const el = document.documentElement;
        return {
            scrollWidth: el.scrollWidth,
            clientWidth: el.clientWidth,
            diff: el.scrollWidth - el.clientWidth,
        };
    });
    expect(
        overflow.diff,
        `overflow horizontal em ${page.url()}: ${await page.evaluate(() =>
            [...document.querySelectorAll('body *')]
                .filter((e) => e.getBoundingClientRect().right > innerWidth + 2)
                .slice(0, 5)
                .map((e) => `${e.tagName}.${e.className}`)
                .join(', ')
        )} scrollWidth=${overflow.scrollWidth} clientWidth=${overflow.clientWidth}`
    ).toBeLessThanOrEqual(2);
}

/** Controles visíveis das áreas informadas precisam de pelo menos 44×44px. */
export async function assertTouchTargets(page: Page, areas: string) {
    const small = await page.evaluate(
        (selector) =>
            [...document.querySelectorAll(selector)]
                .flatMap((area) => [...area.querySelectorAll('a[href], button')])
                .map((el) => ({ el, box: el.getBoundingClientRect() }))
                .filter(({ box }) => box.width > 0 && (box.width < 43.5 || box.height < 43.5))
                .map(({ el, box }) => `${el.textContent?.trim()} ${box.width}x${box.height}`),
        areas
    );
    expect(small, 'alvos menores que 44px').toEqual([]);
}

export async function runAxe(page: Page, context: string) {
    const results = await new AxeBuilder({ page }).analyze();
    const serious = results.violations.filter((v) =>
        ['serious', 'critical'].includes(v.impact ?? '')
    );
    expect(
        serious,
        `Axe violações (${context}): ${JSON.stringify(
            serious.map((v) => ({
                id: v.id,
                impact: v.impact,
                nodes: v.nodes.length,
                help: v.help,
            })),
            null,
            2
        )}`
    ).toEqual([]);
}

type ContrastFailure = {
    text: string;
    ratio: number;
    required: number;
    fg: string;
    bg: string;
    fontSize: string;
    fontWeight: string;
};

export async function assertInteractiveContrast(page: Page, context: string) {
    const failures = await page.evaluate<ContrastFailure[]>(() => {
        function parseColor(value: string): [number, number, number, number] | null {
            const m = value.match(/rgba?\(([^)]+)\)/);
            if (!m) return null;
            const parts = m[1].split(',').map((p) => parseFloat(p.trim()));
            if (parts.length < 3 || parts.some((n) => Number.isNaN(n))) return null;
            return [parts[0], parts[1], parts[2], parts[3] ?? 1];
        }

        function srgbToLinear(c: number): number {
            const s = c / 255;
            return s <= 0.04045 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
        }

        function luminance(rgb: [number, number, number]): number {
            const [r, g, b] = rgb.map(srgbToLinear);
            return 0.2126 * r + 0.7152 * g + 0.0722 * b;
        }

        function blend(
            fg: [number, number, number, number],
            bg: [number, number, number, number]
        ): [number, number, number] {
            const a = fg[3];
            return [
                fg[0] * a + bg[0] * (1 - a),
                fg[1] * a + bg[1] * (1 - a),
                fg[2] * a + bg[2] * (1 - a),
            ];
        }

        function effectiveBackground(el: Element): [number, number, number, number] {
            let current: Element | null = el;
            // Walk up to find a non-transparent background; default to white.
            while (current) {
                const bg = parseColor(getComputedStyle(current).backgroundColor);
                if (bg && bg[3] > 0.001) {
                    // If semi-transparent, blend over white for a conservative result.
                    if (bg[3] < 1) {
                        const blended = blend(bg, [255, 255, 255, 1]);
                        return [blended[0], blended[1], blended[2], 1];
                    }
                    return bg;
                }
                current = current.parentElement;
            }
            return [255, 255, 255, 1];
        }

        function ratio(fg: [number, number, number], bg: [number, number, number]): number {
            const l1 = luminance(fg);
            const l2 = luminance(bg);
            const lighter = Math.max(l1, l2);
            const darker = Math.min(l1, l2);
            return (lighter + 0.05) / (darker + 0.05);
        }

        function isVisible(el: Element): boolean {
            const style = getComputedStyle(el);
            if (
                style.display === 'none' ||
                style.visibility === 'hidden' ||
                parseFloat(style.opacity) === 0
            )
                return false;
            const rect = el.getBoundingClientRect();
            if (rect.width === 0 || rect.height === 0) return false;
            return true;
        }

        const nodes = Array.from(
            document.querySelectorAll('a, button, [role="button"], input[type="submit"]')
        );
        const out: ContrastFailure[] = [];
        for (const el of nodes) {
            if (!isVisible(el)) continue;
            const style = getComputedStyle(el);
            const fg = parseColor(style.color);
            if (!fg) continue;
            const bg = effectiveBackground(el);
            const fgRgb = blend(fg, bg);
            const bgRgb: [number, number, number] = [bg[0], bg[1], bg[2]];
            const r = ratio(fgRgb, bgRgb);
            const fontSize = parseFloat(style.fontSize);
            const fontWeight = parseInt(style.fontWeight, 10) || 400;
            const isLarge = fontSize >= 18 || (fontSize >= 14 && fontWeight >= 700);
            const required = isLarge ? 3 : 4.5;
            if (r + 0.02 < required) {
                out.push({
                    text: (el.textContent || '').trim().slice(0, 60),
                    ratio: Math.round(r * 100) / 100,
                    required,
                    fg: style.color,
                    bg: style.backgroundColor,
                    fontSize: style.fontSize,
                    fontWeight: style.fontWeight,
                });
            }
        }
        return out;
    });

    expect(
        failures,
        `Contraste insuficiente (${context}): ${JSON.stringify(failures, null, 2)}`
    ).toEqual([]);
}

export async function loginAsDemo(page: Page) {
    await page.goto('/entrar');
    await page.getByLabel('E-mail').fill('demo@kemora.example');
    await page.getByLabel('Senha').fill('senha-demo-1234');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await page.waitForURL(/\/painel/);
}
