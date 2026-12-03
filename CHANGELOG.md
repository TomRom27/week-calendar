# Changelog

## 1.1.1 – 2026-12-03

- Never shows "+1 więcej": one event over the limit is listed instead; the link appears only from two events over the limit (with the default limit 3: up to 4 events listed, from 5 on 3 events plus "+N więcej").

## 1.1.0 – 2026-11-26

- Today's events listed under the week strip: time range and title, linked to the post, sorted by start.
- Up to 3 events by default (block setting 1–10); with more, a "+N więcej" link to the target page for that day.
- "Brak zaplanowanych wydarzeń." when there are none, or the list can be hidden (block setting).
- Lists are rendered for the whole week and switched on the client, so they stay correct with full-page caching.
- Shortcode attributes `events`, `limit`, `hide_empty`.
- A second copy of the plugin in another folder no longer causes a fatal error on activation.

## 1.0.2 – 2026-11-15

- Added `Update URI` header so WordPress never offers an update from an unrelated wordpress.org plugin with the same slug.
- The version number is now defined only in the plugin header.

## 1.0.1 – 2026-11-15

- Target address accepts a page ID (`27704`, `page_id=27704`), a query string or a site-relative path, and is resolved against the site address.

## 1.0.0 – 2026-11-15

- Initial release: "Kalendarium" block and `[week_calendar]` shortcode showing the current week with per-day counts of Pie Calendar events.
