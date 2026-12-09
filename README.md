# Forrózin Freiburg website redesign

Working folder for redesigning https://forrozinfreiburg.de/.

## Files

- `forrozin-homepage-mockup.html`: clickable homepage mockup (German). Open it in a browser, or view the published version: https://claude.ai/artifact/5nqBTe2uyREaCy9Z8RszoN
  - "Datum simulieren" in the top bar shows how the homepage changes over time: events appear, move above the classes, then retire on their own.
  - "Design-Notizen zeigen" explains why each section exists and lists problems found on the current site.
  - All dates live in one data block at the top of the `<script>` (`COURSES`, `SPECIALS`, `POSTS`, `ARCHIVE`). That mirrors how an events plugin would work in WordPress.

## What we know about the current site (checked Nov–Dec 2026)

- WordPress 7.1.5 with the stock **Twenty Thirteen** theme (unmodified: `style.css` identical to the official 4.7, no child theme, no custom CSS). Header image from July 2014.
- Hosted by **immerda.ch** (web server and mail). No public staging site found.
- Plugins seen: Podlove Podcasting, WP Statistics.
- Content issues found:
  - The schedule lives in several places (flyer images, Termine page, sidebar, course pages) and has drifted apart.
  - Thursday courses list **15.12.** as the last date, but that is a Tuesday (flyer and course pages).
  - The sidebar and Thursday page still describe Samba de Gafieira as a "Basic" course; since 15.11. it is an open Prática.
  - The Unisport page still shows summer semester 2026.

## Recommended direction

1. Stay on WordPress and move to a **block theme**: either Twenty Twenty-Five customized, or a custom theme built from this mockup.
2. Use an **events plugin** (or a custom "Kursreihe" content type) so each date is entered once. Events Manager (free) supports recurring dates.
3. Give special events an announce date, a promote date and an end date, so the homepage reorders and cleans up by itself (Block Visibility plugin, or custom theme logic).
4. Self-host fonts in the real theme (DSGVO).
5. Build and test on a local copy (LocalWP + Duplicator), check with WordPress's live theme preview, back up, then switch.
