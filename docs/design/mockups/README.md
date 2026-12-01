# AMS v2 – static UI mockups
Open the HTML files in a browser (Tailwind and Chart.js load from CDN).

App screens (inside the shell): dashboard.html, intakes-list.html, intake-wizard.html (?step=review), roles.html (?role=super),
queue-counter.html, queue-services.html.
Public screens (no sidebar): queue-kiosk.html (?state=ticket), queue-display.html (?conn=reconnecting).

- Primary colour: CSS variable --primary in each file's <style> (black by default). Add ?accent=blue to any page for #1F64E0.
- Mobile drawer preview: ?drawer=open at < 1024px width.
- Kiosk and TV never show client names: ticket numbers, services and counters only.
- Sources are in src/*.py. Run them from src (cd src && python3 queue_kiosk.py); they write ../<page>.html.
  Shared tokens, icons, sidebar, statuses and the SERVICES sample list live in src/common.py.
- PNGs: src/shoot.py (full-page, 1440 / 390) and src/shoot_fixed.py (fixed 1920x1080 / 1080x1920), using the venv at ../.venv-pw.

## Floating queue widget (all app pages)
Optional overlay built into `src/common.py` (appended to `SCRIPT_DRAWER`, so every shell page gets it). Off unless `?queue=pill` (collapsed) or `?queue=open` (expanded); add `&cooldown=1` for the 2-second "Calling…" state after Call next. Hidden on the Counter page itself.
- It never covers a sticky footer: pages mark them with `data-sticky-footer` (wizard footer, roles save bar) and the widget sits above it (desktop: 24px gap; mobile: bar stacks directly above the footer).
- Keyboard hint (N / R / C) switches to "Shortcuts off while you're typing" when a field has focus.
- Renders: `png/queue-widget-collapsed.png` (dashboard 1440), `png/queue-widget-expanded.png` (wizard 1440), `png/queue-widget-cooldown.png` (wizard 1440), `png/queue-widget-mobile.png` and `png/queue-widget-mobile-sheet.png` (wizard 390x844 @2x).

## TV display settings – offline fallback sync
`png/queue-display-settings.png` (`queue-services.html?tab=display`): the Offline fallback video card lists each TV's local copy (Lobby TV · Synced 9:40 AM green, Waiting area TV · Syncing 62% amber with a progress bar, Training room TV · Not synced yet gray). File note reads "downloaded to each TV for offline play".
