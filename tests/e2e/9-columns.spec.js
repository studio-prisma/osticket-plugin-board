// Column layout: reorder, hide, collapse, per agent and default for everyone.
const { test, expect } = require('@playwright/test');
const path = require('path');
const { env, requireSeed, watchErrors, staffLogin, columnOf, sql, LOCAL } = require('./support');

const seed = requireSeed();
const n = seed.numbers;
const shot = (name) => path.join(LOCAL, 'screens', `columns-${name}.png`);

const clearDefault = () => sql("DELETE FROM ost_config WHERE namespace = 'studio-prisma.board.default'");

async function openBoard(page, query = 'queue=all&sort=updated&group=') {
  await page.goto(`/scp/ajax.php/board?${query}`);
  await page.locator('.spb-columns-ready').waitFor();
}

const shown = (page) => page.$$eval('.spb-board > .spb-col', (els) =>
  els.filter((e) => e.offsetParent).map((e) => e.dataset.statusName));

const col = (page, name) => page.locator(`.spb-board > .spb-col[data-status-name="${name}"]`);

/** Runs an action and waits until the server has stored the layout. */
async function saved(page, action) {
  const [res] = await Promise.all([
    page.waitForResponse((r) => r.url().endsWith('/board/columns')),
    action(),
  ]);
  expect(res.status()).toBe(200);
}

async function menu(page, name, item) {
  await col(page, name).locator('.spb-col-more').click();
  await saved(page, () => page.locator('.spb-colmenu').getByText(item, { exact: true }).click());
}

function post(page, body, token = true) {
  return page.evaluate(async ({ body, token }) => {
    const headers = { 'Content-Type': 'application/x-www-form-urlencoded' };
    if (token) headers['X-CSRFToken'] = document.querySelector('meta[name="csrf_token"]').content;
    return (await fetch('/scp/ajax.php/board/columns', { method: 'POST', headers, body })).status;
  }, { body, token });
}

test.beforeEach(clearDefault);
test.afterAll(clearDefault);

test.describe('own layout', () => {
  test.beforeEach(async ({ page }) => {
    await staffLogin(page, env.SPB_ADMIN_USER, env.SPB_ADMIN_PASS);
  });

  test('move, collapse and hide through the column menu, kept after a reload', async ({ page }) => {
    const errors = watchErrors(page);
    await openBoard(page);
    const before = await shown(page);
    const [a, b, c] = before;
    await menu(page, a, 'Move right');
    expect((await shown(page)).slice(0, 2)).toEqual([b, a]);
    await menu(page, b, 'Collapse');
    expect((await col(page, b).boundingBox()).width).toBeLessThanOrEqual(45);
    await menu(page, c, 'Hide');
    await expect(col(page, c)).toBeHidden();
    await expect(page.locator('.spb-columns > summary')).toHaveText('Columns: 1 hidden');

    await openBoard(page);
    expect(await shown(page)).toEqual([b, a, ...before.slice(3)]);
    expect((await col(page, b).boundingBox()).width).toBeLessThanOrEqual(45);
    await page.screenshot({ path: shot('desktop') });
    await saved(page, () => col(page, b).click());
    expect((await col(page, b).boundingBox()).width).toBeGreaterThan(100);
    expect(errors).toEqual([]);
  });

  test('drag a column by its head', async ({ page }) => {
    await openBoard(page);
    const [a, b, ...rest] = await shown(page);
    const target = await col(page, b).boundingBox();
    await saved(page, () => col(page, a).locator('.spb-col-head').dragTo(col(page, b), {
      targetPosition: { x: target.width - 10, y: 60 },
    }));
    expect(await shown(page)).toEqual([b, a, ...rest]);
  });

  test('column list: checkbox, arrows, reset', async ({ page }) => {
    await openBoard(page);
    const before = await shown(page);
    await page.locator('.spb-columns > summary').click();
    const row = page.locator('.spb-columns li').first();
    await saved(page, () => row.locator('input').uncheck());
    expect(await shown(page)).toEqual(before.slice(1));
    await saved(page, () => row.locator('input').check());
    await saved(page, () => row.locator('[data-spb-step="1"]').click());
    expect((await shown(page)).slice(0, 2)).toEqual([before[1], before[0]]);
    await page.screenshot({ path: shot('list') });
    await Promise.all([page.waitForNavigation(), page.getByRole('button', { name: 'Reset' }).click()]);
    await page.locator('.spb-columns-ready').waitFor();
    expect(await shown(page)).toEqual(before);
  });

  test('a collapsed column still takes a card', async ({ page }) => {
    await openBoard(page);
    const from = await columnOf(page, n.G1);
    const to = await page.$$eval('.spb-board > .spb-col[data-state="open"]:not([data-disabled])',
      (els, from) => els.map((e) => e.dataset.statusName).find((s) => s !== from), from);
    await menu(page, to, 'Collapse');
    const card = page.locator(`.spb-card[data-number="${n.G1}"]`);
    const statusId = await col(page, from).getAttribute('data-status-id');
    await Promise.all([
      page.waitForResponse((r) => r.url().endsWith('/board/move') && r.ok()),
      card.dragTo(col(page, to)),
    ]);
    await expect(col(page, to).locator(`.spb-card[data-number="${n.G1}"]`)).toHaveCount(1);
    sql(`UPDATE ost_ticket SET status_id=${Number(statusId)} WHERE ticket_id=${Number(seed.tickets.G1)}`);
  });

  test('search shows a match in a hidden column', async ({ page }) => {
    await openBoard(page);
    const name = await columnOf(page, n.G1);
    await menu(page, name, 'Hide');
    await expect(col(page, name)).toBeHidden();
    await page.fill('.spb-search-input', n.G1);
    await expect(col(page, name)).toBeVisible();
    await page.fill('.spb-search-input', '');
    await expect(col(page, name)).toBeHidden();
  });

  test('quick filters by due date', async ({ page }) => {
    const errors = watchErrors(page);
    const ids = [seed.tickets.X1, seed.tickets.S1].map(Number);
    const old = sql(`SELECT ticket_id, IFNULL(CONCAT("'", duedate, "'"), 'NULL') FROM ost_ticket WHERE ticket_id IN (${ids})`)
      .trim().split(/\r?\n/).slice(1).map((l) => l.split('\t'));
    try {
      sql(`UPDATE ost_ticket SET duedate = CONCAT(CURDATE(), ' 23:59:59') WHERE ticket_id = ${ids[0]}`);
      sql(`UPDATE ost_ticket SET duedate = CONCAT(CURDATE() + INTERVAL 6 - WEEKDAY(CURDATE()) DAY, ' 23:59:59') WHERE ticket_id = ${ids[1]}`);
      await openBoard(page);
      const filter = (f) => page.locator(`[data-spb-due="${f}"]`);
      const card = (number) => page.locator(`.spb-cards > .spb-card[data-number="${number}"]`);
      const visible = page.locator('.spb-cards > .spb-card:visible');
      const all = await visible.count();

      await filter('overdue').click();
      await expect(card(n.G1)).toBeVisible();
      await expect(card(n.X1)).toBeHidden();
      await expect(filter('overdue')).toHaveText(`Overdue ${await visible.count()}`);
      await page.screenshot({ path: shot('filter') });

      await filter('week').click();
      await expect(filter('overdue')).toHaveAttribute('aria-pressed', 'false');
      await expect(card(n.X1)).toBeVisible();
      await expect(card(n.S1)).toBeVisible();
      await expect(card(n.G1)).toBeHidden();

      await filter('today').click();
      await expect(card(n.X1)).toBeVisible();
      await openBoard(page);
      await expect(filter('today')).toHaveAttribute('aria-pressed', 'true');
      await expect(card(n.G1)).toBeHidden();
      await page.fill('.spb-search-input', n.G1);
      await expect(visible).toHaveCount(0);
      await page.fill('.spb-search-input', '');
      await filter('today').click();
      await expect(visible).toHaveCount(all);
    } finally {
      for (const [id, due] of old) sql(`UPDATE ost_ticket SET duedate = ${due} WHERE ticket_id = ${Number(id)}`);
    }
    expect(errors).toEqual([]);
  });

  test('grouped board: head row and lanes stay aligned', async ({ page }) => {
    const errors = watchErrors(page);
    await openBoard(page, 'queue=all&sort=updated&group=org');
    const heads = page.locator('.spb-head-row > .spb-col-total');
    await heads.nth(0).locator('.spb-col-more').click();
    await saved(page, () => page.locator('.spb-colmenu').getByText('Collapse', { exact: true }).click());
    await heads.nth(1).locator('.spb-col-more').click();
    await saved(page, () => page.locator('.spb-colmenu').getByText('Hide', { exact: true }).click());
    const check = () => page.evaluate(() => {
      const xs = (sel) => Array.from(document.querySelector(sel).children).filter((e) => e.offsetParent)
        .map((e) => [e.dataset.statusId, Math.round(e.getBoundingClientRect().left), Math.round(e.getBoundingClientRect().width)]);
      return { head: xs('.spb-head-row'), cells: xs('.spb-lane-cells') };
    });
    let pos = await check();
    expect(pos.cells).toEqual(pos.head);
    expect(pos.head[0][2]).toBe(44);
    await openBoard(page, 'queue=all&sort=updated&group=org');
    pos = await check();
    expect(pos.cells).toEqual(pos.head);
    expect(pos.head[0][2]).toBe(44);
    await page.screenshot({ path: shot('grouped') });
    expect(errors).toEqual([]);
  });

  test('a scroll that just ended leaves the menu open, scrolling on closes it', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 500 });
    await openBoard(page);
    // Click in the same task as the scroll: its event arrives after the menu opened.
    await page.evaluate(() => {
      window.scrollTo(0, 60);
      document.querySelector('.spb-col-more').click();
    });
    await page.waitForTimeout(300);
    await expect(page.locator('.spb-colmenu')).toBeVisible();
    await page.evaluate(() => window.scrollTo(0, 160));
    await expect(page.locator('.spb-colmenu')).toBeHidden();
  });

  test('no sideways page scroll and menus on screen at every width', async ({ page }) => {
    for (const width of [375, 768, 1024, 1440, 2560]) {
      await page.setViewportSize({ width, height: 900 });
      await openBoard(page);
      const base = await page.evaluate(() => document.documentElement.scrollWidth);
      for (const [open, box] of [['.spb-columns > summary', '.spb-columns .spb-teams-list'], ['.spb-col-more', '.spb-colmenu']]) {
        await page.locator(open).first().click();
        // Placed right after opening, on the toggle event.
        const right = async () => { const b = await page.locator(box).boundingBox(); return b.x + b.width; };
        await expect.poll(right).toBeLessThanOrEqual(width);
        const r = await page.locator(box).boundingBox();
        expect(r.x, `${box} left at ${width}`).toBeGreaterThanOrEqual(0);
        expect(r.x + r.width, `${box} right at ${width}`).toBeLessThanOrEqual(width);
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(base);
        await page.screenshot({ path: shot(`${width}-${box.includes('menu') ? 'menu' : 'list'}`) });
        await page.keyboard.press('Escape');
        await expect(page.locator(box)).toBeHidden();
      }
    }
  });
});

test('default for everyone: administrators only, own layout wins', async ({ browser }) => {
  const adminCtx = await browser.newContext();
  const agentCtx = await browser.newContext();
  const admin = await adminCtx.newPage();
  const agent = await agentCtx.newPage();
  await staffLogin(admin, env.SPB_ADMIN_USER, env.SPB_ADMIN_PASS);
  await staffLogin(agent, env.SPB_AGENT_USER, env.SPB_AGENT_PASS);
  await openBoard(agent);
  const listed = await shown(agent);

  await openBoard(admin);
  await menu(admin, listed[0], 'Move right');
  await openBoard(agent);
  expect(await shown(agent)).toEqual(listed);
  await admin.locator('.spb-columns > summary').click();
  await saved(admin, () => admin.getByRole('button', { name: 'Make default for everyone' }).click());
  await openBoard(agent);
  expect((await shown(agent)).slice(0, 2)).toEqual([listed[1], listed[0]]);

  await menu(agent, listed[1], 'Hide');
  await openBoard(agent);
  expect((await shown(agent))[0]).toBe(listed[0]);
  await openBoard(admin);
  expect((await shown(admin))[0]).toBe(listed[1]);

  // The agent has no button for the default, and the endpoint refuses too.
  await expect(agent.locator('[data-spb-columns-op="default"]')).toHaveCount(0);
  expect(await post(agent, 'op=default&order=1,2')).toBe(403);
  expect(await post(agent, 'op=save&order=1,2', false)).toBe(400);
  expect(await post(agent, 'op=save&order=9999')).toBe(422);
  expect(await post(agent, 'op=drop&order=1')).toBe(422);
  await adminCtx.close();
  await agentCtx.close();
});
