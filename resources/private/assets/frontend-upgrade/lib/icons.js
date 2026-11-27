// Icons of Font Awesome 7 Free as inline SVG (icons: CC BY 4.0, see
// https://fontawesome.com/license/free)

/**
 * SVG markup of a Font Awesome icon definition, like Icon.svelte renders it
 * @param {object} definition - for example faLock of @fortawesome/free-solid-svg-icons
 * @param {string} [className] - additional CSS classes
 * @returns {string}
 */
export function iconSvg(definition, className = '') {
  const [width, height, , , path] = definition.icon;
  return '<svg class="icon ' + className + '" viewBox="0 0 ' + width + ' ' + height + '" aria-hidden="true" focusable="false">'
    + '<path fill="currentColor" d="' + path + '"/></svg>';
}
