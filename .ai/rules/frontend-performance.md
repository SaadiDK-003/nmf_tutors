# Frontend performance (NMF Tutors)

Incidents we already hit: eager `import.meta.glob` shipped the whole portal on every public visit; eager `BookDemoModal` pulled phone/select chunks on Home; leftover `127.0.0.1` debug ingest caused CSP console errors.

## Required patterns

- Inertia pages: `import.meta.glob('./Pages/**/*.jsx')` **without** `eager: true`. Resolve with `loader().then(...)`.
- Heavy / modal-only UI on public pages (Book Demo, phone country data, registration catalogs): `React.lazy` + `Suspense`, or dynamic `import()`, never a static top-level import on Home / PublicLayout.
- `country-state-city` stays dynamic-import only (never static in shared layout or `app.jsx`).
- Do not ship agent/debug ingest (`127.0.0.1:7448`, `X-Debug-Session-Id`, writing `.cursor/debug-*.log` from request paths) in code that reaches production.

## Before finishing frontend work

- Run `npm run build` (runs `scripts/check-frontend-budget.mjs` and fails the build on regressions).
- Prefer named routes / existing components; do not re-bundle admin portal UI into the public entry.

## Optional later

- CDN (e.g. Cloudflare Free) in front of `/build` if origin TTFB for `app-*.js` is still high; that is infra, not another React split.
