import mysql from 'mysql2/promise';
import { resolveDatabaseConfig } from '@zero-proxy/database/database-config';

export type DatabaseConnectionInfo = {
  configured: boolean;
  protocol?: string;
  host?: string;
  port?: number;
  database?: string;
  user?: string;
};

export function describeDatabaseUrl(databaseUrl = process.env.DATABASE_URL): DatabaseConnectionInfo {
  if (!databaseUrl) return { configured: false };
  try {
    const parsed = new URL(databaseUrl);
    return {
      configured: true,
      protocol: parsed.protocol.replace(':', ''),
      host: parsed.hostname,
      port: parsed.port ? Number(parsed.port) : 3306,
      database: decodeURIComponent(parsed.pathname.replace(/^\//, '')),
      user: decodeURIComponent(parsed.username),
    };
  } catch {
    return { configured: true };
  }
}

export async function probeDatabase(databaseUrl = process.env.DATABASE_URL) {
  try { resolveDatabaseConfig(); } catch (error: any) {
    return { ok: false, info: { configured: false }, error: { code: 'DATABASE_CONFIG_INVALID', message: error?.message ?? 'Invalid database configuration' } };
  }
  databaseUrl = process.env.DATABASE_URL;
  const info = describeDatabaseUrl(databaseUrl);
  if (!databaseUrl) {
    return { ok: false, info, error: { code: 'DATABASE_URL_MISSING' } };
  }

  let connection: mysql.Connection | undefined;
  try {
    connection = await mysql.createConnection({ uri: databaseUrl, connectTimeout: 5000, allowPublicKeyRetrieval: true });
    await connection.query('SELECT 1');
    return { ok: true, info };
  } catch (error: any) {
    return {
      ok: false,
      info,
      error: {
        code: error?.code ?? 'MYSQL_CONNECTION_ERROR',
        errno: error?.errno,
        sqlState: error?.sqlState,
        message: error?.message,
      },
    };
  } finally {
    await connection?.end().catch(() => undefined);
  }
}
