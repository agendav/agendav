/*
 * Service worker of the online demo: passes all requests below app/ to the
 * demo page, where AgenDAV runs. The URL contains the ID of the demo page:
 * app/<demoId>/
 */
const APP_PATH = new URL('app/', self.registration.scope).pathname;
const STATUS_WITHOUT_BODY = [204, 205, 304];
const TIMEOUT = 60000;

// Use a new version of this file immediately, also for open pages
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));

self.addEventListener('fetch', (event) => {
  if (isAppUrl(event.request.url)) {
    event.respondWith(answerRequest(event.request));
  }
});

function isAppUrl(address) {
  const url = new URL(address);
  return url.origin === self.location.origin && url.pathname.startsWith(APP_PATH);
}

async function answerRequest(request) {
  const response = await askDemoPages(await createMessage(request));
  if (!response) {
    // The demo page was closed: show the start page
    return Response.redirect(self.registration.scope);
  }

  const { status, headers, body } = response;
  if (headers.location) {
    return Response.redirect(new URL(headers.location, request.url), status);
  }
  return new Response(STATUS_WITHOUT_BODY.includes(status) ? null : body, { status, headers });
}

/** A request object cannot be sent to a page, so copy its values */
async function createMessage(request) {
  const url = new URL(request.url);
  const [demoId] = url.pathname.slice(APP_PATH.length).split('/');
  const body = await request.arrayBuffer();
  return {
    demoId,
    method: request.method,
    url: url.pathname + url.search,
    headers: Object.fromEntries(request.headers),
    body: body.byteLength > 0 ? new Uint8Array(body) : undefined,
  };
}

/** Asks all open demo pages, only the one with the matching ID answers */
async function askDemoPages(message) {
  const windows = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
  const demoPages = windows.filter((client) => !isAppUrl(client.url));
  if (demoPages.length === 0) {
    return null;
  }

  const answers = demoPages.map((page) => askPage(page, message));
  const timeout = new Promise((resolve) => setTimeout(resolve, TIMEOUT));
  return Promise.race([...answers, timeout]);
}

function askPage(page, message) {
  return new Promise((resolve) => {
    const channel = new MessageChannel();
    channel.port1.onmessage = (event) => resolve(event.data);
    page.postMessage(message, [channel.port2]);
  });
}
