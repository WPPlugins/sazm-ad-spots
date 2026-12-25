=== SazM Ad Spots ===
Contributors: sazmwsid
Donate link: https://sazm.in/
Tags: ads, ad manager, advertising, banner ads, ad rotation
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.0.5
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Banner ad manager for sites that sell their own ad space. Weighted ad rotation that works with page caching, schedules and an Ad Manager login.

== Description ==

SazM Ad Spots is a small, fast banner manager for sites that sell ad space directly.

* **Spots**: define each place an ad can appear, with its size and a preview picture.
* **Banners**: image with link, HTML banner (images, links and basic text; scripts, iframes and embeds are removed), text link, or destination only (for popunder scripts).
* **Weights**: several banners can share a spot; each shows in proportion to its weight. The list shows each banner's share.
* **On/off, paid, start and end dates**, plus a private note per banner.
* **Ad Manager role**: a login that only sees Ad Spots. No posts, pages, plugins, settings or media library. Banner images upload from the banner screen itself.
* **Works with full-page caching and CDNs**: when a spot has several banners, the pick happens in the visitor's browser, so cached pages still rotate.
* **Fits its column**: images scale down to the space they are given.
* **Advertising page**: `[sazm_ad_rate_card]` lists your spots with size, location and preview, for an "Advertise with us" page.
* **Import from AdRotate**: groups become spots and active ads become banners. After switching AdRotate off, existing `adrotate_group()`, `adrotate_ad()` and `[adrotate]` calls in your theme keep working.

The plugin does not track visitors. Remote images you add are loaded from their provider, who may log the visit. Review their terms and privacy policies before publishing.

Purge cached pages after changing banners and at schedule boundaries. Rotation chooses from the banners present when the page was generated.

The importer copies active ads linked to groups. Check dates and asset URLs before switching over. Ads that rely on a script or iframe are not supported and lose that code on import. AdRotate schedules and statistics are not migrated. Repeating the import preserves manual edits to existing banners and spots.

= Showing a spot =

* Shortcode: `[sazm_ad_spot spot="header"]`
* Widget: "Ad Spot (SazM)"
* Theme: `<?php do_action( 'sazm_ad_spot', 'header' ); ?>`

= Destination-only banners =

Spots holding destination-only banners are published to scripts as `window.sazmAdDestinations = { "spot-slug": [ { "url": "...", "weight": 5 } ] }`.

= Developers =

Filters: `sazm_adspots_ads`, `sazm_adspots_ad_html`, `sazm_adspots_html`, `sazm_adspots_empty`. Function: `sazm_adspots_render( $spot )`, `sazm_adspots_destinations( $spot )`.

== Installation ==

1. Upload and activate.
2. Ad Spots → Spots: add your spots (name, size, where it appears).
3. Ad Spots → Add banner.
4. Place spots with the shortcode, widget or theme hook.
5. Optional: Users → Add New, role "Ad Manager", for whoever sells your ad space.

== Frequently Asked Questions ==

= Do banners still rotate when my site uses page caching or a CDN? =

Yes. When a spot has several banners, the pick happens in the visitor's browser, so cached pages still rotate. Purge cached pages after you change a banner and when a start or end date passes.

= Can I let someone manage the ads without giving them access to the rest of my site? =

Yes. Create a user with the Ad Manager role. That login only sees Ad Spots: no posts, pages, plugins, settings or media library.

= How do I make an "Advertise with us" page? =

Add the shortcode `[sazm_ad_rate_card]` to any page. It lists your ad spots with size, location and preview, so advertisers can see what is available. When someone books a spot, add their banner with start and end dates and mark it as paid.

= Can the Ad Manager paste ad network code? =

No. The plugin does not accept scripts, iframes or embeds from anyone. Editing banner HTML or importing ads requires both `sazm_ads_unfiltered` and WordPress `unfiltered_html`. Use a trusted administrator for this work. Multisite requires a super admin. DISALLOW_UNFILTERED_HTML blocks code edits and imports.

= Does it count impressions or clicks? =

No. It keeps pages fast and stores no visitor data. Use your ad network's or affiliate program's reports.

== Screenshots ==

1. All banners on one screen, with each banner's share of its spot.
2. Editing a banner: image, link, weight, dates and a private note.
3. Spots, with the shortcode to place each one.
4. An "Advertise with us" page made with `[sazm_ad_rate_card]`.
5. Banners on an article page.

== Changelog ==

= 1.0.5 =
* HTML banners accept images, links and basic text only. Iframes, embeds and ad network slots are no longer allowed.

= 1.0.0 =
* First release.
