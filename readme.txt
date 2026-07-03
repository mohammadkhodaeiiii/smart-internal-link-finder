=== Smart Internal Link Finder ===
Contributors: mohammadkhodaei
Tags: seo, internal links, link building, orphan pages, content analysis
Requires at least: 6.8
Tested up to: 6.8
Requires PHP: 8.0
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Scan website content, detect internal linking opportunities, identify orphan pages, and suggest contextual internal links to improve SEO.

== Description ==

Smart Internal Link Finder is a lightweight, high-performance WordPress plugin that scans your posts, pages and custom post types to improve internal linking and site structure.

The plugin extracts keywords, maps them to related content, analyzes link distribution, detects orphan pages, finds broken internal links, and suggests high-quality contextual links you can insert with one click.

Built for performance and security: batch scanning, memory-efficient queries, transient caching, vanilla JavaScript with no jQuery, and a fully native WordPress admin interface.

= Features =

* Scan posts, pages and custom post types.
* Extract titles, slugs, content, internal links, external links, images, categories and tags.
* Keyword index mapping keywords to related posts.
* Detect missing links, overlinked pages, duplicate anchor text, broken links and weak anchors.
* Contextual internal link suggestions with relevance scores.
* One-click safe link insertion without nested anchors.
* Orphan page detection with suggested parent pages.
* Native admin dashboard with summary cards and SVG/Canvas charts.
* Secure AJAX: start, continue, cancel, clear cache, insert link, delete suggestion, refresh reports.
* Internal REST API for reports, suggestions and orphans.
* Settings via the WordPress Settings API.
* Translation ready (POT included) and RTL compatible.
* Accessible: ARIA progressbar, keyboard friendly, prefers-reduced-motion.
* Extensible service-based architecture ready for a future Pro version.

== Installation ==

1. Upload the `smart-internal-link-finder` folder to `/wp-content/plugins/`, or install the ZIP through Plugins → Add New → Upload Plugin.
2. Activate the plugin through the Plugins screen in WordPress.
3. Open **Smart Internal Link Finder** in the admin menu, configure Settings, then run a scan from the Dashboard.

== Frequently Asked Questions ==

= Does it require jQuery? =

No. The plugin uses vanilla JavaScript only.

= Does it modify my content automatically? =

No. Links are only inserted when you explicitly click **Insert link** on a suggestion.

= Will it work on large sites? =

Yes. Scanning runs in configurable batches and uses optimized WP_Query arguments to keep memory usage low.

= Does it send data anywhere? =

No. There is no tracking, telemetry or external API. Everything runs on your server.

== Screenshots ==

1. Dashboard with link coverage score, summary cards and distribution chart.
2. Link suggestions table with relevance scores and one-click insertion.
3. Orphan pages list with suggested parent pages.
4. Detailed reports and settings screen.

== Changelog ==

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.0 =
Initial release.
