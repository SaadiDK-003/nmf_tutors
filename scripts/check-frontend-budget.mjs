#!/usr/bin/env node
/**
 * Fails the production build when public-site JS regressions return:
 * eager Inertia pages, Book Demo on first paint, debug ingest, oversized entry.
 */
import { readFileSync, existsSync, readdirSync, statSync } from 'node:fs';
import { gzipSync } from 'node:zlib';
import { resolve, dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const errors = [];

function read(rel) {
    return readFileSync(join(root, rel), 'utf8');
}

function fail(message) {
    errors.push(message);
}

function scanSources(dirRel) {
    const abs = join(root, dirRel);
    if (!existsSync(abs)) {
        return;
    }

    const stack = [abs];
    const forbiddenInSource = [
        { re: /127\.0\.0\.1:7448/, label: 'debug ingest host 127.0.0.1:7448' },
        { re: /X-Debug-Session-Id/, label: 'X-Debug-Session-Id header' },
        { re: /debug-[a-f0-9]+\.log/, label: 'debug session log path' },
    ];

    while (stack.length) {
        const dir = stack.pop();
        for (const entry of readdirSync(dir, { withFileTypes: true })) {
            const path = join(dir, entry.name);
            if (entry.isDirectory()) {
                if (entry.name === 'node_modules' || entry.name === 'vendor') {
                    continue;
                }
                stack.push(path);
                continue;
            }
            if (!/\.(jsx?|tsx?|php)$/.test(entry.name)) {
                continue;
            }
            const text = readFileSync(path, 'utf8');
            for (const rule of forbiddenInSource) {
                if (rule.re.test(text)) {
                    fail(`${path.slice(root.length + 1)} contains ${rule.label} — remove before shipping.`);
                }
            }
        }
    }
}

// --- Source guards ---------------------------------------------------------
const appJsx = read('resources/js/app.jsx');
// Only flag real glob options, not comments that mention eager:true.
if (/import\.meta\.glob\s*\([\s\S]*?eager\s*:\s*true/.test(appJsx)) {
    fail('resources/js/app.jsx must not use eager:true — that ships every Inertia page on first visit.');
}

const homeLayout = read('resources/js/Components/CmsEditor/layouts/HomeLayout.jsx');
if (/^import\s+BookDemoModal\s+from\s+/m.test(homeLayout)) {
    fail('HomeLayout must lazy-load BookDemoModal (static import pulls phone/select on first paint).');
}
if (!/lazy\s*\(\s*\(\)\s*=>\s*import\(['"]\.\.\/\.\.\/BookDemoModal['"]\)/.test(homeLayout)) {
    fail('HomeLayout must keep BookDemoModal as React.lazy(() => import(...)).');
}

for (const dir of ['resources/js', 'app']) {
    scanSources(dir);
}

// --- Build / manifest guards -----------------------------------------------
const manifestPath = join(root, 'public/build/manifest.json');
if (!existsSync(manifestPath)) {
    fail('public/build/manifest.json missing — run vite build before this check.');
} else {
    const manifest = JSON.parse(readFileSync(manifestPath, 'utf8'));
    const homeKey = 'resources/js/Pages/Public/Home.jsx';
    const home = manifest[homeKey];
    if (!home) {
        fail(`manifest missing ${homeKey}`);
    } else {
        const bannedStatic = [
            'BookDemoModal',
            'PhoneInputWithCountry',
            'OptionSearchSelect',
            'RegistrationFormFields',
            'country-state-city',
        ];
        const staticImports = [...(home.imports || []), home.file || ''].join('\n');
        for (const name of bannedStatic) {
            if (staticImports.includes(name)) {
                fail(`Home static import graph includes ${name} — keep it dynamic/lazy.`);
            }
        }
        const dynamic = home.dynamicImports || [];
        if (!dynamic.some((id) => id.includes('BookDemoModal'))) {
            fail('Home must list BookDemoModal under dynamicImports in the Vite manifest.');
        }
    }

    const app = manifest['resources/js/app.jsx'];
    if (!app?.file) {
        fail('manifest missing resources/js/app.jsx entry file');
    } else {
        const appPath = join(root, 'public/build', app.file);
        if (!existsSync(appPath)) {
            fail(`entry file missing: ${app.file}`);
        } else {
            const raw = readFileSync(appPath);
            const gzipped = gzipSync(raw).length;
            const maxGzip = 180_000; // ~117KB today; fail if entry balloons again
            if (gzipped > maxGzip) {
                fail(
                    `app entry gzip ${gzipped} bytes exceeds budget ${maxGzip} — investigate eager imports / vendor weight.`,
                );
            }

            if (Array.isArray(app.imports) && app.imports.some((id) => id.includes('/Pages/'))) {
                fail('app.jsx entry statically imports Pages/* — pages must stay dynamic.');
            }
        }
    }

    for (const [key, chunk] of Object.entries(manifest)) {
        if (!chunk?.file || !/lib-|country-state/.test(`${chunk.file}${key}`)) {
            continue;
        }
        const size = statSync(join(root, 'public/build', chunk.file)).size;
        if (size > 500_000 && chunk.isEntry) {
            fail(`oversized geo/lib chunk marked as entry: ${chunk.file}`);
        }
    }
}

if (errors.length) {
    console.error('\nFrontend performance budget failed:\n');
    for (const message of errors) {
        console.error(`  • ${message}`);
    }
    console.error('\nSee .ai/rules/frontend-performance.md\n');
    process.exit(1);
}

console.log('Frontend performance budget OK.');
