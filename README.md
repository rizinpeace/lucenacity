# Lucena City Government website

WordPress theme and plugins for the official website of the City Government of Lucena.

| Folder | What it does |
| --- | --- |
| `wp-content/themes/lucena-city` | Child theme of Twenty Twenty-Five: design tokens (`theme.json`), templates, header, footer, menus, seal loader |
| `wp-content/plugins/lucena-core` | Content types, ACF fields, announcements and pop-up, transparency documents, Website Settings |
| `wp-content/plugins/lucena-blocks` | Page-building blocks. No build step: edit `blocks/*/render.php` and `editor.js` directly |
| `tests` | Setup script and browser checks |
| `docs` | Design system and editor guide |

Needs WordPress 7.2, PHP 8.1 or later, the Twenty Twenty-Five theme, and Advanced Custom Fields (free or Pro).

## Set up a local copy

1. Install WordPress and link or copy the three folders above into `wp-content`.
2. Set `WP_ENVIRONMENT_TYPE` to `local` in `wp-config.php`.
3. Activate the plugins, then the theme:
   `wp plugin activate advanced-custom-fields lucena-core lucena-blocks && wp theme activate lucena-city`
4. On an **empty** site, create the pages, menus and labelled placeholders:
   `wp eval-file tests/seed.php /folder/with/photos samples --user=<admin>`
   The photos folder may hold `hall.jpg`, `vip.jpg` and `traffic.jpg`. Leave out `samples` on staging.
5. Optional, local only: `wp eval-file tests/samples.php --user=<admin>` adds marked sample documents, an announcement and a pop-up.

## Run the checks

`npm install playwright axe-core`, then `node tests/qa.js http://localhost:8080`.
They cover eight screen sizes, accessibility rules, links, keyboard use, the pop-up, the loader, search and filters. They expect the sample content.

## Deploy

Not set up yet. Deployment to staging needs the owner's approval, a backup first, and must touch only the Lucena site folder.

## Rules

- Never commit passwords, keys, `wp-config.php`, uploads or database dumps.
- Never invent officials, figures, documents or contact details. Use the "Content needed" block.
- Before launch: replace the interim seal and photos, turn off "Show content needed labels" in Website Settings, and allow search engines.
