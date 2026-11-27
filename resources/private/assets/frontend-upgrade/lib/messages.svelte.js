// Messages for the user in the top right corner (Messages.svelte), like the
// old freeow plugin: errors stay 3 seconds, success messages 2 seconds,
// hovering keeps a message, a click (or its close button) closes it.

const DELAY = { error: 3000, success: 2000 };

let nextId = 1;

export const messages = $state([]);

/**
 * @param {string} title
 * @param {string} message
 * @param {string} type "error" or "success"
 */
export function showMessage(title, message, type = 'error') {
  const entry = { id: nextId++, title, message, type, keep: false };
  // Newest on top
  messages.unshift(entry);
  setTimeout(() => {
    const current = messages.find((item) => item.id === entry.id);
    if (current && !current.keep) {
      closeMessage(entry.id);
    }
  }, DELAY[type] ?? DELAY.error);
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
