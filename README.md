# Week Calendar

A small WordPress plugin that adds a **"Kalendarium" block**: a one-row strip with the current week, where every day shows the number of [Pie Calendar](https://wordpress.org/plugins/pie-calendar/) events, with today's events listed below (time and title). Clicking a day opens a configured page (usually the page with the full calendar).

The user interface is in Polish; code, identifiers and query parameters are in English.

## Requirements

- WordPress 5.9+
- PHP 7.4+
- Pie Calendar (free version); events are ordinary posts with the "Show on Calendar" toggle enabled

## How it works

- Events are read directly from post meta written by Pie Calendar: `_piecal_is_event`, `_piecal_start_date`, `_piecal_end_date`. Only published posts of type `post` are considered. Recurring events (Pie Calendar Pro) are not supported.
- An event is counted on every day it spans, from its start day to its end day.
- Query results are cached in a transient and invalidated whenever a post or its Pie Calendar meta changes.
- Under the strip, up to N of today's events are listed with their time (`7:00–7:45`) and title, linking to the post; with at least two events over N, only N are listed and a "+N więcej" link leads to the target page for that day (one event over N is simply listed, so "+1 więcej" never appears). All-day events show no time.
- Lists for all seven days are rendered and hidden; `view.js` shows the one for the visitor's date and marks "today" in the strip, so both stay correct with full-page caching.
- With "pass date" enabled, day links get `?event_date=YYYY-MM-DD`. On the target page `goto-date.js` moves the Pie Calendar view to that date.

## Block settings

| Setting | Attribute | Default |
|---|---|---|
| Title | `title` | `Kalendarium` |
| Target page | `targetUrl` | empty (no links) |
| Pass clicked date | `passDate` | `true` |
| First day of week | `weekStartsOn` | `0` (Sunday), `1` = Monday |
| Event counter color | `accentColor` | inherits text color |
| Today background | `todayColor` | pale yellow |
| Show today's events | `showToday` | `true` |
| Max. events listed | `todayLimit` | `3` (1–10) |
| Hide the list when today has no events | `hideTodayIfEmpty` | `false` |

Text color, background, font size and spacing come from the theme and can be changed in the standard block panels.

The target page may be given as a full URL, a site-relative path (`/kalendarz/`), a query string (`?cat=3`) or a page ID (`27704`, `page_id=27704`).

## Shortcode

```
[week_calendar url="/kalendarz/" title="Kalendarium" week_start="0" pass_date="1" accent="#1e3a5f" today="#fff8e1" events="1" limit="3" hide_empty="0"]
```

## Installation

Download `week-calendar.zip` from the [Releases](https://github.com/TomRom27/week-calendar/releases) page and upload it in **Plugins → Add New → Upload Plugin**. Uploading a newer version replaces the installed one.

Do not use GitHub's "Download ZIP" button: that archive has a different folder name, so WordPress would install it as a separate plugin.

## Releasing

1. Bump `Version` in the header of `week-calendar.php` (the only place) and add an entry to `CHANGELOG.md`.
2. Commit, then tag: `git tag v1.1.2 && git push --tags`.
3. Build the package (files marked `export-ignore` in `.gitattributes` are left out):

   ```
   git archive --format=zip --prefix=week-calendar/ -o week-calendar.zip v1.1.2
   ```

4. Create a GitHub Release for the tag and attach `week-calendar.zip`.

## Files

| File | Purpose |
|---|---|
| `week-calendar.php` | Plugin header; loads `includes/core.php` |
| `includes/core.php` | Registration, event query, cache, rendering |
| `block.json` | Block metadata, attributes and supports |
| `editor.js` | Block settings in the editor (no build step) |
| `view.js` | Marks today's cell and shows today's event list on the client |
| `goto-date.js` | Moves Pie Calendar to the date from `event_date` |
| `style.css` | Styles for the front end and the editor |

## License

GPL-2.0-or-later, see [LICENSE](LICENSE).
