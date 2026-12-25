/*
 * Online demo: runs AgenDAV with PHP in WebAssembly and shows it in an iframe.
 * The service worker (public/demo/serviceworker.js) passes the requests of the
 * iframe to this page.
 */
import { loadPHPRuntime, PHP, PHPRequestHandler } from '@php-wasm/universal';
import { getPHPLoaderModule } from '@php-wasm/web-8-5';
import caldavHandlerPhp from './php/CalDavHandler.php?raw';
import settingsPhp from './php/settings.php?raw';
import setupPhp from './php/setup.php?raw';
import unpackPhp from './php/unpack.php?raw';
import caldavSql from './php/caldav.sql?raw';

// Every demo page has its own ID, so several tabs do not mix
const demoId = crypto.randomUUID();
const basePath = new URL(`app/${demoId}`, location.href).pathname;

const intro = document.getElementById('intro');
const startButton = document.getElementById('start');
const resetButton = document.getElementById('reset');
const status = document.getElementById('status');
const appFrame = document.getElementById('app');

startButton.addEventListener('click', startDemo);
resetButton.addEventListener('click', () => location.reload());

async function startDemo() {
  startButton.disabled = true;
  try {
    status.textContent = 'Loading…';
    const [php, agendavZip] = await Promise.all([
      loadPhp(),
      downloadFile('agendav.zip'),
      registerServiceWorker(),
    ]);

    status.textContent = 'Creating example events…';
    await installAgendav(php, agendavZip);
    answerRequests(php);

    appFrame.src = `${basePath}/`;
    appFrame.hidden = false;
    intro.hidden = true;
  } catch (error) {
    console.error(error);
    status.textContent = `The demo could not be started: ${error.message}`;
    startButton.disabled = false;
  }
}

async function loadPhp() {
  const loader = await getPHPLoaderModule();
  const runtime = await loadPHPRuntime(loader, { processId: 1 });
  return new PHP(runtime);
}

async function downloadFile(url) {
  const response = await fetch(url);
  if (!response.ok) {
    throw new Error(`${url}: HTTP ${response.status}`);
  }
  return new Uint8Array(await response.arrayBuffer());
}

async function registerServiceWorker() {
  if (!('serviceWorker' in navigator)) {
    throw new Error('This browser does not support service workers, or blocks them in private windows.');
  }
  await navigator.serviceWorker.register('serviceworker.js');
  await navigator.serviceWorker.ready;
}

/** Writes all files into the memory of PHP and creates the databases */
async function installAgendav(php, agendavZip) {
  const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;

  php.mkdir('/app/demo');
  php.mkdir('/app/var');
  php.writeFile('/app/agendav.zip', agendavZip);
  await runPhp(php, unpackPhp);

  php.writeFile('/app/config/settings.php', settingsPhp);
  php.writeFile('/app/demo/CalDavHandler.php', caldavHandlerPhp);
  php.writeFile('/app/demo/caldav.sql', caldavSql);
  php.writeFile('/app/demo/demo.json', JSON.stringify({ base_path: basePath, timezone }));
  await runPhp(php, setupPhp);
}

async function runPhp(php, code) {
  const result = await php.run({ code });
  if (result.exitCode !== 0) {
    throw new Error(result.errors || result.text || 'PHP error');
  }
}

/** Answers the requests that the service worker sends to this page */
function answerRequests(php) {
  const requestHandler = new PHPRequestHandler({
    php,
    documentRoot: '/app/public',
    absoluteUrl: location.origin + basePath,
    // Like the rewrite rule of a web server: index.php answers all other URLs
    getFileNotFoundAction: () => ({ type: 'internal-redirect', uri: '/index.php' }),
  });

  navigator.serviceWorker.addEventListener('message', async (event) => {
    const request = event.data;
    if (request.demoId !== demoId) {
      return;
    }
    const [replyPort] = event.ports;
    replyPort.postMessage(await handleRequest(requestHandler, request));
  });
}

async function handleRequest(requestHandler, { method, url, headers, body }) {
  try {
    const response = await requestHandler.request({ method, url, headers, body });
    return {
      status: response.httpStatusCode,
      headers: prepareHeaders(response.headers),
      body: response.bytes,
    };
  } catch (error) {
    console.error(error);
    return { status: 500, headers: { 'content-type': 'text/plain' }, body: String(error) };
  }
}

/** Joins the header values, and allows the iframe, which AgenDAV forbids */
function prepareHeaders(phpHeaders) {
  const headers = {};
  for (const [name, values] of Object.entries(phpHeaders)) {
    headers[name.toLowerCase()] = values.join(', ');
  }
  delete headers['x-frame-options'];
  if (headers['content-security-policy']) {
    headers['content-security-policy'] = headers['content-security-policy']
      .replace("frame-ancestors 'none'", "frame-ancestors 'self'");
  }
  return headers;
}
