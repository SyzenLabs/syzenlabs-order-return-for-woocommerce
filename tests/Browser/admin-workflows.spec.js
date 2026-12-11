import fs from "node:fs";
import path from "node:path";
import {
  test,
  expect,
  fixtures,
  adminUrl,
  open,
  assertAccessible,
  financialState,
  mode,
  cache,
} from "./helpers.js";

async function confirm(page, buttonName) {
  await page.getByRole("button", { name: buttonName, exact: true }).click();
  await page
    .getByRole("dialog")
    .getByRole("button", { name: "Confirm action", exact: true })
    .click();
}

test("WooCommerce Returns follows Orders and preserves status filters and old settings links", async ({
  page,
}) => {
  await open(page);
  const menu = page.locator("#toplevel_page_woocommerce");
  const returns = menu.locator('a[href="admin.php?page=syzerma-returns"]');
  await expect(returns).toHaveCount(1);
  await expect(page.locator("#toplevel_page_syzerma-returns")).toHaveCount(0);
  await expect(returns.locator("..")).toHaveClass(/\bcurrent\b/);
  expect(
    await returns.evaluate((link) =>
      link.parentElement.previousElementSibling
        ?.querySelector("a")
        ?.getAttribute("href"),
    ),
  ).toMatch(/^(edit\.php\?post_type=shop_order|admin\.php\?page=wc-orders)$/);
  await expect(
    page
      .locator("#syzerma-admin")
      .getByRole("link", { name: "Return settings", exact: true }),
  ).toHaveCount(0);
  await page
    .getByRole("navigation", { name: "Filter by return status" })
    .getByRole("button", { name: /^Pending/ })
    .click();
  await expect(page).toHaveURL(/status=pending/);
  await page.goto("/wp-admin/admin.php?page=syzerma-settings#syzerma-policy");
  await expect(
    page.getByRole("heading", { name: "Clear expectations. Fewer surprises." }),
  ).toBeVisible();
  await expect(returns).toHaveCount(1);
});

test("rejection requires a public explanation and sends no payment", async ({
  page,
}) => {
  const before = financialState(fixtures.reject.id);
  await open(page, `/returns/${fixtures.reject.id}`);
  await page
    .getByRole("button", { name: "Reject return", exact: true })
    .click();
  const dialog = page.getByRole("dialog");
  const explanation = dialog.getByLabel("Customer-visible explanation");
  await expect(explanation).toHaveAttribute("required", "");
  await explanation.fill(
    "The request was reviewed and is outside our return policy.",
  );
  await dialog
    .getByRole("button", { name: "Reject return", exact: true })
    .click();
  await expect(page.locator(".page-heading .status-badge")).toHaveText(
    "Rejected",
  );
  await expect(page.locator(".detail-main")).toContainText(
    "The request was reviewed and is outside our return policy.",
  );
  expect(financialState(fixtures.reject.id).gateway_calls).toBe(
    before.gateway_calls,
  );
  await assertAccessible(page);
});

test("received products can be closed without a refund and retain their explanation", async ({
  page,
}) => {
  const before = financialState(fixtures.no_refund.id);
  await open(page, `/returns/${fixtures.no_refund.id}`);
  await page
    .getByRole("button", { name: "Close without refund", exact: true })
    .click();
  await page
    .getByLabel("Customer-visible explanation")
    .fill("Products inspected and returned to the customer; no refund agreed.");
  await page
    .getByRole("dialog")
    .getByRole("button", { name: "Close without refund", exact: true })
    .click();
  await expect(page.locator(".page-heading .status-badge")).toHaveText(
    "Completed",
  );
  const after = financialState(fixtures.no_refund.id);
  expect(after.refunds).toBe(0);
  expect(after.gateway_calls).toBe(before.gateway_calls);
});

for (const [key, expectedTotal] of [
  ["manual", 66],
  ["partial", 52],
]) {
  test(`${key} externally paid refund is recorded without a gateway payment`, async ({
    page,
  }) => {
    const fixture = fixtures[key];
    const before = financialState(fixture.id);
    await open(page, `/returns/${fixture.id}`);
    if (key === "partial")
      await page
        .locator(`input[name="amounts[${fixture.item_id}]"]`)
        .fill("20");
    await page.locator('input[name="mode"][value="manual"]').check();
    await page
      .getByRole("button", { name: "Preview refund", exact: true })
      .click();
    await expect(
      page.getByRole("heading", { name: "Confirm reviewed amount" }),
    ).toBeVisible();
    const confirmation = page.locator('input[name="manual_confirmed"]');
    await expect(confirmation).toHaveAttribute("required", "");
    await confirmation.check();
    await confirm(page, "Record externally paid refund");
    await expect(page.locator(".page-heading .status-badge")).toHaveText(
      "Refunded",
    );
    const after = financialState(fixture.id);
    expect(after.gateway_calls).toBe(before.gateway_calls);
    expect(after.refunds).toBe(before.refunds + 1);
    expect(after.refunded_total).toBe(expectedTotal);
    await page
      .getByRole("button", { name: "Complete return", exact: true })
      .click();
    await page
      .getByRole("dialog")
      .getByRole("button", { name: "Complete return", exact: true })
      .click();
    await expect(page.locator(".page-heading .status-badge")).toHaveText(
      "Completed",
    );
    expect(financialState(fixture.id).gateway_calls).toBe(before.gateway_calls);
  });
}

test("uncertain gateway outcomes block retries until explicit no-payment reconciliation", async ({
  page,
}) => {
  const fixture = fixtures.uncertain;
  const before = financialState(fixture.id, "timeout");
  try {
    await open(page, `/returns/${fixture.id}`);
    await page
      .getByRole("button", { name: "Preview refund", exact: true })
      .click();
    await expect(
      page.getByRole("heading", { name: "Confirm reviewed amount" }),
    ).toBeVisible();
    await confirm(page, "Process gateway refund");
    await expect(
      page.getByRole("heading", { name: "Reconcile uncertain refund" }),
    ).toBeVisible();
    await expect(
      page.getByRole("button", { name: "Process gateway refund", exact: true }),
    ).toHaveCount(0);
    expect(financialState(fixture.id).gateway_calls).toBe(
      before.gateway_calls + 1,
    );
    await expect(
      page.getByRole("button", { name: "Close without refund", exact: true }),
    ).toBeDisabled();
    await page
      .locator('input[name="financial_confirmation"][value="no-payment"]')
      .check();
    await page.locator('input[name="confirmed"]').check();
    await confirm(page, "Save reconciliation");
    await expect(
      page.getByRole("heading", { name: "Reconcile uncertain refund" }),
    ).toHaveCount(0);
    await expect(
      page.getByRole("button", { name: "Preview refund", exact: true }),
    ).toBeVisible();
    const after = financialState(fixture.id);
    expect(after.status).toBe("received");
    expect(after.active_operation).toBe(false);
    expect(after.gateway_calls).toBe(before.gateway_calls + 1);
    await assertAccessible(page);
  } finally {
    financialState(fixture.id, "success");
  }
});

test("policy generation creates one reusable draft from the settings section", async ({
  page,
}) => {
  await open(page, "/settings/policy");
  await page
    .getByRole("button", { name: "Create or open policy draft", exact: true })
    .click();
  await page.waitForURL(/post\.php\?post=\d+&action=edit/);
  const first = page.url();
  await open(page, "/settings/policy");
  await page
    .getByRole("button", { name: "Create or open policy draft", exact: true })
    .click();
  await page.waitForURL(/post\.php\?post=\d+&action=edit/);
  expect(page.url()).toBe(first);
});

test("notification resend uses the React confirmation and does not repeat the return decision", async ({
  page,
}) => {
  const fixture = fixtures.notification;
  await open(page, `/returns/${fixture.id}`);
  await page
    .getByRole("button", { name: "Approve return", exact: true })
    .click();
  await page
    .getByRole("dialog")
    .getByRole("button", { name: "Approve return", exact: true })
    .click();
  await expect(page.locator(".page-heading .status-badge")).toHaveText(
    "Approved",
  );
  const before = financialState(fixture.id);
  await page
    .getByRole("button", { name: "Resend email", exact: true })
    .first()
    .click();
  await page
    .getByRole("dialog")
    .getByRole("button", { name: "Confirm action", exact: true })
    .click();
  await expect(page.locator(".activity-timeline")).toContainText(
    "Staff requested an email resend.",
  );
  expect(financialState(fixture.id).status).toBe("approved");
  expect(financialState(fixture.id).gateway_calls).toBe(before.gateway_calls);
});

test("an incomplete extracted package shows recovery instead of an old PHP screen", async ({
  page,
}) => {
  test.skip(
    mode !== "zip",
    "Recovery is exercised on a disposable extracted package.",
  );
  const plugin = path.join(
    cache,
    "wordpress-zip/wp-content/plugins/syzenlabs-order-return-for-woocommerce",
  );
  expect(fs.realpathSync(plugin)).not.toBe(fs.realpathSync(process.cwd()));
  const css = path.join(plugin, "assets/build/admin.css");
  const held = css + ".browser-recovery-test";
  fs.renameSync(css, held);
  try {
    for (const url of [adminUrl, "/wp-admin/admin.php?page=syzerma-settings"]) {
      await page.goto(url);
      await expect(page.getByRole("alert")).toContainText(
        "Returns workspace unavailable",
      );
      await expect(page.locator("#syzerma-admin")).toHaveCount(0);
      await expect(
        page.locator('.syzerma form[action*="admin-post.php"]'),
      ).toHaveCount(0);
    }
  } finally {
    fs.renameSync(held, css);
  }
  await open(page);
});
