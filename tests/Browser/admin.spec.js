import {
  test,
  expect,
  fixtures,
  adminUrl,
  open,
  assertAccessible,
} from "./helpers.js";

test("queue filtering, empty state, pagination, and dialog keyboard focus", async ({
  page,
}) => {
  await open(page);
  await expect(page.locator(".returns-table tbody tr")).toHaveCount(10);
  await page.getByRole("button", { name: "Next page", exact: true }).click();
  await expect(page).toHaveURL(/page=2/);
  await expect(page.locator(".returns-table tbody tr")).toHaveCount(10);
  await page
    .getByRole("searchbox", { name: "Search RMA or customer" })
    .fill("This-request-does-not-exist-42");
  await expect(
    page.getByRole("heading", { name: "No matching returns" }),
  ).toBeVisible();
  await page
    .getByRole("button", { name: "Clear filters", exact: true })
    .click();
  await expect(page.locator(".returns-table tbody tr").first()).toBeVisible();
  const filters = page.getByRole("button", { name: "Filters", exact: true });
  await filters.click();
  await expect(page.getByRole("dialog")).toBeVisible();
  await page.keyboard.press("Escape");
  await expect(filters).toBeFocused();
  await filters.click();
  await page
    .getByLabel("Order ID", { exact: true })
    .fill(String(fixtures.pending.order_id));
  await page.getByRole("button", { name: "Apply filters" }).click();
  await expect(page.locator(".returns-table tbody tr")).toHaveCount(1);
  await expect(
    page.getByRole("link", { name: fixtures.pending.display_id, exact: true }),
  ).toBeVisible();
  await assertAccessible(page);
});

test("legacy detail links, private evidence, notes, and confirmed state changes", async ({
  page,
}) => {
  await page.goto(`${adminUrl}&return=${fixtures.pending.id}`);
  await expect(page.locator("#syzerma-admin h1")).toHaveText(
    fixtures.pending.display_id,
  );
  await expect(page).toHaveURL(new RegExp(`#/returns/${fixtures.pending.id}`));
  await page.getByRole("button", { name: "View evidence photo 1" }).click();
  await expect(page.getByRole("dialog")).toBeVisible();
  await expect(page.locator(".photo-stage img")).toBeVisible();
  await page.keyboard.press("Escape");
  await page
    .getByLabel("Private staff note", { exact: true })
    .fill("Browser verified private note.");
  await page.route(
    `**/returns/${fixtures.pending.id}/actions`,
    async (route) => {
      await new Promise((resolve) => setTimeout(resolve, 700));
      await route.continue();
    },
  );
  await page.getByRole("button", { name: "Add note", exact: true }).click();
  await expect(
    page.getByLabel("Private staff note", { exact: true }),
  ).toBeDisabled();
  await expect(page.locator(".activity-timeline")).toContainText(
    "Browser verified private note.",
  );
  await page.unroute(`**/returns/${fixtures.pending.id}/actions`);
  await page
    .getByRole("button", { name: "Approve return", exact: true })
    .click();
  await expect(page.getByRole("dialog")).toContainText(
    "No refund is issued at this step.",
  );
  await page
    .getByRole("dialog")
    .getByRole("button", { name: "Approve return", exact: true })
    .click();
  await expect(page.locator(".page-heading .status-badge")).toHaveText(
    "Approved",
  );
  await page
    .getByRole("button", { name: "Mark received", exact: true })
    .click();
  await page
    .getByRole("dialog")
    .getByRole("button", { name: "Mark received", exact: true })
    .click();
  await expect(page.locator(".page-heading .status-badge")).toHaveText(
    "Received",
  );
  await expect(
    page.getByRole("button", { name: "Preview refund", exact: true }),
  ).toBeVisible();
  await assertAccessible(page);
});

test("bulk confirmation updates the selected pending request", async ({
  page,
}) => {
  await open(page, `/returns?order_id=${fixtures.bulk.order_id}`);
  await page
    .getByRole("checkbox", {
      name: `Select ${fixtures.bulk.display_id}`,
      exact: true,
    })
    .check();
  await page.getByRole("button", { name: "Approve", exact: true }).click();
  const dialog = page.getByRole("dialog");
  await expect(
    dialog.getByRole("button", { name: "Confirm decision" }),
  ).toBeDisabled();
  await dialog.getByRole("checkbox").check();
  await dialog.getByRole("button", { name: "Confirm decision" }).click();
  await expect(page.locator(".returns-table .status-badge")).toHaveText(
    "Approved",
  );
  await expect(page.locator(".bulk-toolbar")).toHaveCount(0);
});

test("native refund preview and confirmation survive React routing", async ({
  page,
}) => {
  await open(page, `/returns/${fixtures.received.id}`);
  await page
    .getByRole("button", { name: "Preview refund", exact: true })
    .click();
  await expect(
    page.getByRole("heading", { name: "Confirm reviewed amount" }),
  ).toBeVisible();
  await expect(page).toHaveURL(/preview=/);
  await page
    .getByRole("button", { name: "Process gateway refund", exact: true })
    .click();
  await expect(page.getByRole("dialog")).toContainText(
    "Confirm this explicit financial command?",
  );
  await page
    .getByRole("dialog")
    .getByRole("button", { name: "Confirm action" })
    .click();
  await expect(page.locator(".page-heading .status-badge")).toHaveText(
    "Refunded",
  );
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
});

test("settings preserve drafts across tabs, block accidental loss, and persist", async ({
  page,
}) => {
  await open(page, "/settings/general");
  await page.getByLabel("Accept returns within").fill("45");
  await page
    .getByRole("navigation", { name: "Settings sections" })
    .getByRole("link", { name: "Return reasons" })
    .click();
  await page
    .getByRole("navigation", { name: "Settings sections" })
    .getByRole("link", { name: "Eligibility" })
    .click();
  await expect(page.getByLabel("Accept returns within")).toHaveValue("45");
  await page
    .getByRole("navigation", { name: "Returns workspace" })
    .getByRole("link", { name: "Returns", exact: true })
    .click();
  await expect(page.getByRole("dialog")).toContainText(
    "You have unsaved return settings.",
  );
  await page.getByRole("button", { name: "Keep editing" }).click();
  await page
    .locator(".heading-actions")
    .getByRole("button", { name: "Save changes" })
    .click();
  await expect(
    page.getByText("All changes saved", { exact: true }),
  ).toBeVisible();
  await page.reload();
  await expect(page.getByLabel("Accept returns within")).toHaveValue("45");
  await page
    .getByRole("navigation", { name: "Settings sections" })
    .getByRole("link", { name: "Instructions", exact: true })
    .click();
  await page
    .getByRole("textbox", { name: "Instructions shown after approval" })
    .fill("Please include your return ID.");
  await page.route("**/syzerma/v1/admin/settings", async (route) => {
    await new Promise((resolve) => setTimeout(resolve, 700));
    await route.continue();
  });
  await page
    .locator(".heading-actions")
    .getByRole("button", { name: "Save changes" })
    .click();
  await expect(
    page.getByRole("textbox", { name: "Instructions shown after approval" }),
  ).toHaveAttribute("contenteditable", "false");
  await expect(
    page.getByText("All changes saved", { exact: true }),
  ).toBeVisible();
  await page.unroute("**/syzerma/v1/admin/settings");
  await page.reload();
  await expect(
    page.getByRole("textbox", { name: "Instructions shown after approval" }),
  ).toContainText("Please include your return ID.");
  await assertAccessible(page);
});

test("all settings sections are accessible and link to real WordPress tools", async ({
  page,
}) => {
  await open(page, "/settings/general");
  for (const [route, heading] of [
    ["general", "Eligibility"],
    ["reasons", "Return reasons"],
    ["photos", "Photo evidence"],
    ["notifications", "Notifications"],
    ["policy", "Return policy"],
    ["privacy", "Privacy & data"],
  ]) {
    await page
      .getByRole("navigation", { name: "Settings sections" })
      .getByRole("link", { name: heading, exact: true })
      .click();
    await expect(page).toHaveURL(new RegExp(`/settings/${route}$`));
    if (route === "notifications") {
      await expect(
        page
          .locator("#syzerma-admin")
          .getByRole("link", { name: "Manage emails", exact: true }),
      ).toHaveCount(1);
      await expect(
        page
          .locator("#syzerma-admin")
          .getByRole("link", { name: "Configure", exact: true }),
      ).toHaveCount(0);
    }
    await assertAccessible(page);
  }
  await expect(
    page
      .locator("#syzerma-admin")
      .getByRole("link", { name: "Export personal data", exact: true }),
  ).toHaveAttribute("href", /export-personal-data.php/);
});

test("responsive layouts do not overflow and respect reduced motion", async ({
  page,
}) => {
  await open(page);
  await page.emulateMedia({ reducedMotion: "reduce" });
  for (const width of [320, 390, 768, 1024, 1440]) {
    await page.setViewportSize({ width, height: 900 });
    await expect
      .poll(() =>
        page.evaluate(() => document.documentElement.scrollWidth <= innerWidth),
      )
      .toBe(true);
  }
  await page.setViewportSize({ width: 390, height: 844 });
  await assertAccessible(page);
  const duration = await page
    .locator(".metric")
    .first()
    .evaluate((element) => getComputedStyle(element).transitionDuration);
  expect(parseFloat(duration)).toBeLessThanOrEqual(0.00001);
});

test("a failed request has a working retry action", async ({ page }) => {
  await page.route("**/syzerma/v1/admin/returns?**", (route) =>
    route.fulfill({
      status: 500,
      contentType: "application/json",
      body: JSON.stringify({ message: "Temporary connection problem." }),
    }),
  );
  await open(page);
  await expect(
    page.getByText("Temporary connection problem.", { exact: true }),
  ).toBeVisible();
  await page.unroute("**/syzerma/v1/admin/returns?**");
  await page.getByRole("button", { name: "Try again", exact: true }).click();
  await expect(page.locator(".returns-table tbody tr").first()).toBeVisible();
});

test("skip link keeps the settings route and moves keyboard focus to content", async ({
  page,
}) => {
  await open(page, "/settings/general");
  await page.locator(".skip-link").focus();
  await page.keyboard.press("Enter");
  await expect(page).toHaveURL(/#\/settings\/general$/);
  await expect(page.locator("#syzerma-main")).toBeFocused();
});
