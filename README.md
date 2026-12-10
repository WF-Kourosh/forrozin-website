# Forrózin Freiburg website redesign

Entwurf für eine neue Website von https://forrozinfreiburg.de/, als echtes WordPress-Theme.

**Ansehen:** https://wf-kourosh.github.io/forrozin-website/
**Selbst ausprobieren (WordPress im Browser, nichts wird gespeichert):** Knopf "Selbst ausprobieren" oben auf der Seite.

Die Vorschau ist für Suchmaschinen gesperrt (noindex, robots.txt) und als "Entwurf" gekennzeichnet.

## Was die Vorschau zeigt

- **Datum simulieren** (Leiste oben): wie sich die Startseite über die Zeit von selbst ändert. Events erscheinen, stehen eine Zeit lang ganz oben, rutschen unter die Kurse und wandern danach ins Archiv.
- **Design-Notizen zeigen**: warum es welchen Abschnitt gibt, und was auf der jetzigen Seite auffiel.
- **Flyer**: die Flyer für Telegram/Instagram stehen neben dem Event und lassen sich groß ansehen und herunterladen.
- **Selbst ausprobieren**: öffnet ein temporäres WordPress (WordPress Playground) mit diesem Theme und den Demo-Inhalten. Dort kann man z. B. einen Kurstermin absagen oder ein Event anlegen und sieht die Startseite sofort reagieren.

## Wie es aufgebaut ist

- `plugin/forrozin-kurse/`: Plugin "Forrózin Kurse & Events", die Daten. Kursreihen (`fz_course`) und Sonder-Events (`fz_event`) mit eigenen Feldern in der Seitenleiste des Editors. Läuft mit jedem Theme, so dass Kurse und Events schon eingetragen werden können, solange noch das alte Theme aktiv ist, und beim Theme-Wechsel nichts verloren geht.
  - Events: "Ankündigen ab", "Ganz oben: wie viele Tage vorher?" (Standard 7) und optional weitere Zeiträume mit eigenem Text (z. B. eine Woche ab Ticketverkauf). Noch nicht angekündigte Events bleiben unsichtbar (Seite, Suche, Sitemap, REST, Vor/Zurück-Links), ebenso ihre hochgeladenen Bilder in der Medienliste. Die Bilddatei selbst ist aber unter ihrer direkten Adresse (/wp-content/uploads/…) erreichbar, wenn jemand sie kennt oder errät: Für ein echtes Geheimnis den Flyer erst zur Ankündigung hochladen.
  - Kurse → "Kursreihe & Flyer": Überschrift und Flyer der aktuellen Kursreihe.
- `theme/forrozin/`: WordPress-Block-Theme, das Aussehen. Die Startseite ordnet sich anhand der Daten aus dem Plugin selbst. Ohne Plugin zeigen die Kurs- und Event-Blöcke nichts an (und das Dashboard weist darauf hin), der Rest der Seite funktioniert.
  - Schriften selbst gehostet (DSGVO), keine externen Anfragen.
- `theme/forrozin/demo/`: Demo-Inhalte (Stand Dezember 2026, Texte und Flyer von der jetzigen Website).
- `tools/export.mjs`: startet WordPress lokal (WordPress Playground, ohne PHP/Docker), lädt alle Seiten und schreibt eine statische Kopie nach `dist/`.
- `.github/workflows/pages.yml`: baut und veröffentlicht die Vorschau bei jedem Push auf `main` und jede Nacht.
- `mockup/`: das erste klickbare HTML-Mockup.

## Vorschau neu bauen

Die Vorschau baut sich bei jedem Push auf `main` und jede Nacht neu. Von Hand: auf GitHub unter **Actions → Showcase auf GitHub Pages → Run workflow**, oder

```
gh workflow run pages.yml --ref main
```

## Lokal starten

```
npm ci
npm run dev       # WordPress auf http://127.0.0.1:9400 (nur von diesem Rechner aus), Login admin / password
npm test          # Datumslogik
npm run export    # statische Kopie nach dist/
npm run preview   # dist/ unter http://localhost:4173/forrozin-website/
```

Theme und Plugin können später direkt auf das echte WordPress (immerda) installiert werden; der Demo-Modus (Banner, noindex) ist dort aus. `npm run export` legt beide als Zip nach `dist/` (`forrozin-theme.zip`, `forrozin-kurse.zip`), zum Hochladen unter Design → Themes bzw. Plugins. Reihenfolge: zuerst das Plugin (Kurse und Events eintragen, Events bis zum Wechsel als Entwurf), dann das Theme. Beim Wechsel unter Einstellungen → Lesen eine statische Startseite und eine Beitragsseite "Neuigkeiten" einstellen: Das Theme ersetzt "/" durch seine eigene Startseite, die Beiträge brauchen dann eine eigene Seite (die Links "Neuigkeiten" folgen ihr).

## Notizen zur jetzigen Seite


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
