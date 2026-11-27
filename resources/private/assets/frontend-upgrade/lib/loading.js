// Loading indicator in the navbar (#loading, parts/navbar.html) and the
// "Refresh" button, like loading() of the old app.js. Counts parallel loads,
// the indicator hides when the last one is done.

let running = 0;

function update() {
  const busy = running > 0;
  const indicator = document.getElementById('loading');
  if (indicator) {
    indicator.style.display = busy ? 'block' : 'none';
  }
  for (const button of document.querySelectorAll('.ec-refresh')) {
    button.disabled = busy;
  }
}

export function startLoading() {
  running++;
  update();
}

export function stopLoading() {
  running = Math.max(0, running - 1);
  update();
}

export function isLoading() {
  return running > 0;
}
