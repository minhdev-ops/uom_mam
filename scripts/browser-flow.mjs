import { chromium } from '/home/wanmin/.nvm/versions/node/v24.22.1/lib/node_modules/playwright/index.mjs';

const BASE = 'http://127.0.0.1:8000';
const out = '/home/wanmin/1.Work/03.Project/2026/uom_mam/docs/verification/screens';

const browser = await chromium.launch();
const ctx = await browser.newContext({ viewport: { width: 1280, height: 900 } });
const page = await ctx.newPage();

async function login(email) {
    await page.goto(BASE + '/login', { waitUntil: 'networkidle' });
    await page.fill('input[name="email"]', email);
    await page.fill('input[name="password"]', 'password');
    await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), page.click('button[type="submit"]')]);
    console.log('login ->', page.url());
}

await login('member@uom.test');

const feed = await (await fetch(BASE + '/')).text();
const links = [...feed.matchAll(/href="http:\/\/127\.0\.0\.1:8000(\/i\/[a-z0-9-]+)"/g)].map(x => x[1]); const m = [null, links[0]];
await page.goto(BASE + m[1], { waitUntil: 'networkidle' });
console.log('detail ->', await page.title());

const voteBtn = page.locator('[data-vote="need"]').first();
const before = await voteBtn.locator('[data-vote-count]').innerText();
await voteBtn.click();
await page.waitForTimeout(900);
const after = await voteBtn.locator('[data-vote-count]').innerText();
console.log(`vote need: ${before} -> ${after} active=${await voteBtn.getAttribute('data-active')}`);

await page.fill('textarea[name="body"]', 'Góp ý thử nghiệm: nên thêm phần ngân sách theo tuần cho sinh viên.');
await page.check('input[name="type"][value="suggestion"]');
await Promise.all([page.waitForNavigation({ waitUntil: 'networkidle' }), page.click('form[action*="/comments"] button[type="submit"]')]);
console.log('comment posted:', (await page.content()).includes('Góp ý thử nghiệm'));

await page.screenshot({ path: `${out}/detail-logged-in.png`, fullPage: true });

await page.goto(BASE + '/admin', { waitUntil: 'networkidle' });
console.log('member2 admin ->', page.url(), (await page.title()));

await ctx.clearCookies();
await login('admin@uom.test');
await page.goto(BASE + '/admin', { waitUntil: 'networkidle' });
console.log('admin dashboard ->', page.url(), await page.title());
await page.screenshot({ path: `${out}/admin-dashboard.png`, fullPage: true });
await page.goto(BASE + '/admin/ideas', { waitUntil: 'networkidle' });
console.log('admin ideas ->', await page.title());
await page.screenshot({ path: `${out}/admin-ideas.png`, fullPage: true });

await browser.close();
