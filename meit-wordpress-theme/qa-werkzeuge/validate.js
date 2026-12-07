// Öffnet jede Seite im Block-Editor und prüft, ob alle Blöcke gültig sind.
const { chromium } = require('playwright');
const BASE = process.env.BASE || 'http://localhost:8890';
const ids = process.argv.slice(3);
const shotDir = process.argv[2];
(async () => {
  const b = await chromium.launch();
  const p = await b.newPage({ viewport: { width: 1440, height: 1000 } });
  await p.goto(BASE + '/wp-login.php', { waitUntil: 'domcontentloaded' });
  await p.fill('#user_login', process.env.WP_USER || 'admin');
  await p.fill('#user_pass', process.env.WP_PASS || 'admin');
  await Promise.all([p.waitForNavigation(), p.click('#wp-submit')]);
  let bad = 0;
  for (const id of ids) {
    await p.goto(`${BASE}/wp-admin/post.php?post=${id}&action=edit`, { waitUntil: 'domcontentloaded' });
    await p.waitForFunction(() => window.wp && wp.data && wp.data.select('core/block-editor') && wp.data.select('core/block-editor').getBlocks().length > 0, null, { timeout: 60000 });
    await p.waitForTimeout(1500);
    const res = await p.evaluate(() => {
      const out = { total: 0, invalid: [] };
      const walk = (blocks) => blocks.forEach((bl) => {
        out.total++;
        if (bl.isValid === false) out.invalid.push(bl.name + ' :: ' + (bl.originalContent || '').slice(0, 160));
        walk(bl.innerBlocks || []);
      });
      walk(wp.data.select('core/block-editor').getBlocks());
      out.title = wp.data.select('core/editor').getEditedPostAttribute('title');
      return out;
    });
    if (res.invalid.length) bad++;
    console.log(`${id} ${res.title}: ${res.total} Blöcke, ungültig: ${res.invalid.length}`);
    res.invalid.slice(0, 5).forEach((x) => console.log('   ✗', x));
    if (shotDir && id === ids[0]) await p.screenshot({ path: `${shotDir}/editor-${id}.png` });
  }
  console.log(bad ? `FEHLER auf ${bad} Seiten` : 'ALLE BLÖCKE GÜLTIG');
  await b.close();
})();
