import { readFileSync, readdirSync, existsSync, mkdirSync, renameSync, writeFileSync } from 'node:fs';
import { createRequire } from 'node:module';
import { dirname, join, resolve, sep } from 'node:path';

const require = createRequire(import.meta.url);
const views = resolve('resources/views');
const output = resolve('public/vendor/bootstrap-icons-1.13.2/icons.svg');

function generateSprite() {
    const names = new Set();
    let needsFullSprite = false;

    for (const file of readdirSync(views, { recursive: true })) {
        if (!file.endsWith('.blade.php')) continue;
        const template = readFileSync(join(views, file), 'utf8').replace(/\{\{--[\s\S]*?--\}\}|<!--[\s\S]*?-->/g, '');
        for (const [tag] of template.matchAll(/<x-icon(?=[\s/>])(?:[^>"']|"[^"]*"|'[^']*')*>/g)) {
            const name = tag.match(/\sname\s*=\s*(["'])([a-z0-9-]+)\1/);
            if (name) names.add(name[2]);
            else needsFullSprite = true; // A bound Blade name can resolve to any icon at runtime.
        }
    }

    const fullSprite = readFileSync(require.resolve('bootstrap-icons/bootstrap-icons.svg'), 'utf8');
    const symbols = [];
    for (const [symbol, id] of fullSprite.matchAll(/<symbol\b[^>]*\bid="([^"]+)"[^>]*>[\s\S]*?<\/symbol>/g)) {
        if (names.delete(id)) symbols.push(symbol);
    }
    if (names.size) throw new Error(`Unknown Bootstrap icon in Blade: ${[...names].join(', ')}`);

    const sprite = needsFullSprite ? fullSprite : [
        '<svg xmlns="http://www.w3.org/2000/svg">',
        '<!-- Generated from Blade views. Bootstrap Icons 1.13.2 · MIT License -->',
        ...symbols,
        '</svg>',
        '',
    ].join('\n');
    if (existsSync(output) && readFileSync(output, 'utf8') === sprite) return;
    mkdirSync(dirname(output), { recursive: true });
    const temporary = `${output}.${process.pid}.tmp`;
    writeFileSync(temporary, sprite);
    renameSync(temporary, output);
}

export default function bladeIcons() {
    return {
        name: 'blade-icons',
        buildStart: generateSprite,
        configureServer(server) {
            server.watcher.add(views);
            server.watcher.on('all', (event, file) => {
                if (!['add', 'change', 'unlink'].includes(event) ||
                    !resolve(file).startsWith(views + sep) || !file.endsWith('.blade.php')) return;
                try {
                    generateSprite();
                } catch (error) {
                    server.config.logger.error(error.message);
                }
            });
        },
    };
}
