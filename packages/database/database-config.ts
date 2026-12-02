import { config as loadDotenv } from 'dotenv';

export type DatabaseConfigInfo = {
  source: 'DB_*' | 'DATABASE_URL';
  protocol: 'mysql';
  host: string;
  port: number;
  database: string;
  user: string;
  passwordConfigured: boolean;
  conflict: boolean;
};

export type ResolvedDatabaseConfig = {
  url: string;
  info: DatabaseConfigInfo;
  warnings: string[];
};

const DB_KEYS = ['DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASSWORD'] as const;

function cleanValue(name: string, value: string | undefined): string | undefined {
  if (value === undefined) return undefined;
  const trimmed = value.trim();
  if (!trimmed) return '';
  if ((trimmed.startsWith('"') && !trimmed.endsWith('"')) || (trimmed.startsWith("'") && !trimmed.endsWith("'"))) {
    throw new Error(`${name} has an unmatched leading quotation mark`);
  }
  if ((trimmed.startsWith('"') && trimmed.endsWith('"')) || (trimmed.startsWith("'") && trimmed.endsWith("'"))) {
    return trimmed.slice(1, -1);
  }
  return trimmed;
}

function rejectDoubleEncodedPassword(name: string, password: string): void {
  if (/%25[0-9a-f]{2}/i.test(password)) {
    throw new Error(`${name} appears double-encoded; provide the raw password in DB_PASSWORD`);
  }
}

function parseMysqlUrl(raw: string, source: ResolvedDatabaseConfig['info']['source']): ResolvedDatabaseConfig {
  const value = cleanValue('DATABASE_URL', raw);
  if (!value) throw new Error('DATABASE_URL is empty');
  if (!value.toLowerCase().startsWith('mysql://')) {
    throw new Error('DATABASE_URL must start with mysql://');
  }
  let parsed: URL;
  try {
    parsed = new URL(value);
  } catch {
    throw new Error('DATABASE_URL is not a valid URL');
  }
  if (parsed.protocol !== 'mysql:') throw new Error('DATABASE_URL must use the mysql:// protocol');
  if (!parsed.hostname) throw new Error('DATABASE_URL is missing a hostname');
  if (!parsed.username) throw new Error('DATABASE_URL is missing a username');
  if (!parsed.pathname || parsed.pathname === '/') throw new Error('DATABASE_URL is missing a database name');
  const port = parsed.port ? Number(parsed.port) : 3306;
  if (!Number.isInteger(port) || port < 1 || port > 65535) throw new Error('DATABASE_URL has an invalid port');
  const database = decodeURIComponent(parsed.pathname.slice(1));
  const user = decodeURIComponent(parsed.username);
  const password = decodeURIComponent(parsed.password);
  if (!database || !user) throw new Error('DATABASE_URL has an empty username or database name');
  rejectDoubleEncodedPassword('DATABASE_URL password', parsed.password);
  const canonical = buildMysqlUrl(parsed.hostname, port, database, user, password);
  return {
    url: canonical,
    info: { source, protocol: 'mysql', host: parsed.hostname, port, database, user, passwordConfigured: Boolean(password), conflict: false },
    warnings: [],
  };
}

function buildMysqlUrl(host: string, port: number, database: string, user: string, password: string): string {
  return `mysql://${encodeURIComponent(user)}:${encodeURIComponent(password)}@${host}:${port}/${encodeURIComponent(database)}`;
}

function loadLocalEnvironment(): void {
  if (process.env.NODE_ENV === 'production') return;
  loadDotenv({ path: `${process.cwd()}/.env`, override: false });
}

export function resolveDatabaseConfig(): ResolvedDatabaseConfig {
  loadLocalEnvironment();
  const values = Object.fromEntries(DB_KEYS.map((key) => [key, cleanValue(key, process.env[key])])) as Record<(typeof DB_KEYS)[number], string | undefined>;
  const present = DB_KEYS.filter((key) => values[key] !== undefined && values[key] !== '');
  const hasUrl = process.env.DATABASE_URL !== undefined && cleanValue('DATABASE_URL', process.env.DATABASE_URL) !== '';
  const warnings: string[] = [];

  if (present.length > 0 && present.length !== DB_KEYS.length) {
    throw new Error(`Incomplete database configuration: provide all DB_HOST, DB_PORT, DB_NAME, DB_USER and DB_PASSWORD`);
  }

  if (present.length === DB_KEYS.length) {
    const host = values.DB_HOST!;
    const port = Number(values.DB_PORT || 3306);
    const database = values.DB_NAME!;
    const user = values.DB_USER!;
    const password = values.DB_PASSWORD!;
    if (!host) throw new Error('DB_HOST is empty');
    if (!Number.isInteger(port) || port < 1 || port > 65535) throw new Error('DB_PORT must be an integer from 1 to 65535');
    if (!database) throw new Error('DB_NAME is empty');
    if (!user) throw new Error('DB_USER is empty');
    if (!password) throw new Error('DB_PASSWORD is empty');
    rejectDoubleEncodedPassword('DB_PASSWORD', password);
    const url = buildMysqlUrl(host, port, database, user, password);
    let conflict = false;
    if (hasUrl) {
      try {
        const existing = parseMysqlUrl(process.env.DATABASE_URL!, 'DATABASE_URL');
        conflict = existing.info.host !== host || existing.info.port !== port || existing.info.database !== database || existing.info.user !== user || decodeURIComponent(new URL(existing.url).password) !== password;
      } catch {
        conflict = true;
      }
      if (conflict) warnings.push('DATABASE_URL conflicts with DB_*; DB_* configuration takes precedence');
    }
    process.env.DATABASE_URL = url;
    return { url, info: { source: 'DB_*', protocol: 'mysql', host, port, database, user, passwordConfigured: true, conflict }, warnings };
  }

  if (!hasUrl) throw new Error('Database configuration is missing: set DB_* variables or DATABASE_URL');
  const resolved = parseMysqlUrl(process.env.DATABASE_URL!, 'DATABASE_URL');
  process.env.DATABASE_URL = resolved.url;
  return resolved;
}

export function sanitizeDatabaseConfig(config: ResolvedDatabaseConfig): Omit<DatabaseConfigInfo, 'passwordConfigured'> & { passwordConfigured: boolean } {
  return config.info;
}

