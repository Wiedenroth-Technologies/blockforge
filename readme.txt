=== Wiedenroth Technologies BlockForge ===
Contributors: wiedenroth
Tags: blocks, gutenberg, accessibility, accordion, downloads
Requires at least: 6.5
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.6.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Author: Wiedenroth Technologies GmbH
Author URI: https://wiedenroth.tech

Institutionstaugliche Gutenberg-Blöcke als Ergänzung zum WordPress-Core.

== Description ==

BlockForge ersetzt keine Core-Blöcke. Absatz, Überschrift, Spalten, Bild, Buttons, Gruppe und Galerie bleiben vollständig nutzbar.

Das Plugin ergänzt wiederkehrende Komponenten für institutionelle Websites:

* CTA-Banner
* Ansprechpartner
* Barrierefreies Akkordeon
* Downloads-Liste
* Kennzahlen

Die Plugin-Seite zeigt unter **Bausteine**, **WordPress-Bausteine**, **Inhalte** und **Bilder** die Einstellungen. Administratoren können Blöcke ein- und ausschalten, inhaltliche Qualität (Dateilinks, Alternativtexte, Strukturdaten, Stand/Gültigkeit, Tabellen) steuern und mitgelieferte WordPress-Bausteine ausblenden.

Für Kundenprojekte kann in der `wp-config.php` die Light-Ansicht aktiviert werden:

`define( 'BLOCKFORGE_LIGHT', true );`

Dann bleiben nur Infokarten sichtbar, ohne Schalter. Ist das BlockForge-Akkordeon aktiv, wird der Baustein „Details“ automatisch ausgeblendet. Deaktivierte Bausteine erscheinen nicht im Editor; vorhandene Inhalte bleiben erhalten.

Bilder werden automatisch optimiert: Uploads werden auf eine maximale Kantenlänge verkleinert und komprimiert. Im Frontend liefert BlockForge sie in der passenden Breite und – sofern der Browser es unterstützt – als AVIF oder WebP aus (vergleichbar mit der Image-Optimierung in Next.js). SVG und animierte GIFs bleiben unverändert.

Zusätzlich verbessert BlockForge Inhalte auf der ganzen Website: Dateilinks mit Typ und Größe, Ansage externer Links und neuer Tabs, Hinweise auf fehlende Alternativtexte im Editor, strukturierte Daten für Organisation/FAQ/Personen, Prüfdatum und „gültig bis“ sowie seitlich scrollbar Tabellen auf dem Handy.

Das Theme muss keine Templates oder Skripte liefern. Die BlockForge-Blöcke sind wie Core-Blöcke registriert (`block.json`, native Supports). Gestaltet wird über `theme.json` (`styles.blocks.wt/cta-banner`) oder die globalen Styles im Editor — derselbe Weg wie bei Absatz, Button oder Gruppe.

== Installation ==

1. Ordner `BlockForge` nach `wp-content/plugins/` kopieren.
2. Im Plugin-Ordner `npm install` und `npm run build` ausführen.
3. Plugin unter „Plugins“ aktivieren.
4. Unter „BlockForge“ die Bausteine, WordPress-Bausteine, Inhalte und Bilder konfigurieren.
5. Optional in `wp-config.php`: `define( 'BLOCKFORGE_LIGHT', true );` für die reine Infoseite.

== Frequently Asked Questions ==

= Verschwinden Inhalte, wenn ich einen Block ausschalte? =

Nein. Der Block bleibt im Frontend erhalten, solange das Markup im Beitrag steht. Im Editor wird er als nicht verfügbar angezeigt, bis der Block wieder aktiviert wird.

= Ist das ein Ersatz für den Details-Block? =

Solange das BlockForge-Akkordeon aktiv ist, wird der Core-Block „Details“ automatisch ausgeblendet.

= Wie gestaltet das Theme die Blöcke? =

Wie Core-Blöcke: in der `theme.json` unter `styles.blocks` den Namen setzen, zum Beispiel `wt/cta-banner` oder `core/button`. Farbe, Abstand, Typografie und Rahmen erscheinen auch in der Seitenleiste. Eine Kopiervorlage liegt unter `assets/css/theme-overrides.example.css`.

= Werden Originaldateien überschrieben? =

Beim Upload wird die gespeicherte Datei verkleinert und komprimiert, wenn sie größer als die eingestellte Kantenlänge ist oder sich ohne Qualitätsverlust verkleinern lässt. Die Auslieferung erzeugt zusätzlich zwischengespeicherte Varianten (WebP/AVIF), das Original in der Mediathek bleibt als JPEG/PNG/WebP-Quelle erhalten.

== Changelog ==

= 1.6.2 =
* Platzierungen: klickbare Spalten-Sortierung, Standard in der Seitenleiste, kein Fokusrahmen beim Anklicken.

= 1.6.1 =
* Platzierungen: Flagge per durchsuchbarer Länderliste, Eintragsspalte linksbündig.

= 1.6.0 =
* Neuer Block „Platzierungen“ für ESC-Ratings und andere Ranglisten.

= 1.5.0 =
* Akkordeon nutzt die WordPress-Interactivity-API und Script Modules.
* Getestet mit WordPress 7.1.

= 1.4.1 =
* WordPress-Bausteine listen Gutenberg-Variationen wie Zeile/Stapel/Raster, Datums- und Titel-Varianten.

= 1.4.0 =
* WordPress-Bausteine listen Theme-Blöcke und alle Gutenberg-Einbettungen.
* Bausteine ohne Design in der theme.json sind standardmäßig ausgeblendet.

= 1.3.0 =
* Inhaltliche Infrastruktur: Dateilinks, externe Links, Alt-Text-Hinweise, Strukturdaten, Stand/Gültigkeit, mobile Tabellen.

= 1.2.0 =
* Admin immer mit Tabs: Bausteine, WordPress-Bausteine, Bilder.
* Light-Ansicht nur noch über `BLOCKFORGE_LIGHT` in der wp-config.php.

= 1.1.0 =
* Bildoptimierung: Uploads komprimieren und im Frontend in passender Größe plus WebP/AVIF ausliefern.

= 1.0.0 =
* Erste Version mit fünf Blöcken und PluginBase-Admin.
* Gutenberg-native Registrierung: block.json, theme.json, globale Styles.
