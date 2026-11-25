// Requests to the AgenDAV JSON API (see docs, development/api).
//
// Same behavior as send_form() and the other requests in the old app.js:
// - get() calls a read endpoint and returns its data as it is, never cached
// - post() sends JSON with the CSRF token and returns "data" of the envelope
// - Errors throw an ApiError with the message from the server and the
//   envelope result (EXCEPTION for expected problems, ERROR otherwise)
// - Responses that are not JSON are logged to the console
// - An expired session (401) fires "agendav:session-expired" (app.js shows
//   its message for it, the listener is added with the first component)

import { loadConfig } from './config.js';
import { t } from './i18n.js';

export class ApiError extends Error {
  /**
   * @param {string} message Text for the user
   * @param {number} status HTTP status code
   * @param {string} result EXCEPTION or ERROR, like the envelope
   */
  constructor(message, status, result) {
    super(message);
    this.name = 'ApiError';
    this.status = status;
    this.result = result;
  }
}

/**
 * @param {string} path Endpoint below the app URL, for example "events"
 * @param {object} params Query parameters
 */
export async function get(path, params = {}) {
  const { config } = await loadConfig();
  const url = new URL(config.base_app_url + path, window.location.href);
  for (const [name, value] of Object.entries(params)) {
    url.searchParams.set(name, value);
  }

  return request(url, { method: 'GET', cache: 'no-store' });
}

/**
 * @param {string} path Endpoint below the app URL, for example "events/save"
 * @param {object} data Request body, sent as JSON
 */
export async function post(path, data = {}) {
  const { config, csrf_token } = await loadConfig();

  const payload = await request(config.base_app_url + path, {
    method: 'POST',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-Token': csrf_token,
    },
    body: JSON.stringify(data),
  });

  if (payload.result !== 'SUCCESS') {
    throw new ApiError(t('messages.internal_server_error'), 200, 'ERROR');
  }
  return payload.data;
}

async function request(url, options) {
  const response = await fetch(url, {
    ...options,
    headers: {
      ...options.headers,
      Accept: 'application/json',
      'X-Requested-With': 'XMLHttpRequest',
    },
  });

  if (response.status === 401) {
    document.dispatchEvent(new CustomEvent('agendav:session-expired'));
    return new Promise(() => {});
  }

  const text = await response.text();
  let payload;
  try {
    payload = JSON.parse(text);
  } catch (exception) {
    // For example a PHP error page
    console.error(text);
    throw new ApiError(t('messages.error_oops'), response.status, 'ERROR');
  }

  // Errors use the envelope, its message is text for the user
  if (!response.ok) {
    const result = payload?.result === 'EXCEPTION' ? 'EXCEPTION' : 'ERROR';
    throw new ApiError(payload?.message || t('messages.error_oops'), response.status, result);
  }
  return payload;
}
