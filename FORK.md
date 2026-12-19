# MS WordPress Abilities / janrenn FORK

wpXpress version **1.17.2.1** is based on [Miriam Schwab's v1.17.2](https://github.com/miriamschwab/ms-wp-abilities/releases/tag/v1.17.2) (`79956fc99e95ee09f5d1737f84fc6097bf50566b`). The upstream license and changelog are preserved.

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

## Verification

PHPUnit passes 334 of 334 tests. This version has not been deployed to production.

On UAT, `get-site-settings` is intentionally not exposed in Tools → MCP Access because it duplicates `core/settings-get`, which requires the same `janrenn_read_settings` capability. MCP discovery therefore lists 13 of the 14 remapped read abilities there, and a lookup of `get-site-settings` returns "not found". The ability is still registered by the plugin.

## Updates

The [`Update URI: false` header](https://make.wordpress.org/core/2021/06/29/introducing-update-uri-plugin-header-in-wordpress-5-8/) opts out of WordPress.org update matching. The fork has no GitHub updater. Review updates manually and exclude this plugin from any external deployment rules targeting upstream.
