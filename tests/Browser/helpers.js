import { test as base, expect } from "@playwright/test";
import fs from "node:fs";
import path from "node:path";
import { execFileSync } from "node:child_process";
export { expect };
export const cache = path.join(
  process.env.HOME,
  ".cache/syzerma-order-return-tests",
);
export const mode =
  process.env.SYZERMA_BROWSER_MODE === "zip" ? "zip" : "legacy";
export const users = JSON.parse(
  fs.readFileSync(
    path.join(cache, mode === "zip" ? "browser-zip.json" : "browser.json"),
    "utf8",
  ),
);
export const fixtures = JSON.parse(
  fs.readFileSync(
    path.join(
      cache,
      mode === "zip" ? "admin-browser-zip.json" : "admin-browser.json",
    ),
    "utf8",
  ),
);
export const adminUrl = "/wp-admin/admin.php?page=syzerma-returns";
export const test = base.extend({
  page: async ({ page }, use) => {
    const errors = [];
    page.on("pageerror", (error) => errors.push(error.message));
    // Use real WordPress authentication without depending on login-form focus.
    await page.request.get("/wp-login.php");
    const login = await page.request.post("/wp-login.php", {
      form: {
        log: "browser-admin",
        pwd: users["browser-admin"].password,
        testcookie: "1",
        redirect_to: `${users.base}/wp-admin/`,
      },
    });
    expect(login.ok()).toBe(true);
    await page.goto("/wp-admin/");
    await expect(page).toHaveURL(/\/wp-admin\/$/);
    await use(page);
    expect(errors).toEqual([]);
  },
});
export function financialState(id = 0, outcome = "") {
  const result = execFileSync(
    path.resolve("scripts/local-run"),
    [
      "php",
      path.resolve("scripts/browser-financial-state.php"),
      String(id),
      outcome,
    ],
    { env: { ...process.env, SYZERMA_TEST_MODE: mode }, encoding: "utf8" },
  );
  return JSON.parse(result.trim());
}
export async function open(page, route = "/returns?per_page=10") {
  await page.goto(`${adminUrl}#${route}`);
  await expect(page.locator("#syzerma-admin h1")).toBeVisible();
  await expect(page.locator(".skeleton-content")).toHaveCount(0);
}
export async function assertAccessible(page) {
  await page.addScriptTag({ path: path.join(cache, "axe.min.js") });
  const violations = await page.evaluate(async () => {
    const results = await window.axe.run(
      document.getElementById("syzerma-admin"),
      { runOnly: { type: "tag", values: ["wcag2a", "wcag2aa", "wcag21aa"] } },
    );
    return results.violations.map(({ id, nodes }) => ({
      id,
      elements: nodes.map((node) => ({
        html: node.html,
        failure: node.failureSummary,
      })),
    }));
  });
  expect(violations).toEqual([]);
}
