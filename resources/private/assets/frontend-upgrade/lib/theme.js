// Color scheme for Blades CSS.
//
// The conditional build of Blades is wrapped in @scope (.pico). Inside @scope,
// [data-theme] only matches elements inside the .pico container, not the
// container itself and not <html>. So every component sets it on an element
// inside its container that paints its own background, usually the <article>:
//   <div class="pico"><article data-theme={theme()}>…</article></div>
//
// The preference comes from data-color-scheme on <html> (layout.html), which
// the old styles use as well. "auto" sets no theme, Blades then follows the OS.

/**
 * @returns {string|undefined} "light", "dark" or undefined for "auto"
 */
export function theme() {
  const scheme = document.documentElement.dataset.colorScheme;
  return scheme === 'light' || scheme === 'dark' ? scheme : undefined;
}
