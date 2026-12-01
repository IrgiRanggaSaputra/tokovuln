const puppeteer = require('puppeteer-core');

const TARGET_URL = (process.env.TARGET_URL || 'http://web').replace(/\/$/, '');
const ADMIN_EMAIL = process.env.ADMIN_EMAIL || 'admin@tokonusantara.local';
const ADMIN_PASS = process.env.ADMIN_PASS || 'AdminSuper2026!';
const INTERVAL_MS = parseInt(process.env.BOT_INTERVAL_MS || '30000', 10);
const CHROMIUM_PATH = process.env.PUPPETEER_EXECUTABLE_PATH || '/usr/bin/chromium';

function sleep(ms) {
    return new Promise((resolve) => setTimeout(resolve, ms));
}

async function runModerationVisit() {
    let browser;
    try {
        browser = await puppeteer.launch({
            executablePath: CHROMIUM_PATH,
            headless: 'new',
            args: [
                '--no-sandbox',
                '--disable-setuid-sandbox',
                '--disable-dev-shm-usage',
                '--disable-gpu'
            ]
        });

        const page = await browser.newPage();
        page.setDefaultNavigationTimeout(15000);

        page.on('dialog', async (dialog) => {
            console.log(`[AdminBot] Dialog triggered (${dialog.type()}): ${dialog.message()}`);
            await dialog.dismiss();
        });

        page.on('console', (msg) => {
            console.log(`[AdminBot Console] ${msg.text()}`);
        });

        // 1. Buka halaman login & masuk sebagai Administrator
        await page.goto(`${TARGET_URL}/login.php`, { waitUntil: 'domcontentloaded' });
        await page.type('input[name="email"]', ADMIN_EMAIL);
        await page.type('input[name="password"]', ADMIN_PASS);

        await Promise.all([
            page.waitForNavigation({ waitUntil: 'domcontentloaded' }),
            page.click('form input[name="login_mode"][value="password"] ~ button[type="submit"]')
        ]);

        // 2. Kunjungi halaman Moderasi Konten & Ulasan (target Stored XSS VULN #10)
        console.log(`[AdminBot] Visiting ${TARGET_URL}/admin/moderation.php ...`);
        await page.goto(`${TARGET_URL}/admin/moderation.php`, { waitUntil: 'networkidle2' });

        await sleep(3000);
        console.log(`[AdminBot] Moderation review cycle completed at ${new Date().toISOString()}`);
    } catch (err) {
        console.error(`[AdminBot Error] ${err.message}`);
    } finally {
        if (browser) {
            await browser.close().catch(() => {});
        }
    }
}

async function startLoop() {
    console.log(`[AdminBot] Starting TokoNusantara Admin Moderator Bot targeting ${TARGET_URL}`);
    await sleep(6000);
    while (true) {
        await runModerationVisit();
        await sleep(INTERVAL_MS);
    }
}

startLoop();
