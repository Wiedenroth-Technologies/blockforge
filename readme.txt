=== Wiedenroth Technologies BlockForge ===
Contributors: wiedenrothtechnologies
Tags: blocks, forms, image-optimization, smtp, performance
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 1.16.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Author: Wiedenroth Technologies GmbH
Author URI: https://wiedenroth.tech
Plugin URI: https://wiedenroth.tech/software/blockforge

Focused block editor blocks, forms with an admin inbox, image optimization and SMTP — on your own server, without an account.

== Description ==

BlockForge adds a focused set of blocks for the WordPress block editor and improves how your site handles images, file links, tables and email. It does not replace core blocks: paragraph, heading, columns, image and the rest keep working. Everything runs on your own server, with no account and no third-party service required by the plugin itself. Optional SMTP uses only the mail server you configure.

= Blocks (each one can be switched off) =

* Hero banner with slides, notice banner, accordion
* Link cards, menu cards and page navigation
* File cards and downloads list with file type and size
* Key figures, contact person and latest posts (card, compact or article layout)
* Form builder with free field combinations, spam-resistant submission and an inbox in the admin

= Beyond blocks =

* Image optimization: uploads are resized and compressed, the front end serves the right width as WebP or AVIF where the browser supports it. SVG and animated GIFs stay untouched.
* Content helpers for the whole site: file links with type and size, announced external links and new tabs, alt text hints in the editor, structured data (JSON-LD), review and "valid until" dates, tables that scroll sideways on phones.
* WordPress blocks: choose which core, theme and embed blocks appear in the editor. Hidden blocks keep working in existing pages.
* Email: use WordPress defaults or send through your own SMTP server, with a test email.
* Comments: one central switch and optional member-only posting for selected public post types.
* Locally hosted fonts (Inter, SIL Open Font License) and a clearer pages list.

Styling follows WordPress: blocks are registered like core blocks, so your theme controls their look through theme.json or the global styles.

== Installation ==

1. Upload the `wiedenroth-technologies-blockforge` folder to `/wp-content/plugins/` (or install the ZIP from WordPress.org).
2. Activate the plugin under Plugins.
3. Open BlockForge in the admin menu. Built assets are included; you do not need npm on the server.

== Frequently Asked Questions ==

= What is light mode (BLOCKFORGE_LIGHT)? =

Define `BLOCKFORGE_LIGHT` as `true` in `wp-config.php` to show a read-only BlockForge admin (no saving). Useful for locked-down environments.

= Do contents disappear when I turn a block off? =

No. Disabled BlockForge blocks stay in existing pages and still render. They only stop appearing in the inserter for new placements. The same applies to hidden core/theme/embed blocks.

= Are original image files kept? =

Yes. Optimization creates derived sizes/formats for delivery. Originals in the Media Library remain available.

= Does BlockForge set cookies or track users? =

No. The plugin does not set tracking cookies and does not phone home. Form anti-spam uses a honeypot field, a timing check and a short-lived rate-limit transient on your server. Document form storage in your privacy policy as needed.

= What do forms store, and for how long? =

Submitted field values are stored as form entries in the admin inbox (custom post type) and can also be emailed. Entries are deleted automatically after one year unless marked as permanent. You can delete entries manually at any time.

= Does it work with a default theme such as Twenty Twenty-Five? =

Yes. Blocks use standard block registration and theme.json-friendly markup. Visual polish still depends on your theme styles; BlockForge does not ship a full front-end design system.

= SMTP and privacy =

SMTP credentials stay in your WordPress options and are sent only to the mail host you enter. That host is chosen by you, not by Wiedenroth Technologies.

== External services ==

BlockForge does not require any Wiedenroth or other vendor cloud API.

= Optional SMTP (your mail server) =

* When: only if you enable SMTP under BlockForge → Mail and save host credentials.
* Where: the hostname and port you configure (for example your provider’s SMTP server).
* What is sent: email messages from forms or the test email, using the credentials you stored.
* Purpose: deliver mail through your server instead of the default WordPress mailer.
* Terms / privacy: follow your mail provider’s policy. Leave SMTP off to keep using WordPress defaults with no extra network calls from this plugin.

Optional integrations with other plugins installed on the same site (for example a login/membership plugin or a form challenge from a security plugin) stay on your server and are not remote services of BlockForge.

== Changelog ==

= 1.16.6 =
* WordPress.org review hardening: lock form submissions to administrators, serve optimized images only for public media attachments, require a nonce when saving pages-folder preferences, restrict latest-posts queries to viewable post types, clarify comment-delete nonce checks, and escape form/challenge/schema/slider HTML at output.

= 1.16.5 =
* File card (wt/file-card): new optional “Link instead of file” field (linkUrl) and “Open in new tab” toggle (linkNewTab) in the block sidebar. If a link is set, the cover and the title link to it instead of the file, also in cover-only mode. Empty = unchanged behaviour; existing cards are not affected.

= 1.16.4 =
* Display name set to “Wiedenroth Technologies BlockForge” (slug and text domain unchanged).
* Sync Admin Kit 1.3.0 (BlockForge_Admin_Ui / BlockForgeAdminUi prefixes, notice output buffering fix).
* Harden public form REST submissions (publicly viewable posts only, password gate, nonce bound to post and form).
* Keep original uploads untouched; store optimized images as attachment alternatives under uploads.
* Stop mass-opening comments on activation or settings save; existing posts keep their comment status.
* Load admin and front assets only where needed; exclude compiled translation binaries from the release ZIP.
* Cleaner activation checks for PHP and WordPress versions.

= 1.16.3 =
* First public release.

== Source code and build ==

Source: https://github.com/Wiedenroth-Technologies/blockforge

The plugin ZIP includes compiled assets under `build/` and the editable sources under `src/`. To rebuild assets locally:

1. `npm ci`
2. `npm run build`

Release ZIP (excludes tooling via `.distignore`):

`npm run build:zip`
