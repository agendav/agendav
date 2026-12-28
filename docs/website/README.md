# AgenDAV website

Static website for [GitHub Pages](https://agendav.github.io/agendav/):

- Landing page: `index.html` and `style.css`, plain HTML without JavaScript
- Online demo: `demo/`

## Online demo

The demo runs completely in the browser, no server needed:

- PHP in WebAssembly ([@php-wasm](https://www.npmjs.com/package/@php-wasm/web-8-5)) runs PHP in the Browser
- [sabre/dav](https://sabre.io/dav/) is the CalDAV server
- AgenDAV is copied in the latest version
- A small handler script replaces all curl requests and wires them to the local service
- Events and preferences are kept in memory, a reload starts from scratch

## Build

Build the frontend in the main folder first (`npm run build:assets`), then:

```bash
cd docs/website
npm install
npm start
```

Open <http://localhost:8088/>. Service workers need `localhost` or HTTPS.

## Publish

The GitHub Action `.github/workflows/website.yml` builds and publishes the
website with every push to `main` (no extra `gh-pages` branch anymore).
