'use strict';
// NODE_PATH=/private/tmp/client-quality-browser-deps/node_modules node tests/client_quality_layout_20261203.cjs
// Add --serve to inspect the same synthetic fixture manually. Never connects to the CRM.
const fs = require('node:fs');
const path = require('node:path');
const http = require('node:http');
const assert = require('node:assert/strict');
const {execFileSync} = require('node:child_process');
const root = path.resolve(__dirname, '..');
const evidence = process.env.CLIENT_QUALITY_EVIDENCE || '/private/tmp/client-quality-evidence';
const server = http.createServer((req, res) => {
    const url = new URL(req.url, 'http://127.0.0.1');
    res.setHeader('Cache-Control', 'no-store');
    if (url.pathname === '/') {
        const args = ['theme', 'state', 'locale', 'mode'].map((key, i) => url.searchParams.get(key) || ['smartchoice', 'full', 'english', 'fixed'][i]);
        if (!['smartchoice', 'perfex'].includes(args[0]) || !['full', 'empty'].includes(args[1]) || !['english', 'spanish'].includes(args[2]) || !['fixed', 'baseline'].includes(args[3])) { res.writeHead(400); res.end(); return; }
        res.setHeader('Content-Type', 'text/html; charset=utf-8');
        res.end(execFileSync('php', [path.join(__dirname, 'client_quality_layout_20261203.php'), '--render', ...args], {encoding: 'utf8'}));
        return;
    }
    const file = path.resolve(root, '.' + url.pathname);
    if (!file.startsWith(root + path.sep) || !/^\/(assets|modules\/sc_admin_fixes\/assets)\//.test(url.pathname) || !fs.existsSync(file) || !fs.statSync(file).isFile()) { res.writeHead(404); res.end(); return; }
    res.setHeader('Content-Type', file.endsWith('.css') ? 'text/css' : file.endsWith('.js') ? 'application/javascript' : 'application/octet-stream');
    res.end(fs.readFileSync(file));
});

function visibleMetrics() {
    const table = document.querySelector('.table-proposals');
    const viewport = table.parentElement;
    const tabs = [...document.querySelectorAll('.project_tab_overview').item(0).parentElement.querySelectorAll('a')];
    return {
        width: innerWidth,
        documentWidth: document.documentElement.scrollWidth,
        panelOverflow: getComputedStyle(document.querySelector('#dropdown-panel')).overflow,
        tableOverflow: getComputedStyle(viewport).overflowX,
        tableWidth: Math.round(table.getBoundingClientRect().width),
        viewportWidth: Math.round(viewport.getBoundingClientRect().width),
        tabOverflow: tabs.filter(a => a.getBoundingClientRect().right > innerWidth + 1 || a.getBoundingClientRect().left < -1).length,
        primary: getComputedStyle(document.querySelector('#variants .btn-primary')).backgroundColor,
        primaryColor: getComputedStyle(document.querySelector('#variants .btn-primary')).color,
        rowActionVisibility: getComputedStyle(document.querySelector('.table-contacts .row-options')).visibility
    };
}

async function isReachable(locator) {
    // Center the target away from the fixed customer header. Minimal scrolling can
    // leave an otherwise reachable cell underneath it and report false clipping.
    await locator.evaluate(element => element.scrollIntoView({block: 'center', inline: 'center', behavior: 'instant'}));
    await locator.scrollIntoViewIfNeeded();
    return locator.evaluate(element => {
        const rect = element.getBoundingClientRect();
        const x = (rect.left + rect.right) / 2, y = (rect.top + rect.bottom) / 2;
        const hit = document.elementFromPoint(x, y);
        return rect.width > 0 && rect.height > 0 && x >= 0 && x <= innerWidth && y >= 0 && y <= innerHeight && (hit === element || element.contains(hit));
    });
}

function formState(element) {
    return {
        action: element.getAttribute('action'),
        method: element.getAttribute('method'),
        enctype: element.enctype,
        fields: [...element.elements].map(field => ({
            tag: field.tagName, type: field.type, name: field.name,
            value: field.value, disabled: field.disabled, checked: field.checked
        })),
        submitted: [...new FormData(element).entries()]
    };
}

server.listen(0, '127.0.0.1', async () => {
    const base = 'http://127.0.0.1:' + server.address().port;
    if (process.argv.includes('--serve')) { console.log('Browser-ready synthetic fixture: ' + base + '/?theme=smartchoice&locale=spanish (theme=perfex; mode=baseline)'); return; }
    const {chromium} = require('playwright');
    let browser;
    const results = [];
    try {
        fs.mkdirSync(evidence, {recursive: true});
        browser = await chromium.launch({headless: true, executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE || '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome'});
        for (const theme of ['smartchoice', 'perfex']) {
            for (const width of [1440, 768, 390]) {
                for (const locale of ['english', 'spanish']) {
                    const page = await browser.newPage({viewport: {width, height: width === 390 ? 844 : 900}});
                    const errors = [];
                    page.on('pageerror', error => errors.push(error.message));
                    // Fonts and unrelated remote assets are excluded from this local fixture.
                    await page.route('**/*', route => route.request().url().startsWith(base) || route.request().url().startsWith('data:') ? route.continue() : route.abort());
                    const query = `?theme=${theme}&locale=${locale}`;
                    await page.goto(base + '/' + query + '&mode=baseline');
                    await page.locator('.dataTables_wrapper').first().waitFor();
                    const before = await page.evaluate(visibleMetrics);
                    await page.goto(base + '/' + query);
                    await page.locator('.scaf-client-table-scroll').first().waitFor();
                    const after = await page.evaluate(visibleMetrics);
                    assert.equal(after.panelOverflow, 'visible', 'Panel dropdown must escape rounded panel');
                    assert.equal(after.tableOverflow, 'auto', 'Only table viewport owns horizontal scrolling');
                    assert.ok(after.documentWidth <= width + 1, `Page must fit ${width}: ${JSON.stringify(after)}`);
                    assert.equal(after.tabOverflow, 0, 'Every project tab fits the page');
                    assert.equal(after.primary, 'rgb(4, 120, 87)', 'Primary brand green wins later CSS');
                    assert.equal(after.primaryColor, 'rgb(255, 255, 255)');
                    assert.equal(after.rowActionVisibility, 'visible');
                    assert.equal(await page.locator('.table-proposals thead th').count(), 7, 'Custom field and original headers preserved');
                    assert.equal(await page.locator('.table-proposals').evaluate(el => getComputedStyle(el).display), 'table', 'No unlabeled mobile cards');
                    assert.ok(await page.locator('.table-proposals thead th').evaluateAll(cells => cells.every(cell => cell.getBoundingClientRect().width >= 88)), 'Columns stay readable at every viewport');
                    assert.ok(await page.locator('.table-proposals').evaluate(table => {
                        const headers = [...table.querySelectorAll('thead th')];
                        return [...table.querySelector('tbody tr').cells].every((cell, index) => Math.abs(cell.getBoundingClientRect().left - headers[index].getBoundingClientRect().left) < 1);
                    }), 'Headers align with their data columns');
                    const form = await page.locator('#sentinel').evaluate(formState);
                    const actions = await page.locator('.table-contacts .row-options a').evaluateAll(links => links.map(a => a.outerHTML));
                    const region = page.locator('.scaf-client-table-scroll').first();
                    assert.ok(await region.getAttribute('aria-label'), 'Keyboard scroll region reuses translated headers');
                    await region.focus();
                    assert.equal(await region.evaluate(el => getComputedStyle(el).outlineStyle), 'solid', 'Keyboard focus is visible');
                    for (const action of await page.locator('.table-contacts .row-options a').all()) assert.ok(await isReachable(action), 'Edit/delete action reachable without hover');
                    assert.ok(await isReachable(page.locator('.table-proposals tbody td:last-child').first()), 'Final custom column reachable by scroll');
                    await page.locator('#dropdown-panel button').click();
                    assert.ok(await isReachable(page.locator('#dropdown-panel a').last()), 'Panel menu is not clipped');
                    await page.locator('#dropdown-panel button').click();
                    await page.locator('#variants .btn-primary').hover();
                    assert.equal(await page.locator('#variants .btn-primary').evaluate(el => getComputedStyle(el).backgroundColor), 'rgb(6, 95, 70)');
                    if (theme === 'perfex' && width === 390) {
                        const toggle = page.locator('.navbar-toggle');
                        await toggle.click();
                        await page.locator('#theme-navbar-collapse.in').waitFor();
                        assert.equal(await toggle.getAttribute('aria-expanded'), 'true');
                        for (const link of await page.locator('#theme-navbar-collapse > ul > li > a').all()) assert.ok(await isReachable(link), 'Expanded mobile nav link reachable');
                        await toggle.click();
                        await page.locator('#theme-navbar-collapse:not(.in):not(.collapsing)').waitFor({state: 'attached'});
                    }
                    if (theme === 'smartchoice' && width < 992) {
                        await page.locator('.sc-portal-more').click();
                        await page.locator('#wrapper.sc-portal-open').waitFor();
                        await page.keyboard.press('Escape');
                        assert.equal(await page.locator('#wrapper.sc-portal-open').count(), 0, 'Existing drawer closes with Escape');
                    }
                    assert.deepEqual(await page.locator('#sentinel').evaluate(formState), form, 'Form destination, fields and submitted CSRF untouched');
                    assert.deepEqual(await page.locator('.table-contacts .row-options a').evaluateAll(links => links.map(a => a.outerHTML)), actions, 'Original action URLs/classes retained');
                    await page.evaluate(() => {
                        document.querySelectorAll('.scaf-client-table-scroll').forEach(region => { region.scrollLeft = 0; });
                        window.scrollTo({top: 0, behavior: 'instant'});
                    });
                    await page.screenshot({path: path.join(evidence, `${theme}-${width}-${locale}.png`), fullPage: true});
                    await page.goto(base + '/' + query + '&state=empty');
                    await page.locator('.table-proposals .dataTables_empty').waitFor();
                    assert.equal(await page.locator('.table-proposals .dataTables_empty').getAttribute('colspan'), '7');
                    assert.deepEqual(errors, [], 'No new uncaught browser errors');
                    results.push({theme, width, locale, before, after});
                    await page.close();
                }
            }
        }
        fs.writeFileSync(path.join(evidence, 'results.json'), JSON.stringify(results, null, 2));
        console.log(`PASS ${results.length} theme/viewport/language combinations: source-rendered views, table bounds/actions, panel dropdown, mobile navigation, primary variants, focus, empty rows, unchanged forms/CSRF; ${evidence}`);
    } catch (error) {
        console.error(error);
        process.exitCode = 1;
    } finally {
        if (browser) await browser.close();
        server.close();
    }
});
