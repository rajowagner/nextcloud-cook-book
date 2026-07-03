# Markdown Cookbook (Nextcloud app)

A self-hosted cookbook for Nextcloud. Recipes are stored as **Markdown files with YAML
frontmatter** inside the user's own Nextcloud Files, so the data stays portable and can even be
edited in the Nextcloud Text app. The database is used only as a rebuildable search index.

## Features

- Create / view / edit / delete recipes with ingredients, steps and a photo
- Categories, tags and full-text search
- Client-side serving scaling
- Clean printable / PDF view
- Recipe-to-recipe links (variants, sides, sources) with automatic backlinks
- Phone-first **cooking mode**: step-by-step, keeps the screen awake, ingredient checklist

## How recipes are stored

Each recipe is a folder under the configured root (default `/Recipes`) containing a
`recipe.md` plus optional image:

```
/Recipes/Spaghetti Carbonara/
    recipe.md
    full.jpg
```

```markdown
---
uuid: 3f8c…              # stable id, generated on create
title: Spaghetti Carbonara
servings: 4
prepTime: 15             # minutes
cookTime: 20
categories: [Pasta]
tags: [italian, quick]
ingredients:
  - { qty: 200, unit: g, item: spaghetti }
  - { qty: 2, item: egg yolk }
related:
  - { uuid: a1b2…, relation: variant, label: Vegetarian Carbonara }
image: full.jpg
---

1. Boil the pasta in salted water.
2. …
```

Files are authoritative. Edits made outside the app are picked up via **Rescan recipes** in the
in-app settings (or `POST /api/reindex`). Hand-created files without a `uuid` are adopted (a
uuid is generated and written back) on rescan.

## Tech stack

- **Backend:** PHP (Nextcloud App Framework), `symfony/yaml` for frontmatter
- **Frontend:** Vue 3 + `@nextcloud/vue` 9, Pinia, Vue Router, built with Vite

## Development

Requirements: PHP 8.1+, Composer, Node 20+ (works on 24), and a Nextcloud dev instance.

```bash
composer install          # PHP dependencies (symfony/yaml, dev: phpunit, psalm)
npm install               # frontend dependencies
npm run build             # build js/ and css/ (production)
npm run watch             # rebuild on change during development
```

Place / symlink the app into your Nextcloud `custom_apps/` (or `apps/`) directory and enable it:

```bash
php occ app:enable mdcookbook
```

### Tests

```bash
composer test             # PHPUnit: RecipeParser round-trip, IngredientParser
```

> Note: the PHP unit tests only need `symfony/yaml` + PHPUnit (no Nextcloud bootstrap) and cover
> the parser/ingredient logic. They were written but not executed in the authoring environment,
> which had no PHP toolchain — run them in your dev environment.

## Build gotchas (Vite 7 / Rollup 4)

`vite.config.js` intentionally disables two things to avoid Node out-of-memory during chunk
rendering with the current `@nextcloud/vite-config` v2:

- `nodePolyfills.protocolImports` is **off** (the `node:` scheme handling blew up the heap).
- `extractLicenseInformation` is **off** (the REUSE license plugin also exhausted the heap).

If you build for appstore submission and need the REUSE `.license` files, re-enable it and build
with a large heap (`NODE_OPTIONS=--max-old-space-size=8192`), or update the tooling once the
upstream issue is resolved.

## License

AGPL-3.0-or-later
