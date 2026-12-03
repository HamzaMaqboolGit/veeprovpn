const KEY = 'zeroProxyConnection';
const CONFIG_KEY = 'zeroProxyConfig';
const configuredApiUrl = '__VEEPRO_API_BASE_URL__';
const API_URL = configuredApiUrl.startsWith('__')
  ? 'https://veeprovpn.store/api/v1'
  : configuredApiUrl.replace(/\/$/, '');
const defaults = { state: 'setup_required', serverId: null, startedAt: null, verifiedEgressIp: null };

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
chrome.runtime.onMessage.addListener((message, _sender, sendResponse) => {
  if (message?.type === 'get-connection-state') {
    chrome.storage.local.get(KEY).then((value) => sendResponse(value[KEY] || defaults));
    return true;
  }
  if (message?.type === 'disconnect') {
    chrome.proxy.settings.clear({ scope: 'regular' }, () => {
      chrome.storage.local.set({ [KEY]: { ...defaults, state: 'disconnected' } }).then(() => sendResponse({ ok: true }));
    });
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
