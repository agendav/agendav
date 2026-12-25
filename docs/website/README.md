# AgenDAV website

Online demo of AgenDAV. It runs completely in the browser, no server needed:

- PHP in WebAssembly ([@php-wasm](https://www.npmjs.com/package/@php-wasm/web-8-5)) runs AgenDAV
- [sabre/dav](https://sabre.io/dav/), the library behind Baikal, is the CalDAV server.
  It answers the CalDAV requests in the same PHP process (`demo/php/CalDavHandler.php`)
- A service worker (`public/demo/serviceworker.js`) passes the requests of the page to PHP
- Events and preferences are kept in memory, a reload starts from scratch

## Run it locally

Build the frontend in the main folder first (`npm run build:assets`), then (needs Composer):

```bash
cd docs/website
npm install
npm start
```

Open <http://localhost:8088/demo/>. Service workers need `localhost` or HTTPS.
