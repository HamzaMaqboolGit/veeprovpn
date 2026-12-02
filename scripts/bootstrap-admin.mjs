import { config } from "dotenv";
import { hash } from "bcryptjs";
import { resolveDatabaseConfig } from "../packages/database/database-config.ts";
import { PrismaClient } from "@prisma/client";
import { resolve } from "node:path";

config({ path: resolve(process.cwd(), ".env") });
resolveDatabaseConfig();
const email = process.env.VEEPRO_ADMIN_EMAIL?.trim().toLowerCase();
const password = process.env.VEEPRO_ADMIN_PASSWORD;
const name = process.env.VEEPRO_ADMIN_NAME?.trim() || "Administrator";
if (!email || !password) throw new Error("Set VEEPRO_ADMIN_EMAIL and VEEPRO_ADMIN_PASSWORD");
if (password.length < 12) throw new Error("VEEPRO_ADMIN_PASSWORD must be at least 12 characters");

const db = new PrismaClient();
try {
  const role = await db.role.upsert({ where: { name: "SUPER_ADMIN" }, update: {}, create: { name: "SUPER_ADMIN" } });
  const passwordHash = await hash(password, 12);
  const user = await db.user.upsert({
    where: { email },
    update: { name, passwordHash, emailVerifiedAt: new Date(), status: "ACTIVE" },
    create: { email, name, passwordHash, emailVerifiedAt: new Date(), status: "ACTIVE" },
  });
  await db.userRole.upsert({ where: { userId_roleId: { userId: user.id, roleId: role.id } }, update: {}, create: { userId: user.id, roleId: role.id } });
  console.log(`Administrator ready: ${email}`);
} finally {
  await db.$disconnect();
}
