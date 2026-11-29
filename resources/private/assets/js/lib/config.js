// Site settings, user preferences and CSRF token from GET /config
// (see docs, development/api). Loaded once, on first use.

let configPromise = null;

/**
 * @returns {Promise<{config: object, preferences: object, csrf_token: string}>}
 */
export function loadConfig() {
  if (configPromise === null) {
    configPromise = fetchConfig();
  }
  return configPromise;
}

async function fetchConfig() {
  // The calendar page carries the URL of the endpoint
  const url = document.getElementById('calendar_view').dataset.configUrl;
  const response = await fetch(url, {
    cache: 'no-store',
    headers: { 'X-Requested-With': 'XMLHttpRequest' },
  });

  // The session expired, the reload shows the login page
  if (response.status === 401) {
    window.location.reload();
    return new Promise(() => {});
  }
  if (!response.ok) {
    throw new Error('Could not load the configuration (HTTP ' + response.status + ')');
  }
  return response.json();
}
