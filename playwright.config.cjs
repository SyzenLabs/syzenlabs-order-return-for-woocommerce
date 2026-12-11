const { defineConfig } = require("@playwright/test");
const fs = require("fs");
const path = require("path");
const mode = process.env.SYZERMA_BROWSER_MODE === "zip" ? "zip" : "legacy";
const fixture = JSON.parse(
  fs.readFileSync(
    path.join(
      process.env.HOME,
      ".cache/syzerma-order-return-tests",
      mode === "zip" ? "browser-zip.json" : "browser.json",
    ),
    "utf8",
  ),
);
if (!/^http:\/\/127\.0\.0\.1:\d+$/.test(fixture.base))
  throw new Error("Browser tests require a loopback disposable site");

module.exports = defineConfig({
  outputDir: `test-results/${mode}`,
  testDir: "./tests/Browser",
  fullyParallel: false,
  workers: 1,
  timeout: 45_000,
  expect: { timeout: 10_000 },
  use: {
    baseURL: fixture.base,
    viewport: { width: 1440, height: 1000 },
    screenshot: "only-on-failure",
    trace: "retain-on-failure",
    launchOptions: {
      ...(fs.existsSync("/usr/bin/google-chrome")
        ? { executablePath: "/usr/bin/google-chrome" }
        : {}),
      args: ["--no-sandbox"],
      env: Object.fromEntries(
        Object.entries(process.env).filter(
          ([key]) => key !== "LD_LIBRARY_PATH",
        ),
      ),
    },
  },
  reporter: "list",
});
