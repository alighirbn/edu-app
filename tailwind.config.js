const defaultTheme = require('tailwindcss/defaultTheme');
const colors = require('tailwindcss/colors');
const plugin = require('tailwindcss/plugin');

/*
 * الوضع المظلم عبر متغيرات CSS:
 * الألوان "الفاتحة" (bg-white, bg-gray-50..300, bg-<لون>-50..200, حدود فاتحة)
 * والنصوص "الغامقة" (text-gray-400..900, text-black, text-<لون>-600..900)
 * صارت متغيرات تتبدّل تحت html.dark-mode. الألوان الوسطى (أزرار bg-blue-600 ...) ثابتة.
 * القيم الداكنة معرّفة هنا بمكان واحد (darkValues) — resources/css/dark-mode.css للباقي فقط.
 */

const PALETTES = ['blue', 'green', 'red', 'yellow', 'indigo', 'purple', 'orange', 'amber', 'pink', 'teal', 'sky', 'emerald'];

const DARK = {
    surface: '#1e2021', // --bg-secondary
    text: '#e8e6e3',
    textSecondary: '#c9c5c0',
    textMuted: '#aba9a6',
    textFaint: '#8e8b87',
    border: '#3e4446',
};

const hexToRgb = (hex) => {
    const h = hex.replace('#', '');
    return [0, 2, 4].map((i) => parseInt(h.slice(i, i + 2), 16));
};
const ch = (hex) => hexToRgb(hex).join(' ');
// يمزج لون مع خلفية الوضع المظلم بنسبة معينة — يعطي "صبغة" داكنة للألوان الفاتحة
const tint = (hex, amount) => {
    const a = hexToRgb(hex);
    const b = hexToRgb(DARK.surface);
    return a.map((v, i) => Math.round(b[i] + (v - b[i]) * amount)).join(' ');
};
const v = (name) => `rgb(var(--c-${name}) / <alpha-value>)`;

// name -> [light channels, dark channels]
const vars = {
    'bg-white': [ch('#ffffff'), ch(DARK.surface)],
    'bg-gray-50': [ch(colors.gray[50]), ch('#232526')],
    'bg-gray-100': [ch(colors.gray[100]), ch('#2a2d2e')],
    'bg-gray-200': [ch(colors.gray[200]), ch('#33383a')],
    'bg-gray-300': [ch(colors.gray[300]), ch('#41474a')],
    'text-black': [ch('#000000'), ch(DARK.text)],
    'text-gray-400': [ch(colors.gray[400]), ch(DARK.textFaint)],
    'text-gray-500': [ch(colors.gray[500]), ch(DARK.textMuted)],
    'text-gray-600': [ch(colors.gray[600]), ch(DARK.textSecondary)],
    'text-gray-700': [ch(colors.gray[700]), ch(DARK.text)],
    'text-gray-800': [ch(colors.gray[800]), ch(DARK.text)],
    'text-gray-900': [ch(colors.gray[900]), ch(DARK.text)],
    'border-gray-100': [ch(colors.gray[100]), ch('#33383a')],
    'border-gray-200': [ch(colors.gray[200]), ch(DARK.border)],
    'border-gray-300': [ch(colors.gray[300]), ch('#4a5154')],
};
for (const c of PALETTES) {
    const p = colors[c];
    Object.assign(vars, {
        [`bg-${c}-50`]: [ch(p[50]), tint(p[500], 0.1)],
        [`bg-${c}-100`]: [ch(p[100]), tint(p[500], 0.18)],
        [`bg-${c}-200`]: [ch(p[200]), tint(p[500], 0.3)],
        [`text-${c}-600`]: [ch(p[600]), ch(p[400])],
        [`text-${c}-700`]: [ch(p[700]), ch(p[400])],
        [`text-${c}-800`]: [ch(p[800]), ch(p[300])],
        [`text-${c}-900`]: [ch(p[900]), ch(p[300])],
        [`border-${c}-100`]: [ch(p[100]), tint(p[500], 0.25)],
        [`border-${c}-200`]: [ch(p[200]), tint(p[500], 0.35)],
        [`border-${c}-300`]: [ch(p[300]), tint(p[500], 0.5)],
    });
}

// يبني كائن ألوان Tailwind من أسماء المتغيرات: prefix 'bg' -> { white, gray: {50..}, blue: {50..} }
const themeFor = (prefix) => {
    const out = {};
    for (const name of Object.keys(vars)) {
        if (!name.startsWith(prefix + '-')) continue;
        const [color, shade] = name.slice(prefix.length + 1).split('-');
        if (shade === undefined) out[color] = v(name);
        else (out[color] = out[color] || {})[shade] = v(name);
    }
    return out;
};

const bg = themeFor('bg');

module.exports = {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            backgroundColor: bg,
            gradientColorStops: bg,
            textColor: themeFor('text'),
            // DEFAULT = لون كلاس .border بدون لون (preflight)
            borderColor: { ...themeFor('border'), DEFAULT: v('border-gray-200') },
        },
    },

    plugins: [
        require('@tailwindcss/forms'),
        plugin(({ addBase }) => {
            const light = {};
            const dark = {};
            for (const [name, [l, d]] of Object.entries(vars)) {
                light[`--c-${name}`] = l;
                dark[`--c-${name}`] = d;
            }
            addBase({ ':root': light, 'html.dark-mode': dark });
        }),
    ],
};
