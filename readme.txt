=== Moto Storie Player ===
Contributors: brjhcxnnwqjevwc, motostorie
Tags: radio, live radio, audio player, streaming, motorcycle
Requires at least: 6.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Let your visitors listen to Moto Storie, the Italian live stream dedicated to motorcyclists: player, schedule and podcast episodes.

== Description ==

Moto Storie is an Italian live stream dedicated to motorcyclists. This plugin adds its player to your site. It is made by Moto Storie, the owner of the station.

**What you get**

* A block, "Moto Storie Player", with three layouts: card with cover, compact, button only.
* Two more blocks: "Moto Storie Schedule", with the next programs, and "Moto Storie Episodes", with the latest podcast episodes.
* A shortcode, `[motostorie_player]`, for the classic editor and page builders.
* An optional bar at the bottom of every page, which visitors can close.
* Title, artist and cover of the track on air, also on the lock screen of the phone, and the name of the program.
* Dark theme, light theme or the same as the visitor's device, and your own button color.
* A second server is tried automatically if the first one does not answer.
* Made to work with the keyboard and with screen readers.

**Light and respectful**

* The browser of the visitor contacts no server until Play is pressed.
* No cookies, no analytics, no advertising banners added by the plugin.
* No link to our website unless you turn it on or add the block of the episodes, where each title opens its podcast.
* Scripts and styles are loaded only on the pages that show the player.

No account or key is needed.

**Shortcode**

* `[motostorie_player]`
* `[motostorie_player layout="compact"]`
* `[motostorie_player layout="button"]`
* `[motostorie_player theme="light"]` (dark, light or auto)
* `[motostorie_schedule count="5"]` (from 1 to 20)
* `[motostorie_episodes count="5"]` (from 1 to 20)

== External services ==

This plugin plays a live stream, so it relies on the servers of Moto Storie, the same party that makes the plugin.

**What it is used for:** receiving the audio of the live stream, the title, artist and cover of the track on air, the schedule and the list of the podcast episodes.

**Player:** only after a visitor presses Play, and until the visitor stops the player. While the audio plays, the title is refreshed every 20 seconds and the schedule every 15 minutes. The browser contacts nothing when a page loads.

**Schedule and episodes blocks:** only if you add them, your server (not the visitor's browser) reads the list from `radiomotostorie.it` when the block is shown, on a page or in the editor, at most once every 15 minutes, and keeps a copy.

**Servers:**

* `radiomotostorie.it`: address of the audio for Chrome and Edge, schedule and podcast episodes ([documentation of the API](https://radiomotostorie.it/per-sviluppatori.html), in Italian).
* `it.radio.motostorie.blog`: audio.
* `radio.motostorie.blog`: audio when the first server does not answer, title and cover.

**What is sent:** no data is added by the plugin. As with any connection, the servers receive the visitor's IP address, the browser type and the address of the site. For the schedule and the episodes they receive the IP address of your server and the name and version of this plugin.

Service provided by Moto Storie: [terms of use](https://radiomotostorie.it/condizioni.html), [privacy policy](https://radiomotostorie.it/privacy.html).

== Source code ==

The plugin has no build step: its files are the source. It includes one library, hls.js 1.7.5 (Apache License 2.0), which plays the stream in Chrome and Edge: `assets/vendor/hls/hls.light.min.js`. Its source is at [github.com/video-dev/hls.js](https://github.com/video-dev/hls.js/tree/v1.7.5).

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

Developers can, with the `motostorie_player_station` filter: it changes the name, the website, the addresses of the stream (`streams` for MP3, `hls` for HLS) and the address of the AzuraCast "now playing" API. The schedule and the episodes are only those of Moto Storie.

== Screenshots ==

1. The player inside a post, with the bar at the bottom of the page.
2. The player on a phone.
3. The settings page, with a live preview.
4. The block in the editor.

== Changelog ==

= 1.1.0 =
* Chrome and Edge: the audio starts in a few seconds.
* New: the player shows the name of the program on air.
* New block and shortcode: the next programs of the schedule.
* New block and shortcode: the latest podcast episodes.
* The schedule and the episodes come from the public API of Moto Storie.

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.1.0 =
The audio starts sooner in Chrome and Edge. New blocks: schedule and podcast episodes.
