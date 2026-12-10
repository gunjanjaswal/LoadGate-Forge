# LoadGate Forge

<p align="center">
  <img src="https://img.shields.io/badge/WordPress-6.3%2B-21759B?logo=wordpress&logoColor=white" alt="WordPress 6.3+">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white" alt="PHP 7.4+">
  <img src="https://img.shields.io/badge/Tested%20up%20to-7.2-21759B?logo=wordpress&logoColor=white" alt="Tested up to 7.2">
  <img src="https://img.shields.io/badge/License-GPLv2%2B-3DA639?logo=gnu&logoColor=white" alt="License GPLv2+">
  <img src="https://img.shields.io/badge/version-1.2.2-brightgreen" alt="Version 1.2.0">
  <img src="https://img.shields.io/badge/admin-never%20touched-blue" alt="Admin never touched">
</p>

<p align="center">
  <b>Stop plugins from loading where they aren't needed.</b><br>
  Pick a URL, pick the plugins to skip there, and LoadGate Forge keeps their code off that request. Reversible, and the admin is never affected.
</p>

---

## The idea

Most sites carry a few plugins that only matter on one or two pages: a form builder on the contact page, a gallery on the portfolio, a chat widget on the homepage. WordPress still loads every active plugin on every request, so all that code runs on pages that never use it.

LoadGate Forge lets you say "don't load this plugin on these URLs." On a matching request the plugin is taken out of the active list before it loads, so its PHP never runs there. Everywhere else, it works exactly as before.

You can also flip it around. A "Load only on matching URLs" rule keeps a plugin on the few URLs that need it and switches it off on every other front-end page, which is easier than listing every page where it should sit out. If a plugin has a "Do not load" rule and a "Load only" rule, the "Do not load" rule wins, so "only under `/shop/`, but not on `/shop/cart/`" works.

Each rule can also target a device: any device, mobile only, or desktop only. That's handy for a heavy slider or chat widget you only want on one of them.

## How it works (and an honest limit)

To stop a plugin from loading, the decision has to be made *before* WordPress loads plugins, through the `option_active_plugins` filter. Only a **must-use plugin** runs early enough for that, so LoadGate Forge installs a small loader into `wp-content/mu-plugins/` on activation and removes it on deactivation.

Because that runs before WordPress knows which page you asked for, **matching is by request URL, not by `is_page()` or block content.** There's no way around that at plugin-load time, so LoadGate Forge is honest about it: rules match the URL path.

## Safety

The loader bails out completely for anything that isn't a plain front-end page view:

| Never affected |
|---|
| The admin area (`/wp-admin/`) |
| The login screen |
| REST API calls (`/wp-json/`) |
| AJAX requests |
| Cron and WP-CLI |
| Any non-GET request |

So even a rule that matches everything can't touch your dashboard, and LoadGate Forge never disables itself. There's also a master switch to turn every rule off at once, and clearing a rule restores normal loading. Nothing is ever deleted.

## Installation

**From your dashboard**

1. Go to **Plugins → Add New** and search for LoadGate Forge, or download it from [WordPress.org](https://wordpress.org/plugins/loadgate-forge/) or as a ZIP of this repository.
2. If you downloaded a ZIP, use **Plugins → Add New → Upload Plugin**, then install and activate.

**Manually**

1. Copy the `loadgate-forge` folder into `wp-content/plugins/`.
2. Activate **LoadGate Forge**.

Either way, activation installs the loader into `wp-content/mu-plugins/`. Then open **Settings → LoadGate Forge**.

## How to use it

1. Open **Settings → LoadGate Forge**.
2. In the blank rule, pick the rule type: "Do not load on matching URLs" or "Load only on matching URLs".
3. Choose how to match (contains / starts with / is exactly) and type the URL path, for example `/contact/`. Pick a device too if you want: any device, mobile only, or desktop only.
4. Tick the plugins the rule applies to.
5. Save. Fill in the next blank rule to add another.
6. Visit the URL and check the page still works. To undo, tick "Remove this rule when I save" and save, or use the master switch.

> Disabling a plugin that actually renders a page will break that page. Always test the URL after saving. Be extra careful with "Load only" rules: a typo in the path takes the plugin off almost the whole site.

## Requirements

- WordPress 6.3 or newer (tested up to 7.2)
- PHP 7.4 or newer
- `wp-content/mu-plugins/` writable (created automatically if missing)
- Single-site installs (multisite not supported yet)

## Screenshot

![The LoadGate Forge settings screen with a rule and the master switch](.wordpress-org/screenshot-1.png)

## Changelog

### 1.2.2
- Moved the "Tested up to" value out of the main plugin file. It now lives only in readme.txt, as WordPress.org requires. No feature changes.

### 1.2.1
- Security: the loader now reliably leaves admin, login and REST requests alone, however the URL is written.

### 1.2.0
- New: "Load only on matching URLs" rule type. Instead of listing every page where a plugin should sit out, tick it once and name the few URLs where it is needed. It is switched off on every other front-end page, and the device filter works with it too. Existing rules keep working exactly as before as "Do not load on matching URLs". Admin, login, REST, AJAX, cron and WP-CLI requests are still never touched.
- The admin warning about the must-use loader now also shows when the loader could not be updated to the current version, since an old loader does not know the new rule type.

### 1.1.1
- Tested and confirmed compatible with WordPress 7.1.4.

### 1.1.0
- New: each rule can now target a device. Alongside the URL match, choose "mobile only" or "desktop only" so a plugin is held back just for phones or just for desktops, which is handy for heavy sliders, chat widgets or trackers you only want on one. "Any device" keeps the old behaviour.

### 1.0.0
- First release: per-URL plugin disabling through an auto-installed must-use loader, with match types, a master switch, and admin, login, REST and cron always excluded.

## Support

Useful to you? You can [buy me a coffee on Ko-fi](https://ko-fi.com/gunjanjaswal).

Bug or idea? Open an issue, or email [hello@gunjanjaswal.me](mailto:hello@gunjanjaswal.me).

## Author

**Gunjan Jaswal**

- Website: [gunjanjaswal.me](https://gunjanjaswal.me)
- Email: [hello@gunjanjaswal.me](mailto:hello@gunjanjaswal.me)
- Ko-fi: [ko-fi.com/gunjanjaswal](https://ko-fi.com/gunjanjaswal)
- GitHub: [@gunjanjaswal](https://github.com/gunjanjaswal)
- WordPress.org: [loadgate-forge](https://wordpress.org/plugins/loadgate-forge/)

## License

Released under the [GPLv2 or later](https://www.gnu.org/licenses/gpl-2.0.html).
