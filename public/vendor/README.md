# Vendored front-end assets

Served locally (no CDN) so the portal works on an internal network and keeps a tight Content-Security-Policy.

| Folder | Package | Version | License |
|---|---|---|---|
| `tabler/` | `@tabler/core` (CSS + JS, includes Bootstrap 5) | 1.8.2 | MIT |
| `tabler-icons/` | `@tabler/icons-webfont` (regular weight only) | 3.58.0 | MIT |

To upgrade: `npm i @tabler/core @tabler/icons-webfont`, then copy
`dist/css/tabler.min.css`, `dist/js/tabler.min.js`, `dist/js/tabler-theme.min.js`,
`dist/tabler-icons.min.css` and the `dist/fonts/tabler-icons.*.woff2` files over these.
