// Description of an event in the event popup: cleaned up text and clickable
// links, see description.test.js. Only for display, the edit dialog shows
// the description as it is stored.

/**
 * Cleans up a description for display in the preview popup.
 *
 * Some calendars like Outlook carry a plain text and a HTML description
 * and the conversion from HTML to plain text is rather messy. This cleanup
 * - converts remaining "&nbsp;" entities to spaces
 * - removes spaces at the end of lines
 * - replaces multiple empty lines with just one
 */
export function cleanDescription(text) {
  return String(text ?? '')
    .replace(/\r\n?/g, '\n')
    .replace(/&nbsp;/gi, ' ')
    .replace(/[ \t]+$/gm, '')
    .replace(/\n{3,}/g, '\n\n')
    .trim();
}

const URL_PATTERN = /https?:\/\/[^\s<>"]+/gi;
// Punctuation after a link belongs to the sentence, not to the link
const TRAILING_PUNCTUATION = /[.,;:!?)\]]+$/;

/**
 * Detects links in a text, so the popup can show them as clickable links.
 * Returns the text in parts: plain text and links in their original order.
 * Only http(s) links are detected, no malicious javascript: or data: links.
 *
 * @param {string} text
 * @returns {{text: string, url?: string}[]}
 */
export function linkParts(text) {
  const parts = [];
  let position = 0;

  for (const match of text.matchAll(URL_PATTERN)) {
    const url = match[0].replace(TRAILING_PUNCTUATION, '');
    if (match.index > position) {
      parts.push({ text: text.slice(position, match.index) });
    }
    parts.push({ text: url, url });
    position = match.index + url.length;
  }

  if (position < text.length) {
    parts.push({ text: text.slice(position) });
  }

  return parts;
}
