import { createRequire } from 'node:module';
import { readFileSync, writeFileSync } from 'node:fs';

// Ambil hanya ikon yang digunakan Blade, bukan seluruh katalog untuk klien.
const { icons } = createRequire(import.meta.url)('lucide');
const names = [
    'menu', 'x', 'log-out', 'plus', 'arrow-down-left', 'arrow-up-right', 'arrow-left',
    'chevron-left', 'chevron-right', 'chevron-down', 'package', 'package-open', 'circle-check',
    'triangle-alert', 'search', 'archive', 'archive-restore', 'pencil', 'trash-2', 'info',
    'history', 'list-restart', 'circle-alert', 'check', 'boxes', 'tags', 'clipboard-list',
    'store', 'user-round', 'arrow-left-right', 'eye', 'eye-off', 'calculator',
];

function symbol(name) {
    const key = name.split('-').map(word => word[0].toUpperCase() + word.slice(1)).join('');
    if (!icons[key]) throw Error('Ikon tidak tersedia: ' + name);
    const shapes = icons[key].map(([tag, attributes]) => {
        const attrs = Object.entries(attributes).map(([k,v]) => k + '="' + v + '"').join(' ');
        return '<' + tag + ' ' + attrs + '/>';
    });
    return '<symbol id="' + name + '" viewBox="0 0 24 24">' + shapes.join('') + '</symbol>';
}

const license = readFileSync('node_modules/lucide/LICENSE', 'utf8').replaceAll('--', '—');
writeFileSync('public/icons.svg', [
    '<svg xmlns="http://www.w3.org/2000/svg">', '<!-- ' + license + ' -->',
    ...names.map(symbol), '</svg>',
].join('\n'));
