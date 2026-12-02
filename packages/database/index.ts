// Resolve the runtime URL before PrismaClient is imported. Prisma reads DATABASE_URL
// during client initialization, so this import must remain first.
import { resolveDatabaseConfig } from './database-config';
resolveDatabaseConfig();
export { PrismaClient } from '@prisma/client';
