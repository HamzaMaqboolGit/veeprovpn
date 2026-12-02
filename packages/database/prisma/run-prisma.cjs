const path = require("node:path");
const { spawnSync } = require("node:child_process");
const dotenv = require("dotenv");

dotenv.config({ path: path.resolve(__dirname, "../../../.env") });
function stripQuotes(value) {
  const text = value == null ? value : String(value).trim();
  if (text && ((text.startsWith('"') && text.endsWith('"')) || (text.startsWith("'") && text.endsWith("'")))) return text.slice(1, -1);
  return text;
}
const dbKeys = ["DB_HOST", "DB_PORT", "DB_NAME", "DB_USER", "DB_PASSWORD"];
const dbValues = Object.fromEntries(dbKeys.map((key) => [key, stripQuotes(process.env[key])]));
const present = dbKeys.filter((key) => dbValues[key]);
if (present.length > 0 && present.length !== dbKeys.length) throw new Error("Incomplete DB_* configuration");
if (present.length === dbKeys.length) {
  const port = Number(dbValues.DB_PORT || 3306);
  if (!Number.isInteger(port) || port < 1 || port > 65535) throw new Error("Invalid DB_PORT");
  if (/%25[0-9a-f]{2}/i.test(dbValues.DB_PASSWORD)) throw new Error("DB_PASSWORD appears double-encoded");
  process.env.DATABASE_URL = `mysql://${encodeURIComponent(dbValues.DB_USER)}:${encodeURIComponent(dbValues.DB_PASSWORD)}@${dbValues.DB_HOST}:${port}/${encodeURIComponent(dbValues.DB_NAME)}`;
}
if (process.env.DATABASE_URL) {
  process.env.DATABASE_URL = stripQuotes(process.env.DATABASE_URL);
  if (!process.env.DATABASE_URL.toLowerCase().startsWith("mysql://")) throw new Error("DATABASE_URL must start with mysql://");
}
const command = process.argv[2] || "migrate";
const args = command === "generate" ? ["generate"] : command === "validate" ? ["validate"] : ["migrate", "deploy"];
const result = spawnSync(
  process.platform === "win32" ? "npx.cmd" : "npx",
  ["prisma", ...args],
  { cwd: path.resolve(__dirname, ".."), stdio: "inherit", env: process.env },
);
process.exit(result.status ?? 1);
