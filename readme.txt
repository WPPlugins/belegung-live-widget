=== Pflegeplatz.care Widget ===
Contributors: belegunglive, afuerlinger
Tags: widget, shortcode, pflege, carehomes, belegung
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.0
Stable tag: 1.7.9
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

pflegeplatz.care Widget als Code-Snippet mit Domain-Check & AGB-Zustimmung.

== Description ==
Shortcode: [belegung_live_widget]

== External services ==

This plugin connects to an external service provided by **pflegeplatz.care / belegung.live**  
to display live care home availability data.

**External domain(s) used:**  
- https://api.pflegeplatz.care

When the widget loads, it sends the `data-base-url` value (the care home website URL)
to the API endpoint at api.pflegeplatz.care in order to fetch the current availability data
for that care home. No personal user data is transmitted.

**Service provider:** pflegeplatz.care / belegung.live  
**Terms of Service & Privacy Policy:**  
https://blog.pflegeplatz.care/nutzungsbedingungen-fuer-das-pflegeplatz-care-widget-belegung-live/

== Installation ==
1. Upload the ZIP in the WordPress admin under Plugins → Add New → Upload Plugin.
2. Activate the plugin and open "pflegeplatz.care Widget" in the admin menu.
3. Accept the terms and place the shortcode on the page where you want the widget to appear.

== Changelog ==
= 1.7.9 =
* Getestet mit WordPress 7.2.
* Domain-Check: www/ohne-www-Fallback greift jetzt auch, wenn die API mit HTTP-Fehler oder ohne Datensatz antwortet.
* API-Antworten ohne JSON-Objekt führen nicht mehr zu einem PHP-Fehler.
* Mehrere Shortcodes auf derselben Seite: nur das erste Widget wird ausgegeben (Admins erhalten einen Hinweis).
* Kleinere Code-Standards-Korrekturen (Plugin Check).
(2026-11-29)

= 1.7.8 =
* Neuer offizieller Shortcode: [pflegeplatz_care_widget] (alter [belegung_live_widget] bleibt kompatibel).
* Domain-Check verbessert: prüft jetzt www/ohne-www-Kombinationen wie im Online-Checker.
* Unterstützung für mehrere Häuser/Ketten via Shortcode-Attribut base_url.
* Texte und Mails auf pflegeplatz.care angepasst.
(2025-11-19)

= 1.7.7 =
* Prefixed all identifiers with 'belewi_' / 'BELEWI_' to avoid conflicts
* Switched to wp_enqueue_script() for the external widget JS
* Added external services disclosure (api.pflegeplatz.care) with ToS and Privacy Policy
* Readme contributors include 'afuerlinger' per review feedback
(2025-10-29)
