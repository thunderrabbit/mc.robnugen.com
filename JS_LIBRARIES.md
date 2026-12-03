# JavaScript libraries

Every script the site loads from somewhere else. mc has no `package.json`,
no build step. Its own JavaScript is one file, `wwwroot/js/send-as-hex.js`,
plus inline scripts in templates.

## three.js

- **Version**: 0.187.0 (from the CDN URL; moved 0.145.0 -> 0.187.0 in one step)
- **Loaded at**: `templates/index.tpl.php`, import map entry `three` ->
  `https://cdn.jsdelivr.net/npm/three@0.187.0/build/three.module.js`
- **How**: ES module through an import map (jsDelivr, npm package `three`);
  an `integrity` block in the import map and a `modulepreload` link both carry the sha384 hash (the link also has `crossorigin="anonymous"`)
- **Needs**: nothing. Since r172 `three.module.js` imports `./three.core.js`, so that file is in the import map `integrity` block and has its own `modulepreload` link too
- **Latest**: 0.187.0 (https://registry.npmjs.org/three/latest, checked
  2026-12-01). The site is on it.

## three.js OrbitControls (examples/jsm)

- **Version**: 0.187.0 (from the CDN URL; versioned with three.js)
- **Loaded at**: `templates/index.tpl.php`, imported as
  `three/addons/controls/OrbitControls.js`, which the import map points at
  `https://cdn.jsdelivr.net/npm/three@0.187.0/examples/jsm/controls/OrbitControls.js`
- **How**: ES module through the same import map (jsDelivr, same `three` package),
  pinned by its own entry in the import map's `integrity` block and by a `modulepreload` link (sha384, `crossorigin="anonymous"`)
- **Needs**: three.js above (imports `three` from the import map); the two
  must stay on the same version
- **Latest**: same package, 0.187.0; the site is on it.

## Site's own scripts

- `wwwroot/js/send-as-hex.js`: sends each password field as the hex of its
  UTF-8 bytes under `<name>_hex` on the form's `formdata` event; PHP decodes
  it in `Input\PasswordField`. No library needed. Served from the repo, loaded
  with `<script src="/js/send-as-hex.js" defer>` at
  `templates/login/login_content.tpl.php:33`,
  `templates/login/register_content.tpl.php:24` and
  `templates/profile/index.tpl.php:57`.

- `templates/index.tpl.php`, one `<script type="module">`: the whole 3D
  visualizer: coordinate parser, scene/renderer, paths, chunk claims,
  curves, UI wiring. Imports `THREE` and `OrbitControls`.
- `templates/admin/migrate_tables.tpl.php:2`: `applyMigration()`, a
  `fetch()` call to `/admin/apply_migration.php` for the migration dashboard.

No script is named from PHP (no `.js` strings in `*.php`), no `import` statements outside the one inline module.

## Notes for later steps

- three.js is the only library. It is on 0.187.0, the newest release. Both
  files (and `three.core.js`) are on one version and must move together
  (the import map URLs, the `integrity` block, and the `modulepreload`
  hrefs and hashes).
- r155 made light intensities physical, so the ambient and directional
  lights in `templates/index.tpl.php` are multiplied by `Math.PI` to keep
  the look they had on 0.145.0.
