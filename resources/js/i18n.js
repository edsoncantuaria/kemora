let strings = null;

export function t(key, replace = {}) {
    if (strings === null) {
        try {
            strings = JSON.parse(document.getElementById('i18n')?.textContent || '{}');
        } catch {
            strings = {};
        }
    }

    return Object.entries(replace).reduce(
        (text, [name, value]) => text.replaceAll(`:${name}`, value),
        strings[key] ?? key
    );
}

export function locale() {
    return document.documentElement.lang || 'en';
}
