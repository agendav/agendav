// Messages for the user in the top right corner (Messages.svelte). Success
// messages close after 5 seconds, hovering keeps them. Errors stay until they
// are clicked (or their close button), so they are not missed. In kiosk mode
// nobody closes them, so they close after 15 seconds there. An error that is
// already shown is not added again (for example when the auto-refresh fails
// every 5 minutes).

const SUCCESS_DELAY = 5000;
const KIOSK_ERROR_DELAY = 15000;

let kioskMode = false;

/**
 * Kiosk mode changes how long errors are shown (see showMessage())
 * @param {boolean} kiosk
 */
export function setKioskMode(kiosk) {
  kioskMode = kiosk;
}

let nextId = 1;

export const messages = $state([]);

/**
 * @param {string} title
 * @param {string} message
 * @param {string} type "error" or "success"
 */
export function showMessage(title, message, type = 'error') {
  if (type === 'error' && messages.some((item) => item.type === 'error' && item.title === title && item.message === message)) {
    return;
  }

  const entry = { id: nextId++, title, message, type, keep: false };
  // Newest on top
  messages.unshift(entry);
  // Errors stay until closed, in kiosk mode nobody closes them
  if (type === 'error' && !kioskMode) {
    return;
  }

  const delay = type === 'error' ? KIOSK_ERROR_DELAY : SUCCESS_DELAY;

  setTimeout(() => {
    const current = messages.find((item) => item.id === entry.id);
    if (current && !current.keep) {
      closeMessage(entry.id);
    }
  }, delay);
}

export function closeMessage(id) {
  const index = messages.findIndex((item) => item.id === id);
  if (index !== -1) {
    messages.splice(index, 1);
  }
}

/**
 * Hovering a message keeps it until it is clicked
 */
export function keepMessage(id) {
  const current = messages.find((item) => item.id === id);
  if (current) {
    current.keep = true;
  }
}

/**
 * Shows an ApiError like send_form() in the old app.js: expected problems
 * with a title for the context, everything else as an unexpected error
 *
 * @param {import('./api.js').ApiError} error
 * @param {string} title Title for EXCEPTION results, already translated
 * @param {string} unexpectedTitle Title for ERROR results, already translated
 */
export function showApiError(error, title, unexpectedTitle) {
  showMessage(error.result === 'EXCEPTION' ? title : unexpectedTitle, error.message);
}
