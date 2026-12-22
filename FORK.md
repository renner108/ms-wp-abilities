# MS WordPress Abilities / janrenn FORK

wpXpress version **1.17.2.2** is based on [Miriam Schwab's v1.17.2](https://github.com/miriamschwab/ms-wp-abilities/releases/tag/v1.17.2) (`79956fc99e95ee09f5d1737f84fc6097bf50566b`). The upstream license and changelog are preserved.

The fork registers 29 abilities under `ms-wp-abilities/`. Clients and approval rules must use these names. The `miriamschwab/` aliases are gone. The category ID remains `miriamschwab`.

## Changed read permissions

| Required capability | Ability names |
|---|---|
| `read_private_posts` | `get-posts`, `get-post-meta`, `get-post-types`, `get-categories`, `get-tags`, `get-media`, `get-menus` |
| `read_private_pages` | `get-pages` |
| `janrenn_read_users` | `get-users` |
| `janrenn_read_settings` | `get-custom-css`, `get-site-settings` |
| `janrenn_read_components` | `get-plugins`, `get-themes`, `get-available-updates` |

JR AI Setup and Helpers manages the custom capabilities. This fork grants no permissions and changes no roles. Each permission callback checks the same capability as the independent policy check on WordPress 7.1+ and the native declaration on 7.2+.

`get-post-meta` returns all post metadata or selected keys, including private fields. It does not read the post password, user accounts or user metadata. If another plugin stores a secret directly in post metadata, that value is readable under the same contract. No key-name filtering is applied.

All writes, `preview-post-update` and `rest-get` retain their upstream permissions and checks.

## Read annotations

Thirteen read abilities declare `readonly: true`, `destructive: false` and `idempotent: true`: `get-posts`, `get-pages`, `get-post-meta`, `get-post-types`, `get-categories`, `get-tags`, `get-media`, `get-users`, `get-custom-css`, `get-menus`, `get-plugins`, `get-themes` and `get-available-updates`. Each was reviewed in code and run twice on WordPress 7.2 with all database writes and HTTP requests recorded.

On the first call, `get-custom-css`, `get-themes` and `get-available-updates` can store an internal WordPress lookup cache (`custom_css_post_id` in the theme mods for the first one, the `theme_roots` transient for the other two), as ordinary page views and update checks do. They change no content or settings.

All other abilities stay without annotations, including `rest-get`, which runs any GET route, `preview-post-update`, which stores a preview, and `get-site-settings`, which is not exposed. The annotations are information for agents. They grant no permission and do not change which abilities are exposed.

## Verification

PHPUnit passes 339 of 339 tests. Accepted on UAT on 2026-12-22 (WordPress 7.2, PHP 8.5.14). This version has not been deployed to production.

On UAT, `get-site-settings` is intentionally not exposed in Tools → MCP Access because it duplicates `core/settings-get`, which requires the same `janrenn_read_settings` capability. MCP discovery therefore lists 13 of the 14 remapped read abilities there, and a lookup of `get-site-settings` returns "not found". The ability is still registered by the plugin.

## Updates

The [`Update URI: false` header](https://make.wordpress.org/core/2021/06/29/introducing-update-uri-plugin-header-in-wordpress-5-8/) opts out of WordPress.org update matching. The fork has no GitHub updater. Review updates manually and exclude this plugin from any external deployment rules targeting upstream.
