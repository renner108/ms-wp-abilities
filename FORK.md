# MS WordPress Abilities / janrenn FORK

wpXpress version **1.17.2.3** is based on [Miriam Schwab's v1.17.2](https://github.com/miriamschwab/ms-wp-abilities/releases/tag/v1.17.2) (`79956fc99e95ee09f5d1737f84fc6097bf50566b`). The upstream license and changelog are preserved.

The fork registers 29 abilities under `ms-wp-abilities/`, or 14 in [read-only mode](#read-only-mode). Clients and approval rules must use these names. The `miriamschwab/` aliases are gone. The category ID remains `miriamschwab`.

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

## Read-only mode

```php
define( 'MSWPA_READ_ONLY', true );
```

With this constant in `wp-config.php`, only the 14 reads stay registered: the 13 annotated ones and `get-site-settings`. Without it nothing changes.

| Left out | Abilities |
|---|---|
| Writes (13) | `create-post`, `patch-post-content`, `apply-post-update`, `trash-post`, `create-term`, `update-media-meta`, `request-media-upload`, `update-custom-css`, `install-plugin`, `activate-plugin`, `update-plugin`, `update-theme`, `rest-write` |
| Not flagged as writes (2) | `rest-get`, which runs any GET route, and `preview-post-update`, which stores a preview and is useless without `apply-post-update` |

- The abilities are taken out of the registry at the end of `wp_abilities_api_init`, before any request can list or run them. No role, not even an administrator, reaches them through MCP.
- What stays is an explicit list. An ability added later, by an upstream merge for example, is left out until someone reviews it and adds it to `mswpa_verified_read_abilities()`.
- The REST route for one-time upload links is not registered either, so links issued before the mode was turned on stop working.
- Any value PHP treats as true turns the mode on, including the string `'false'`. To turn it off, set `false` or remove the line.
- Abilities of WordPress core and other plugins are not affected. The `execute-ability-with-confirmation` tool on the adapter's default server stays, because other plugins' abilities can use it.
- **Tools → WP Abilities** says when the mode is on. On the first visit after a switch, it also lists the abilities that disappeared or came back.

**Status (2026-12-29): kept, not used, not to be extended.** The JR-mu-plugins layer already closes every plugin's abilities by default, and roles limit the rest. A switch in one plugin adds almost nothing to that and does not scale to plugins we do not fork. Put MCP protection there, not here.

The constant decides what exists on the site. It does not replace roles: the permissions of the 14 reads are the same in both modes.

## Verification

PHPUnit passes 352 of 352 tests on PHP 8.4.26 and 8.5.13. On an isolated WordPress 7.2 with MCP Adapter 0.7.3 (2026-12-29), an administrator discovered 29 abilities without the constant and 14 with it. `create-post`, `rest-get` and `preview-post-update` could not be run in read-only mode.

Version 1.17.2.2 was accepted on UAT on 2026-12-22 (WordPress 7.2, PHP 8.5.14). Version 1.17.2.3 was installed on UAT on 2026-12-29. With the constant, Tools → WP Abilities listed the expected 14 abilities and reported the other 15 as gone. It has not been deployed to production.

On UAT, `get-site-settings` is intentionally not exposed in Tools → MCP Access because it duplicates `core/settings-get`, which requires the same `janrenn_read_settings` capability. MCP discovery therefore lists 13 of the 14 remapped read abilities there, and a lookup of `get-site-settings` returns "not found". The ability is still registered by the plugin.

## Updates

The [`Update URI: false` header](https://make.wordpress.org/core/2021/06/29/introducing-update-uri-plugin-header-in-wordpress-5-8/) opts out of WordPress.org update matching. The fork has no GitHub updater. Review updates manually and exclude this plugin from any external deployment rules targeting upstream.
