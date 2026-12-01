# JavaScript libraries

Every script the site loads from somewhere else. mc has no `package.json`,
no build step and no `.js` files of its own; all JavaScript is inline in
templates.

## three.js

- **Version**: 0.145.0 (from the CDN URL)
- **Loaded at**: `templates/index.tpl.php`, import map entry `three` ->
  `https://cdn.jsdelivr.net/npm/three@0.145.0/build/three.module.js`
- **How**: ES module through an import map (jsDelivr, npm package `three`);
  an `integrity` block in the import map and a `modulepreload` link both carry the sha384 hash (the link also has `crossorigin="anonymous"`)
- **Needs**: nothing
- **Latest**: 0.187.0 (https://registry.npmjs.org/three/latest, checked
  2026-11-24). It no longer ships `build/three.min.js` as a classic script
  and has no `examples/js/` tree; it is ES-module only. The newest release
  that still serves the classic-script paths below is 0.160.0 for
  `build/three.min.js` (0.161.0 and later answer 404 on jsDelivr; checked
  with HEAD requests) and 0.147.0 for `examples/js/controls/` (0.148.0 and
  later answer 404).

## three.js OrbitControls (examples/jsm)

- **Version**: 0.145.0 (from the CDN URL; versioned with three.js)
- **Loaded at**: `templates/index.tpl.php`, imported as
  `three/addons/controls/OrbitControls.js`, which the import map points at
  `https://cdn.jsdelivr.net/npm/three@0.145.0/examples/jsm/controls/OrbitControls.js`
- **How**: ES module through the same import map (jsDelivr, same `three` package),
  pinned by its own entry in the import map's `integrity` block and by a `modulepreload` link (sha384, `crossorigin="anonymous"`)
- **Needs**: three.js above (imports `three` from the import map); the two
  must stay on the same version
- **Latest**: same package, 0.187.0, but `examples/js/` was removed after
  0.147.0. The newest release that still has this classic-script file is
  0.147.0; going further means ES modules (`examples/jsm/controls/OrbitControls.js`
  plus an import map).

## Site's own scripts (all inline)

- `templates/index.tpl.php`, one `<script type="module">`: the whole 3D
  visualizer: coordinate parser, scene/renderer, paths, chunk claims,
  curves, UI wiring. Imports `THREE` and `OrbitControls`.
- `templates/admin/migrate_tables.tpl.php:2`: `applyMigration()`, a
  `fetch()` call to `/admin/apply_migration.php` for the migration dashboard.

No script is named from PHP (no `.js` strings in `*.php`), no `import` statements outside that one module.

## Notes for later steps

- three.js is the only library. The load change to ES modules (import map)
  is done at 0.145.0; the version has not moved yet. The old classic-script
  paths (`build/three.min.js`, `examples/js/`) are no longer used, so the
  version can now move past 0.147.0, one minor at a time.
- Both three.js files are on one version and must move together (edit the
  two import map URLs, the `integrity` block, and the two `modulepreload` hrefs and hashes).
