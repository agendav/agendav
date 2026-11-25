// UI messages from GET /translations/{language} (see docs, development/api).
//
// Call loadTranslations() once before rendering, then t() works synchronously:
//   t('labels.username')
//   t('messages.info_sharedby', { user: 'Jane' })  // replaces %user

import { loadConfig } from './config.js';

let messages = {};
let loadPromise = null;

export function loadTranslations() {
  if (loadPromise === null) {
    loadPromise = fetchTranslations();
  }
  return loadPromise;
}

/**
 * @param {string} key Message key like "labels.username"
 * @param {object} params Values for the %name placeholders
 * @returns {string} The message, or the key if it is unknown
 */
export function t(key, params = {}) {
  let message = messages[key];
  if (message === undefined) {
    return key;
  }
  for (const [name, value] of Object.entries(params)) {
    message = message.replace('%' + name, value);
  }
  return message;
}

async function fetchTranslations() {
  const { config, preferences } = await loadConfig();

  // Unknown languages fall back to English
  messages = (await fetchLanguage(config, preferences.language)) ?? (await fetchLanguage(config, 'en'));
}

/**
 * @returns {Promise<object|null>} Messages, null if the language is unknown
 */
async function fetchLanguage(config, language) {
  // Cached by the browser, the version loads new messages after an update
  const url = config.base_app_url + 'translations/' + encodeURIComponent(language)
    + '?v=' + encodeURIComponent(config.agendav_version);
  const response = await fetch(url);

  if (response.status === 404) {
    return null;
  }
  if (!response.ok) {
    throw new Error('Could not load the translations (HTTP ' + response.status + ')');
  }
  return response.json();
}
