// CS-001: INP medido con interacciones reales en Chrome.
// Uso: npm i --no-save puppeteer-core && node tests/inp.mjs   (CHROME_PATH si Chrome no está en la ruta usual)
import { createRequire } from 'node:module';
import { pathToFileURL } from 'node:url';

const require = createRequire(pathToFileURL(`${process.cwd()}/`));
const puppeteer = (await import(pathToFileURL(require.resolve('puppeteer-core')))).default;
const base = process.argv[2] ?? 'https://localhost:8080';
const chrome = process.env.CHROME_PATH ?? (process.platform === 'win32'
  ? 'C:/Program Files/Google/Chrome/Application/chrome.exe' : '/usr/bin/google-chrome');

const browser = await puppeteer.launch({
  executablePath: chrome, headless: true, acceptInsecureCerts: true, args: ['--no-sandbox', '--ignore-certificate-errors'],
});
let failed = false;
for (const path of ['/', '/index.php?controller=auth']) {
  const page = await browser.newPage();
  await page.setViewport({ width: 1366, height: 850 });
  await page.evaluateOnNewDocument(() => {
    window.__events = [];
    new PerformanceObserver((list) => list.getEntries().forEach((e) => e.interactionId && window.__events.push(e.duration)))
      .observe({ type: 'event', durationThreshold: 16 });
  });
  await page.goto(base + path, { waitUntil: 'load' });
  // Clics y escritura reales, sin enviar formularios ni navegar
  await page.evaluate(() => {
    document.addEventListener('click', (e) => { if (e.target.closest('a, [type=submit]')) e.preventDefault(); }, true);
  });
  let count = 0;
  for (const target of (await page.$$('button:not([type=submit]), input:not([type=hidden]), summary, a')).slice(0, 25)) {
    try {
      await target.click();
      count += 1;
    } catch { /* elemento oculto */ }
  }
  await page.keyboard.type('forja', { delay: 40 });
  await new Promise((done) => setTimeout(done, 800));
  const inp = Math.max(0, ...(await page.evaluate(() => window.__events)));
  const ok = count > 0 && inp <= 200;
  failed ||= !ok;
  console.log(`${ok ? 'OK   ' : 'FALLA'} ${path}: INP ${inp} ms con ${count} interacciones (limite 200)`);
  await page.close();
}
await browser.close();
process.exit(failed ? 1 : 0);
