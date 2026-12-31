=== Moto Storie Player ===
Contributors: brjhcxnnwqjevwc, motostorie
Tags: radio, live radio, audio player, streaming, motorcycle
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let your visitors listen to Moto Storie, the Italian live stream dedicated to motorcyclists: block, shortcode and optional bottom bar.

== Description ==

Moto Storie is an Italian live stream dedicated to motorcyclists. This plugin adds its player to your site. It is made by Moto Storie, the owner of the station.

**What you get**

* A block, "Moto Storie Player", with three layouts: card with cover, compact, button only.
* A shortcode, `[motostorie_player]`, for the classic editor and page builders.
* An optional bar at the bottom of every page, which visitors can close.
* Title, artist and cover of the track on air, also on the lock screen of the phone.
* Dark theme, light theme or the same as the visitor's device, and your own button color.
* A second server is tried automatically if the first one does not answer.
* Made to work with the keyboard and with screen readers.

**Light and respectful**

* No server is contacted until the visitor presses Play.
* No cookies, no analytics, no advertising banners added by the plugin.
* No link to our website unless you turn it on.
* Scripts and styles are loaded only on the pages that show the player.

No account or key is needed.

**Shortcode**

* `[motostorie_player]`
* `[motostorie_player layout="compact"]`
* `[motostorie_player layout="button"]`
* `[motostorie_player theme="light"]` (dark, light or auto)

== External services ==

This plugin plays a live stream, so it relies on the servers of Moto Storie, the same party that makes the plugin.

**What it is used for:** receiving the audio of the live stream, and the title, artist and cover of the track on air.

**When:** only after a visitor presses Play, and until the visitor stops the player. The title is refreshed every 20 seconds while the audio plays. Nothing is contacted when a page loads or from your dashboard.

**Servers:**

* `it.radio.motostorie.blog`: audio.
* `radio.motostorie.blog`: audio when the first server does not answer, title and cover.

**What is sent:** no data is added by the plugin. As with any connection, the servers receive the visitor's IP address, the browser type and the address of the site.

Service provided by Moto Storie: [terms of use](https://radiomotostorie.it/condizioni.html), [privacy policy](https://radiomotostorie.it/privacy.html).

== Installation ==

1. In your dashboard go to Plugins > Add New, search for "Moto Storie Player", install and activate it.
2. Add the "Moto Storie Player" block to a page, a post or a widget area, or paste `[motostorie_player]`.
3. To show the bar on every page, or to change theme and color, open Moto Storie in the dashboard menu.

== Frequently Asked Questions ==

= Is it free? =

Yes, both the plugin and the stream.

= Does the audio go on when the visitor opens another page? =

No. On most sites every click loads a new page, and the browser stops the audio of the previous one. The visitor can press Play again on the new page.

= Can the audio start by itself? =

No, and it is a choice: browsers block it, and visitors do not like it.

= Why is the volume slider missing on iPhone and iPad? =

There the volume can be changed only with the buttons of the device.

= Which data is stored in the browser? =

The volume chosen by the visitor (localStorage) and, until the browser tab is closed, the fact that the bar was closed (sessionStorage). They stay in the browser and are never sent.

= Can I play another station? =

Developers can, with the `motostorie_player_station` filter: it changes the name, the website, the addresses of the stream and the address of the AzuraCast "now playing" API.

== Screenshots ==

1. The player inside a post, with the bar at the bottom of the page.
2. The player on a phone.
3. The settings page, with a live preview.
4. The block in the editor.

== Changelog ==

= 1.0.0 =
* First release.
