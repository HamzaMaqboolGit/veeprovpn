const { PrismaClient } = require('@prisma/client');
const { hash } = require('bcryptjs');

const db = new PrismaClient();
async function main() {
  const role = await db.role.upsert({ where: { name: 'SUPER_ADMIN' }, update: {}, create: { name: 'SUPER_ADMIN' } });
  const passwordHash = await hash(process.env.ADMIN_PASSWORD, 12);
  const user = await db.user.upsert({
    where: { email: process.env.ADMIN_EMAIL },
    update: { name: 'ZERO Proxy Admin', passwordHash, emailVerifiedAt: new Date() },
    create: { email: process.env.ADMIN_EMAIL, name: 'ZERO Proxy Admin', passwordHash, emailVerifiedAt: new Date() },
  });
  await db.userRole.upsert({ where: { userId_roleId: { userId: user.id, roleId: role.id } }, update: {}, create: { userId: user.id, roleId: role.id } });
  console.log(JSON.stringify({ email: user.email, role: 'SUPER_ADMIN' }));
}
main().catch((error) => { console.error(error); process.exitCode = 1; }).finally(() => db.$disconnect());
