// Position of a small popup at a click point in the calendar (event popup,
// quick create)

// Space between the click point and the popup, in pixels
const GAP = 10;

/**
 * Centered above the click point and kept inside the calendar area, below
 * the click point if there is not enough space above
 *
 * @param {HTMLElement} popup Rendered popup, to measure its size
 * @param {number} pageX Click position
 * @param {number} pageY Click position
 * @returns {{top: number, left: number}}
 */
export function popupPosition(popup, pageX, pageY) {
  const area = document.getElementById('calendar_view').getBoundingClientRect();
  const areaLeft = area.left + window.scrollX;
  const areaRight = area.right + window.scrollX;
  const areaTop = area.top + window.scrollY;

  const left = Math.max(areaLeft, Math.min(pageX - popup.offsetWidth / 2, areaRight - popup.offsetWidth));
  let top = pageY - popup.offsetHeight - GAP;
  if (top < areaTop) {
    top = pageY + GAP;
  }
  return { top, left };
}
