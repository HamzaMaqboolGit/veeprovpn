const KEY = 'zeroProxyConnection';
const CONFIG_KEY = 'zeroProxyConfig';
const configuredApiUrl = 'http://localhost:3006/api/v1';
const API_URL = configuredApiUrl.startsWith('__')
  ? 'https://veeprovpn.store/api/v1'
  : configuredApiUrl.replace(/\/$/, '');
const defaults = { state: 'setup_required', serverId: null, startedAt: null, verifiedEgressIp: null };
let activeProxyCredentials = null;

async function refreshConfig() {
  try {
    const response = await fetch(`${API_URL}/config/public`, { cache: 'no-store' });
    if (!response.ok) throw new Error(`config_${response.status}`);
    const config = await response.json();
    await chrome.storage.local.set({ [CONFIG_KEY]: { status: 'ready', fetchedAt: new Date().toISOString(), value: config } });
    return { status: 'ready', value: config };
  } catch (error) {
    const failure = { status: 'unavailable', fetchedAt: new Date().toISOString(), error: error instanceof Error ? error.message : 'config_unavailable' };
    await chrome.storage.local.set({ [CONFIG_KEY]: failure });
    return failure;
  }
}

chrome.runtime.onInstalled.addListener(async () => {
  await chrome.storage.local.set({ [KEY]: defaults });
  await refreshConfig();
  await chrome.alarms.create('zero-proxy-config-refresh', { periodInMinutes: 15 });
});
chrome.runtime.onStartup.addListener(() => refreshConfig());
chrome.alarms.onAlarm.addListener((alarm) => { if (alarm.name === 'zero-proxy-config-refresh') refreshConfig(); });
chrome.webRequest.onAuthRequired.addListener((details, callback) => {
  if (activeProxyCredentials?.username && activeProxyCredentials?.password) {
    callback({ authCredentials: { username: activeProxyCredentials.username, password: activeProxyCredentials.password } });
    return;
  }
  callback({});
}, { urls: ['<all_urls>'] }, ['asyncBlocking']);
chrome.runtime.onMessage.addListener((message, _sender, sendResponse) => {
  if (message?.type === 'get-connection-state') {
    chrome.storage.local.get(KEY).then((value) => sendResponse(value[KEY] || defaults));
    return true;
  }
  if (message?.type === 'disconnect') {
    chrome.proxy.settings.clear({ scope: 'regular' }, () => {
      activeProxyCredentials = null;
      chrome.storage.local.set({ [KEY]: { ...defaults, state: 'disconnected' } }).then(() => sendResponse({ ok: true }));
    });
    return true;
  }
  if (message?.type === 'connect') {
    const accessToken = typeof message.accessToken === 'string' ? message.accessToken : '';
    if (!accessToken) {
      sendResponse({ ok: false, code: 'AUTH_REQUIRED', message: 'Sign in before connecting.' });
      return false;
    }
    fetch(`${API_URL}/auth/connection/connect`, {
      method: 'POST',
      headers: { Accept: 'application/json', Authorization: `Bearer ${accessToken}`, 'Content-Type': 'application/json' },
      body: JSON.stringify(message.locationId ? { locationId: message.locationId } : {}),
    }).then(async (response) => {
      const body = await response.json().catch(() => ({}));
      if (!response.ok || !body.proxy) throw new Error(body.message || `connect_${response.status}`);
      const proxy = body.proxy;
      activeProxyCredentials = proxy.username && proxy.password ? { username: proxy.username, password: proxy.password } : null;
      const scheme = String(proxy.scheme || 'http').toLowerCase();
      const config = scheme === 'http' || scheme === 'https'
        ? { mode: 'fixed_servers', rules: { singleProxy: { scheme, host: proxy.host, port: Number(proxy.port) }, bypassList: ['<local>'] } }
        : { mode: 'fixed_servers', rules: { singleProxy: { scheme, host: proxy.host, port: Number(proxy.port) }, bypassList: ['<local>'] } };
      await new Promise((resolve, reject) => chrome.proxy.settings.set({ value: config, scope: 'regular' }, () => chrome.runtime.lastError ? reject(new Error(chrome.runtime.lastError.message)) : resolve()));
      await chrome.storage.local.set({ [KEY]: { state: body.session?.status || 'CONNECTING', serverId: body.session?.serverId || null, startedAt: new Date().toISOString(), verifiedEgressIp: null } });
      sendResponse({ ok: true, session: body.session });
    }).catch((error) => sendResponse({ ok: false, code: 'CONNECT_FAILED', message: error instanceof Error ? error.message : 'Unable to connect.' }));
    return true;
  }
  if (message?.type === 'refresh-config') {
    refreshConfig().then((result) => sendResponse(result));
    return true;
  }
  sendResponse({ ok: false, code: 'SETUP_REQUIRED', message: 'Backend authorization and proxy credentials are not configured.' });
  return false;
});

// Deliberately does not apply a proxy without an authorized backend-issued config.
// This prevents accidental open-proxy behavior in development and unpacked builds.
