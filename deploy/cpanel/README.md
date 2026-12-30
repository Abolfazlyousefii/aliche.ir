# cPanel web root

The Laravel checkout and the live `public_html` directory are siblings on this host. The server serves the sibling directory. The two files under `deploy/cpanel/public_html/` are its exact production overrides.

| Web root path | Source |
| --- | --- |
| `index.php` | `deploy/cpanel/public_html/index.php` loads the adjacent `laravel` checkout |
| `assets/js/main.js` | `deploy/cpanel/public_html/assets/js/main.js` includes the live header search |
| Other shared assets | Use `public_html/assets/` from the checkout, with `public/assets/` supplying the additional admin styles and scripts, guild styles and article stylesheet absent from that directory |

Keep the web root's hosting configuration and uploads in place. The Laravel project's own entry points retain their paths for installations inside the checkout. When changing a shared script or entry point, check both locations.

Run the production header search tests from the project root.

```sh
node tests/Browser/header-search.test.cjs deploy/cpanel/public_html/assets/js/main.js
```
