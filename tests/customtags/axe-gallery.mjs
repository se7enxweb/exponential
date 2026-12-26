#!/usr/bin/env node
/**
 * Checks the custom tag gallery pages with axe-core against WCAG 2.2 AA (the rules tagged wcag2a, wcag2aa, wcag21a,
 * wcag21aa and wcag22aa), each page in light and in dark mode. The pages are written by
 * tests/tests/kernel/classes/customtags/expCustomTagGalleryWriterTest.php and served over HTTP, so the style sheets
 * they link load as on a site.
 *
 *   node tests/customtags/axe-gallery.mjs --base http://127.0.0.1:8099/var/tmp/customtag-gallery \
 *        --index var/tmp/customtag-gallery/index.json [--report var/tmp/axe-report.json] [--summary <file>]
 *
 * Needs the npm packages playwright and axe-core (installed by the workflow next to this file, never a dependency
 * of the kernel). Dark mode: the browser's colour scheme is dark and <html> carries data-theme="dark", the two ways
 * customtags.css follows. Exit code 1 when a page has a violation (each named with its tag, rule and element),
 * 2 when the pages could not be checked.
 */

import { readFileSync, writeFileSync, appendFileSync } from 'node:fs';
import { createRequire } from 'node:module';

const require = createRequire(import.meta.url);
const args = Object.fromEntries(process.argv.slice(2).reduce((pairs, arg, i, all) => {
    if (arg.startsWith('--')) pairs.push([arg.slice(2), all[i + 1] && !all[i + 1].startsWith('--') ? all[i + 1] : 'true']);
    return pairs;
}, []));
if (!args.base || !args.index) {
    console.error('usage: axe-gallery.mjs --base <url of the gallery directory> --index <index.json> [--report <file>] [--summary <file>]');
    process.exit(2);
}

let chromium, axeSource;
try {
    ({ chromium } = require('playwright'));
    axeSource = readFileSync(require.resolve('axe-core/axe.min.js'), 'utf8');
} catch (error) {
    console.error('playwright and axe-core are needed: npm install --no-save playwright axe-core (' + error.message + ')');
    process.exit(2);
}

const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const index = JSON.parse(readFileSync(args.index, 'utf8'));
let browser;
try {
    browser = await chromium.launch();
} catch (error) {
    console.error('the browser did not start (npx playwright install --with-deps chromium): ' + error.message.split('\n')[0]);
    process.exit(2);
}
const results = [];
let violations = 0;

try {
    for (const [family, entry] of Object.entries(index)) {
        for (const theme of ['light', 'dark']) {
            const context = await browser.newContext({ colorScheme: theme, reducedMotion: 'reduce', viewport: { width: 1440, height: 900 } });
            const page = await context.newPage();
            const errors = [];
            page.on('pageerror', (error) => errors.push(error.message));
            const response = await page.goto(args.base.replace(/\/$/, '') + '/' + entry.page, { waitUntil: 'load' });
            if (!response || !response.ok()) throw new Error(`${entry.page}: HTTP ${response ? response.status() : 'no response'}`);
            if (theme === 'dark') await page.evaluate(() => document.documentElement.setAttribute('data-theme', 'dark'));
            await page.addScriptTag({ content: axeSource });
            const found = await page.evaluate(async (tags) => {
                const outcome = await window.axe.run(document, { runOnly: { type: 'tag', values: tags }, resultTypes: ['violations'] });
                return outcome.violations.map((violation) => ({
                    id: violation.id,
                    impact: violation.impact,
                    help: violation.help,
                    nodes: violation.nodes.map((node) => {
                        const element = document.querySelector(node.target[0]);
                        const item = element ? element.closest('[data-gallery-tag]') : null;
                        return { tag: item ? item.getAttribute('data-gallery-tag') : '(page)', target: node.target.join(' '), summary: node.failureSummary };
                    }),
                }));
            }, TAGS);
            const count = found.reduce((sum, violation) => sum + violation.nodes.length, 0);
            violations += count + errors.length;
            results.push({ family, theme, tags: entry.tags.length, violations: found, scriptErrors: errors });
            console.log(`${count || errors.length ? 'FAIL' : 'PASS'} ${family} (${theme}): ${entry.tags.length} tags, ${count} violation(s)${errors.length ? ', ' + errors.length + ' script error(s)' : ''}`);
            for (const violation of found) {
                for (const node of violation.nodes) {
                    console.log(`  ${node.tag}: ${violation.id} (${violation.impact}) ${violation.help} -- ${node.target}`);
                    if (process.env.GITHUB_ACTIONS) console.log(`::error title=WCAG 2.2 AA ${family} ${theme}::${node.tag}: ${violation.id}: ${violation.help}`);
                }
            }
            for (const error of errors) console.log(`  script error: ${error}`);
            await context.close();
        }
    }
} catch (error) {
    console.error(error.message);
    await browser.close();
    process.exit(2);
}
await browser.close();

if (args.report) writeFileSync(args.report, JSON.stringify(results, null, 2) + '\n');
if (args.summary) {
    const lines = ['### Custom tags: WCAG 2.2 AA (axe-core)', '', '| Family | Mode | Tags | Violations |', '| --- | --- | ---: | ---: |'];
    for (const result of results) {
        lines.push(`| ${result.family} | ${result.theme} | ${result.tags} | ${result.violations.reduce((sum, v) => sum + v.nodes.length, 0) + result.scriptErrors.length} |`);
    }
    appendFileSync(args.summary, lines.join('\n') + '\n');
}
process.exit(violations ? 1 : 0);
