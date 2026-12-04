import assert from 'node:assert/strict';
import { mkdir } from 'node:fs/promises';
import { chromium } from 'playwright';

const site = (process.env.DOCS_SITE_URL || 'http://127.0.0.1:8765/laravel-auditor').replace(/\/$/, '');
const base = new URL(site).pathname.replace(/\/$/, '');
const hubs = ['overview', 'php', 'rust', 'go'];
const output = 'build/docs-browser';
await mkdir(output, { recursive: true });

const browser = await chromium.launch();
try {
    const desktop = await browser.newContext({ viewport: { width: 1440, height: 1000 }, permissions: ['clipboard-read', 'clipboard-write'] });
    const page = await desktop.newPage();
    const errors = [];
    page.on('pageerror', error => errors.push(error.message));
    page.on('response', response => {
        if (response.url().startsWith(site + '/') && response.status() >= 400) {
            errors.push(response.status() + ' ' + response.url());
        }
    });
    const waitAt = async (route, target = page) => {
        await target.waitForURL(site + route);
        await target.locator('html.docsmith-js').waitFor();
    };
    await page.goto(site + '/');
    await waitAt('/overview/');
    await page.goto(site + '/?legacy=1#choose-your-framework');
    await page.waitForURL(url => url.pathname === base + '/overview/'
        && url.search === '?legacy=1' && url.hash === '#choose-your-framework');
    assert.equal(await page.locator('#choose-your-framework').count(), 1);
    for (const hub of hubs) {
        const select = page.locator('[data-docsmith-hub-select]');
        await select.selectOption(base + '/' + hub + '/');
        await waitAt('/' + hub + '/');
        assert.equal(await select.inputValue(), base + '/' + hub + '/');
        assert.equal(await page.locator('[data-nav-item].active').count(), 1);
        await page.screenshot({ path: output + '/' + hub + '-desktop.png', fullPage: true });
    }
    await page.goto(site + '/php/installation/');
    await waitAt('/php/installation/');
    const theme = page.locator('[data-docsmith-theme-toggle]');
    const previousTheme = await page.locator('html').getAttribute('data-docsmith-theme');
    await theme.click();
    assert.notEqual(await page.locator('html').getAttribute('data-docsmith-theme'), previousTheme);
    await page.screenshot({ path: output + '/php-dark-toggle.png' });
    await theme.click();
    const copy = page.getByRole('button', { name: 'Copy code block' }).first();
    await copy.click();
    await page.getByRole('button', { name: 'Code copied' }).waitFor();
    const text = await page.evaluate(() => navigator.clipboard.readText());
    assert.ok(text.includes('composer require'));
    const toc = page.locator('[data-docsmith-toc-link], .toc-links a[href^="#"]').first();
    const fragment = await toc.getAttribute('href');
    assert.ok(fragment?.startsWith('#'));
    await toc.click();
    await page.waitForURL(site + '/php/installation/' + fragment);
    const next = page.locator('.pager-link-next');
    await next.click();
    await waitAt('/php/usage/');
    await page.locator('.pager-link').filter({ hasText: 'Previous' }).click();
    await waitAt('/php/installation/');

    for (const hub of ['php', 'rust', 'go']) {
        await page.goto(site + '/' + hub + '/');
        await waitAt('/' + hub + '/');
        await page.keyboard.press('Control+k');
        const input = page.locator('[data-docsmith-search-overlay-input]');
        await input.fill('installation');
        const results = page.locator('[data-docsmith-search-overlay-results] a');
        await results.first().waitFor();
        const links = await results.evaluateAll(items => items.map(item => item.href));
        assert.ok(links.every(link => link.startsWith(site + '/' + hub + '/')));
        const installation = results.filter({ hasText: /installation/i }).first();
        await installation.click();
        await waitAt('/' + hub + '/installation/');
    }
    await page.goto(site + '/installation/?source=legacy#with-laravel-boost');
    await waitAt('/php/installation/?source=legacy#with-laravel-boost');
    assert.equal(await page.locator('#with-laravel-boost').count(), 1);
    await page.goto(site + '/installation?source=legacy#with-laravel-boost');
    await page.waitForURL(url => url.pathname === base + '/php/installation/'
        && url.search === '?source=legacy' && url.hash === '#with-laravel-boost');
    assert.equal(await page.locator('#with-laravel-boost').count(), 1);
    assert.deepEqual(errors, []);
    await desktop.close();

    const noJavaScript = await browser.newContext({ javaScriptEnabled: false });
    const fallbackPage = await noJavaScript.newPage();
    await fallbackPage.goto(site + '/installation/');
    await fallbackPage.waitForURL(url => url.pathname === base + '/php/installation/');
    assert.equal(await fallbackPage.getByRole('heading', { name: 'Installation', exact: true }).count(), 1);
    await noJavaScript.close();

    const mobile = await browser.newContext({ viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2 });
    const mobilePage = await mobile.newPage();
    for (const hub of hubs) {
        await mobilePage.goto(site + '/' + hub + '/');
        await waitAt('/' + hub + '/', mobilePage);
        assert.ok(await mobilePage.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1));
        const menu = mobilePage.locator('[data-docsmith-menu-toggle]');
        await menu.click();
        assert.equal(await menu.getAttribute('aria-expanded'), 'true');
        const select = mobilePage.locator('[data-docsmith-hub-select]');
        assert.equal(await select.inputValue(), base + '/' + hub + '/');
        await mobilePage.screenshot({ path: output + '/' + hub + '-mobile.png' });
        const other = hubs[(hubs.indexOf(hub) + 1) % hubs.length];
        await select.selectOption(base + '/' + other + '/');
        await waitAt('/' + other + '/', mobilePage);
    }
    await mobile.close();
    console.log('Desktop and mobile hub navigation, search, theme, copy, pager, anchors and legacy redirect passed.');
} finally {
    await browser.close();
}
