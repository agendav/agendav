// Expired session: close all dialogs, tell the user and go to the login page
// after 2 seconds (like session_expired() in the old app.js).

import { t } from './i18n.js';
import { loadConfig } from './config.js';
import { showMessage } from './messages.svelte.js';

const REDIRECT_DELAY = 2000;

let expired = false;

export async function sessionExpired() {
  // Several requests can fail at the same time, react only once
  if (expired) {
    return;
  }
  expired = true;

  for (const dialog of document.querySelectorAll('dialog[open]')) {
    dialog.close();
  }
  showMessage(t('messages.error_sessexpired'), t('messages.error_loginagain'));

  const { config } = await loadConfig();
  setTimeout(() => {
    window.location = config.base_url;
  }, REDIRECT_DELAY);
}
