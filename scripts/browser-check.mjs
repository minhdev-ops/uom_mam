import { chromium } from '/home/wanmin/.nvm/versions/node/v24.22.1/lib/node_modules/playwright/index.mjs';

const BASE = 'http://127.0.0.1:8000';
const out = '/home/wanmin/1.Work/03.Project/2026/uom_mam/docs/verification/screens';

const browser = await chromium.launch();

async function shot(page, name, width) {
    await page.setViewportSize({ width, height: 844 });
    await page.goto(page.url(), { waitUntil: 'networkidle' }).catch(() => {});
}

const ctx = await browser.newContext();
const page = await ctx.newPage();

async function capture(path, name, width, login) {
    await page.setViewportSize({ width, height: 844 });
    await page.goto(BASE + path, { waitUntil: 'networkidle' });
    if (login) {
        await page.fill('input[name="email"]', login[0]);
        await page.fill('input[name="password"]', login[1]);
        await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), page.click('button[type="submit"]')]);
        await page.goto(BASE + path, { waitUntil: 'networkidle' });
    }
    const metrics = await page.evaluate(() => ({
        overflow: document.documentElement.scrollWidth > window.innerWidth + 1 ? 'TRÀN' : 'ok',
        small: [...document.querySelectorAll('button, a[href], input, textarea, select')]
            .filter((el) => { const b = el.getBoundingClientRect(); return b.height > 0 && b.height < 32; }).length,
        h: document.documentElement.scrollHeight,
    }));
    await page.screenshot({ path: `${out}/${name}-${width}.png`, fullPage: true });
    console.log(`${name}@${width}: overflow=${metrics.overflow} small=${metrics.small} h=${metrics.h}`);
}

await capture('/', 'feed', 390);
await capture('/', 'feed', 1440);

const detail = await (await fetch(BASE + '/')).text();
const m = detail.match(/href="http:\/\/127\.0\.0\.1:8000(\/i\/[a-z0-9-]+)"/);
const detailPath = m ? m[1] : '/';
await capture(detailPath, 'detail', 390);
await capture(detailPath, 'detail', 1440);

await capture('/login', 'login', 390);
await capture('/register', 'register', 390);

await browser.close();
