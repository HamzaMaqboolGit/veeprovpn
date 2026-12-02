// Run after npm run build:api against the configured local MySQL database.
require("dotenv/config");
const assert = require("node:assert/strict");
const { test } = require("node:test");
const { PrismaClient } = require("@prisma/client");
const { AdminController } = require("../apps/api/dist/admin/admin.controller");

test("General Settings batch persists all fields and accepts optional blanks", async () => {
  const db = new PrismaClient();
  const rollback = new Error("Rollback test settings");
  const values = {
    applicationName: "VEEPRO regression test",
    companyName: "VEEPRO test",
    websiteUrl: "",
    applicationUrl: "https://example.com",
    supportEmail: "",
    contactEmail: "support@example.com",
    defaultLanguage: "en",
    timezone: "UTC",
    defaultCurrency: "USD",
    registrationEnabled: false,
  };
  const settings = Object.entries(values).map(([key, value]) => ({ key, value }));
  try {
    await assert.rejects(db.$transaction(async (tx) => {
      const controller = new AdminController({ $transaction: (action) => action(tx) });
      await assert.rejects(
        controller.saveSettingsBatch({ settings: [...settings, { key: "unknownRegressionKey", value: true }] }),
        /Unsupported setting key/,
      );
      await controller.saveSettingsBatch({ settings });
      const rows = await tx.globalSetting.findMany({ where: { key: { in: Object.keys(values) } } });
      assert.deepEqual(Object.fromEntries(rows.map(({ key, value }) => [key, value])), values);
      throw rollback;
    }), (error) => error === rollback);
  } finally {
    await db.$disconnect();
  }
});
