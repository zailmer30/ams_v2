# Shared building blocks for the AMS static mockups (generates standalone HTML files).
I = {
 'dashboard':'<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
 'fileuser':'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><circle cx="12" cy="13" r="2"/><path d="M8 19a4 4 0 0 1 8 0"/>',
 'reports':'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 18v-2M12 18v-4M16 18v-6"/>',
 'handshake':'<path d="M11 17l2 2a1 1 0 1 0 3-3"/><path d="m14 14 2.5 2.5a1 1 0 1 0 3-3l-3.88-3.88a3 3 0 0 0-4.24 0l-.88.88a1 1 0 1 1-3-3l2.81-2.81a5.79 5.79 0 0 1 7.06-.87l.47.28a2 2 0 0 0 1.42.25L21 4"/><path d="m21 3 1 11h-2"/><path d="M3 3 2 14l6.5 6.5a1 1 0 1 0 3-3"/><path d="M3 4h8"/>',
 'coins':'<path d="M11 15h2a2 2 0 1 0 0-4h-3c-.6 0-1.1.2-1.4.6L3 17"/><path d="m7 21 1.6-1.4c.3-.4.8-.6 1.4-.6h4c1.1 0 2.1-.4 2.8-1.2l4.6-4.4a2 2 0 0 0-2.75-2.91l-4.2 3.9"/><path d="m2 16 6 6"/><circle cx="16" cy="9" r="2.9"/><circle cx="6" cy="5" r="3"/>',
 'banknote':'<rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
 'landmark':'<path d="M3 22h18"/><path d="M6 18v-7"/><path d="M10 18v-7"/><path d="M14 18v-7"/><path d="M18 18v-7"/><path d="m12 2 8 5H4z"/>',
 'users':'<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
 'settings':'<path d="M20 7h-9"/><path d="M14 17H5"/><circle cx="17" cy="17" r="3"/><circle cx="7" cy="7" r="3"/>',
 'search':'<circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/>',
 'bell':'<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
 'plus':'<path d="M5 12h14M12 5v14"/>',
 'export':'<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/>',
 'down':'<path d="m6 9 6 6 6-6"/>','right':'<path d="m9 18 6-6-6-6"/>','left':'<path d="m15 18-6-6 6-6"/>',
 'more':'<circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/><circle cx="5" cy="12" r="1"/>',
 'up':'<path d="m22 7-8.5 8.5-5-5L2 17"/><path d="M16 7h6v6"/>','dn':'<path d="m22 17-8.5-8.5-5 5L2 7"/><path d="M16 17h6v-6"/>',
 'checkc':'<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>','check':'<path d="M20 6 9 17l-5-5"/>',
 'menu':'<path d="M4 6h16M4 12h16M4 18h16"/>','x':'<path d="M18 6 6 18M6 6l12 12"/>',
 'help':'<circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><path d="M12 17h.01"/>',
 'cal':'<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
 'filter':'<path d="M22 3H2l8 9.46V19l4 2v-8.54z"/>',
 'sort':'<path d="m21 16-4 4-4-4"/><path d="M17 20V4"/><path d="m3 8 4-4 4 4"/><path d="M7 4v16"/>',
 'arrowdown':'<path d="M12 5v14"/><path d="m19 12-7 7-7-7"/>',
 'pencil':'<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>',
 'filedown':'<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M12 18v-6"/><path d="m9 15 3 3 3-3"/>',
 'alert':'<circle cx="12" cy="12" r="10"/><path d="M12 8v4M12 16h.01"/>',
 'inbox':'<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
 'refresh':'<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
 'user':'<circle cx="12" cy="8" r="5"/><path d="M20 21a8 8 0 0 0-16 0"/>',
 'heart':'<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
 'clip':'<rect width="8" height="4" x="8" y="2" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M12 11h4M12 16h4M8 11h.01M8 16h.01"/>',
 'eye':'<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
 'shield':'<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
 'pin':'<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
 'phone':'<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92z"/>',
 'brief':'<rect width="20" height="14" x="2" y="7" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
 'kbd':'<rect width="20" height="16" x="2" y="4" rx="2"/><path d="M6 8h.01M10 8h.01M14 8h.01M18 8h.01M8 12h.01M12 12h.01M16 12h.01M7 16h10"/>',
 'columns':'<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M12 3v18"/>',
 'save':'<path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"/><path d="M7 3v4a1 1 0 0 0 1 1h7"/>',
 'arrowr':'<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>','arrowl':'<path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>',
 'trash':'<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
 'logout':'<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
 'ticket':'<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2M13 17v2M13 11v2"/>',
 'monitor':'<rect width="20" height="14" x="2" y="3" rx="2"/><path d="M8 21h8M12 17v4"/>',
 'grip':'<circle cx="9" cy="12" r="1"/><circle cx="9" cy="5" r="1"/><circle cx="9" cy="19" r="1"/><circle cx="15" cy="12" r="1"/><circle cx="15" cy="5" r="1"/><circle cx="15" cy="19" r="1"/>',
 'megaphone':'<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
 'medical':'<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/><path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"/>',
 'candle':'<path d="M12 2c1 2 2 3 2 4.5a2 2 0 0 1-4 0C10 5 11 4 12 2Z"/><rect width="6" height="12" x="9" y="10" rx="1"/><path d="M6 22h12"/>',
 'grad':'<path d="M21.42 10.92a1 1 0 0 0-.02-1.84L12.83 5.18a2 2 0 0 0-1.66 0L2.6 9.08a1 1 0 0 0 0 1.83l8.57 3.91a2 2 0 0 0 1.66 0z"/><path d="M22 10v6"/><path d="M6 12.5V16a6 3 0 0 0 12 0v-3.5"/>',
 'wallet':'<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
 'message':'<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
 'printer':'<path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
 'clock':'<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
 'volume':'<path d="M11 4.7a.7.7 0 0 0-1.2-.5L6.4 7.6A1.4 1.4 0 0 1 5.4 8H3a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h2.4a1.4 1.4 0 0 1 1 .4l3.4 3.4a.7.7 0 0 0 1.2-.5z"/><path d="M16 9a5 5 0 0 1 0 6"/><path d="M19.4 18.4a9 9 0 0 0 0-12.8"/>',
 'skip':'<path d="m5 4 10 8-10 8V4z"/><path d="M19 5v14"/>',
 'transfer':'<path d="M8 3 4 7l4 4"/><path d="M4 7h16"/><path d="m16 21 4-4-4-4"/><path d="M20 17H4"/>',
 'pwd':'<circle cx="16" cy="4" r="1"/><path d="m18 19 1-7-6 1"/><path d="m5 8 3-3 5.5 3-2.36 3.5"/><path d="M4.24 14.5a5 5 0 0 0 6.88 6"/><path d="M13.76 17.5a5 5 0 0 0-6.88-6"/>',
 'senior':'<circle cx="11" cy="4" r="2"/><path d="M9 21l1.5-7L8 12V8.5a1.5 1.5 0 0 1 3 0V11l3 2"/><path d="M16 12v9"/><path d="M14 12h2"/>',
 'baby':'<path d="M9 12h.01M15 12h.01"/><path d="M10 16c.5.3 1.2.5 2 .5s1.5-.2 2-.5"/><path d="M19 6.3a9 9 0 0 1 1.8 3.9 2 2 0 0 1 0 3.6 9 9 0 0 1-17.6 0 2 2 0 0 1 0-3.6A9 9 0 0 1 12 3c2 0 3.5 1.1 3.5 2.5s-.9 2.5-2 2.5c-.8 0-1.5-.4-1.5-1"/>',
 'globe':'<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
 'play':'<path d="M6 3 20 12 6 21Z"/>',
 'mute':'<path d="M11 4.7a.7.7 0 0 0-1.2-.5L6.4 7.6A1.4 1.4 0 0 1 5.4 8H3a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1h2.4a1.4 1.4 0 0 1 1 .4l3.4 3.4a.7.7 0 0 0 1.2-.5z"/><path d="m22 9-6 6M16 9l6 6"/>',
 'film':'<rect width="18" height="18" x="3" y="3" rx="2"/><path d="M7 3v18M3 7.5h4M3 12h18M3 16.5h4M17 3v18M17 7.5h4M17 16.5h4"/>',
 'link':'<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
 'wifioff':'<path d="M12 20h.01M8.5 16.43a5 5 0 0 1 7 0M2 8.82a15 15 0 0 1 4.17-2.65M10.66 5c4.01-.36 8.14.9 11.34 3.76M16.85 11.25a10 10 0 0 1 2.22 1.68M5 13a10 10 0 0 1 5.24-2.76M2 2l20 20"/>',
 'pause':'<rect x="6" y="4" width="4" height="16" rx="1"/><rect x="14" y="4" width="4" height="16" rx="1"/>',
}
def ic(name, cls='h-4 w-4'):
    return f'<svg class="{cls} shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{I[name]}</svg>'

LOGO = '<span class="grid h-8 w-8 place-items-center rounded-lg bg-zinc-950 text-white" aria-hidden="true"><svg viewBox="0 0 24 24" class="h-[18px] w-[18px]"><path fill="currentColor" d="M10.6 3.5h2.8L20 20.5h-3.3l-1.5-4.1H8.8l-1.5 4.1H4L10.6 3.5Zm-.8 10.2h4.4L12 7.6l-2.2 6.1Z"/></svg></span>'

def head(title, extra=''):
    return f'''<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{title} · AMS v2</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>
  tailwind.config = {{ theme: {{ extend: {{ fontFamily: {{ sans: ['Inter','ui-sans-serif','system-ui','sans-serif'] }} }} }} }};
  /* Primary colour switch: ?accent=blue (or set data-accent on <html>) */
  if (new URLSearchParams(location.search).get('accent') === 'blue') document.documentElement.dataset.accent = 'blue';
</script>
<style>
  /* ===== Design tokens ===== */
  :root {{
    --primary: #0A0A0A;          /* PRIMARY ACTION COLOUR: black (default) */
    --primary-hover: #262626;
    --primary-fg: #FFFFFF;
    --accent: #1F64E0;           /* single subtle accent: charts, active nav marker, focus */
    --accent-soft: rgba(31,100,224,.10);
    --ring: rgba(31,100,224,.45);
  }}
  html[data-accent="blue"] {{
    --primary: #1F64E0;          /* alternative under review: hrisV2 blue */
    --primary-hover: #1A55C0;
  }}
  html {{ -webkit-font-smoothing: antialiased; font-feature-settings: "cv11","ss01"; }}
  body {{ font-family: Inter, ui-sans-serif, system-ui, sans-serif; }}
  .tnum {{ font-variant-numeric: tabular-nums; }}
  .btn {{ display:inline-flex; align-items:center; justify-content:center; gap:.5rem; height:2.25rem; padding:0 .875rem; border-radius:.5rem; font-size:.8125rem; font-weight:500; white-space:nowrap; transition:background .15s, border-color .15s, box-shadow .15s; }}
  .btn-sm {{ height:2rem; padding:0 .625rem; font-size:.75rem; }}
  .btn-primary {{ background:var(--primary); color:var(--primary-fg); box-shadow:0 1px 2px rgba(0,0,0,.12), inset 0 1px 0 rgba(255,255,255,.08); }}
  .btn-primary:hover {{ background:var(--primary-hover); }}
  .btn-outline {{ background:#fff; color:#18181b; border:1px solid #e4e4e7; box-shadow:0 1px 2px rgba(0,0,0,.04); }}
  .btn-outline:hover {{ background:#fafafa; border-color:#d4d4d8; }}
  .btn-ghost {{ color:#3f3f46; }} .btn-ghost:hover {{ background:#f4f4f5; }}
  .btn[disabled] {{ opacity:.45; cursor:not-allowed; }}
  :focus-visible, .is-focus {{ outline:2px solid var(--accent); outline-offset:2px; }}
  .field {{ width:100%; height:2.5rem; border:1px solid #e4e4e7; background:#fff; border-radius:.5rem; padding:0 .75rem; font-size:.875rem; color:#18181b; box-shadow:0 1px 2px rgba(0,0,0,.03); }}
  .field::placeholder {{ color:#a1a1aa; }}
  .field:focus, .field.is-focus {{ outline:none; border-color:var(--accent); box-shadow:0 0 0 3px var(--accent-soft); }}
  .field[aria-invalid="true"] {{ border-color:#dc2626; box-shadow:0 0 0 3px rgba(220,38,38,.10); }}
  .field:disabled {{ background:#fafafa; color:#a1a1aa; }}
  select.field {{ appearance:none; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2371717a' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right .65rem center; background-size:1rem; padding-right:2.25rem; }}
  .card {{ background:#fff; border:1px solid #e7e7ea; border-radius:.875rem; box-shadow:0 1px 2px rgba(16,24,40,.03); }}
  .nav-link[aria-current="page"] {{ background:#f4f4f5; color:#09090b; font-weight:600; }}
  .nav-link[aria-current="page"] .nav-ic {{ color:var(--accent); }}
  .skeleton {{ background:linear-gradient(90deg,#ebebee 0%,#dedee3 50%,#ebebee 100%); background-size:200% 100%; border-radius:.375rem; animation:sh 1.4s ease-in-out infinite; }}
  @keyframes sh {{ 0%{{background-position:200% 0}} 100%{{background-position:-200% 0}} }}
  @media (prefers-reduced-motion: reduce) {{ .skeleton {{ animation:none; }} }}
  @media (min-width:1024px) {{ body:not(.no-shell) {{ background:linear-gradient(to right,#fff 0,#fff 239px,#e4e4e7 239px,#e4e4e7 240px,#F4F4F5 240px) !important; }} }}
  #drawer[data-open="true"] {{ transform:translateX(0); }}
  #scrim[data-open="true"] {{ opacity:1; pointer-events:auto; }}
  {extra}
</style>
</head>'''

def sidebar(active):
    groups = [
      ('Workspace', [('dashboard','Dashboard','dashboard.html',None),('fileuser','General Intakes','intakes-list.html','37'),('reports','Reports','#',None)]),
      ('Records', [('handshake','Assistances','#',None),('coins','Payees','#',None),('banknote','Fund Sources','#',None),('landmark','Municipalities','#',None)]),
      ('Queuing', [('ticket','Counter','queue-counter.html',None),('monitor','Queue display','queue-display.html',None),('clip','Services','queue-services.html',None)]),
      ('Administration', [('users','Users','#',None),('shield','Roles & Permissions','roles.html',None),('settings','Settings','#',None)]),
    ]
    out = []
    for g, items in groups:
        out.append(f'<p class="px-3 pb-1.5 pt-5 text-[11px] font-medium uppercase tracking-[.08em] text-zinc-400">{g}</p><ul class="space-y-0.5">')
        for icon, label, href, badge in items:
            cur = ' aria-current="page"' if label == active else ''
            b = f'<span class="ml-auto rounded-md bg-zinc-100 px-1.5 py-0.5 text-[11px] font-medium text-zinc-600 tnum" aria-label="{badge} awaiting review">{badge}</span>' if badge else ''
            out.append(f'<li><a href="{href}"{cur} class="nav-link flex h-9 items-center gap-3 rounded-lg px-3 text-[13px] text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900"><span class="nav-ic text-zinc-500">{ic(icon,"h-[18px] w-[18px]")}</span>{label}{b}</a></li>')
        out.append('</ul>')
    nav = ''.join(out)
    return f'''
<!-- Mobile top bar -->
<header class="sticky top-0 z-30 flex h-14 items-center gap-3 border-b border-zinc-200 bg-white/90 px-4 backdrop-blur lg:hidden">
  <button type="button" onclick="toggleDrawer(true)" class="btn btn-ghost h-9 w-9 !p-0" aria-label="Open navigation" aria-controls="drawer">{ic('menu','h-5 w-5')}</button>
  <a href="dashboard.html" class="flex items-center gap-2" aria-label="AMS v2 home">{LOGO}<span class="text-[15px] font-semibold tracking-tight">AMS <span class="text-zinc-400">v2</span></span></a>
  <div class="ml-auto flex items-center gap-1">
    <button class="btn btn-ghost h-9 w-9 !p-0" aria-label="Search">{ic('search','h-[18px] w-[18px]')}</button>
    <button class="btn btn-ghost relative h-9 w-9 !p-0" aria-label="Notifications, 3 unread">{ic('bell','h-[18px] w-[18px]')}<span class="absolute right-2 top-2 h-1.5 w-1.5 rounded-full bg-red-500"></span></button>
    <span class="ml-1 grid h-8 w-8 place-items-center rounded-full bg-zinc-900 text-[11px] font-semibold text-white" aria-hidden="true">MS</span>
  </div>
</header>
<div id="scrim" onclick="toggleDrawer(false)" class="pointer-events-none fixed inset-0 z-40 bg-zinc-950/30 opacity-0 transition-opacity lg:hidden"></div>
<!-- Sidebar (drawer on < lg) -->
<aside id="drawer" class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col border-r border-zinc-200 bg-white transition-transform lg:z-20 lg:w-60 lg:translate-x-0" aria-label="Primary">
  <div class="flex h-16 items-center gap-2.5 px-5">
    {LOGO}
    <div class="leading-tight"><p class="flex items-center gap-1.5 text-[15px] font-semibold tracking-tight text-zinc-950">AMS<span class="rounded border border-zinc-200 px-1 text-[10px] font-semibold leading-4 text-zinc-500">v2</span></p><p class="text-[11px] text-zinc-500">Assistance Management</p></div>
    <button type="button" onclick="toggleDrawer(false)" class="btn btn-ghost ml-auto h-8 w-8 !p-0 lg:hidden" aria-label="Close navigation">{ic('x')}</button>
  </div>
  <nav class="flex-1 overflow-y-auto px-3 pb-4">{nav}</nav>
  <div class="border-t border-zinc-100 px-3 py-3">
    <a href="#" class="nav-link flex h-9 items-center gap-3 rounded-lg px-3 text-[13px] text-zinc-600 hover:bg-zinc-50">{ic('help','h-[18px] w-[18px] text-zinc-500')}Help center</a>
    <div class="mt-2 flex items-center gap-3 rounded-xl border border-zinc-200 p-2.5">
      <span class="grid h-9 w-9 place-items-center rounded-full bg-zinc-900 text-xs font-semibold text-white" aria-hidden="true">MS</span>
      <div class="min-w-0 leading-tight"><p class="truncate text-[13px] font-medium text-zinc-900">Maria Santos</p><p class="truncate text-[11px] text-zinc-500">Social Welfare Officer</p></div>
      <button class="btn btn-ghost ml-auto h-8 w-8 !p-0" aria-label="Account menu">{ic('more')}</button>
    </div>
  </div>
</aside>'''

def topbar(title, subtitle, actions, crumbs=None):
    cr = ''
    if crumbs:
        parts = []
        for i, c in enumerate(crumbs):
            if i: parts.append(ic('right','h-3.5 w-3.5 text-zinc-300'))
            parts.append(f'<span class="{"text-zinc-900 font-medium" if i==len(crumbs)-1 else "text-zinc-500"}">{c}</span>')
        cr = f'<nav aria-label="Breadcrumb" class="mb-1.5 flex items-center gap-1.5 text-xs">{"".join(parts)}</nav>'
    return f'''
  <div class="hidden h-16 items-center gap-3 border-b border-zinc-200 bg-white px-8 lg:flex">
    <label class="relative w-[340px]"><span class="sr-only">Search</span>
      <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400">{ic('search')}</span>
      <input class="field !h-9 !pl-9 !pr-12 !bg-zinc-50 text-[13px]" placeholder="Search clients, control no., payees…">
      <kbd class="absolute right-2 top-1/2 -translate-y-1/2 rounded border border-zinc-200 bg-white px-1.5 py-0.5 text-[10px] font-medium text-zinc-500">Ctrl K</kbd>
    </label>
    <div class="ml-auto flex items-center gap-2">
      <span class="hidden items-center gap-1.5 text-xs text-emerald-700 xl:flex">{ic('checkc','h-3.5 w-3.5')}Synced 9:04 AM</span>
      <button class="btn btn-outline relative h-9 w-9 !p-0" aria-label="Notifications, 3 unread">{ic('bell')}<span class="absolute right-2 top-2 h-1.5 w-1.5 rounded-full bg-red-500"></span></button>
    </div>
  </div>
  <div class="flex flex-col gap-4 px-4 pb-2 pt-6 sm:flex-row sm:items-end sm:justify-between lg:px-8 lg:pt-7">
    <div>{cr}<h1 class="text-[22px] font-semibold tracking-tight text-zinc-950 lg:text-2xl">{title}</h1><p class="mt-1 text-[13px] text-zinc-500">{subtitle}</p></div>
    <div class="flex flex-nowrap items-center gap-2">{actions}</div>
  </div>'''

SCRIPT_DRAWER = '''<script>
function toggleDrawer(open){ document.getElementById('drawer').dataset.open = open; document.getElementById('scrim').dataset.open = open; }
if (new URLSearchParams(location.search).get('drawer') === 'open') toggleDrawer(true);
</script>'''

STATUS = {
 'Draft':'bg-zinc-100 text-zinc-700 ring-zinc-200 [&>i]:bg-zinc-400',
 'For review':'bg-amber-50 text-amber-800 ring-amber-200 [&>i]:bg-amber-500',
 'Approved':'bg-sky-50 text-sky-800 ring-sky-200 [&>i]:bg-sky-500',
 'Released':'bg-emerald-50 text-emerald-800 ring-emerald-200 [&>i]:bg-emerald-500',
 'Returned':'bg-red-50 text-red-700 ring-red-200 [&>i]:bg-red-500',
 'Waiting':'bg-zinc-100 text-zinc-700 ring-zinc-200 [&>i]:bg-zinc-400',
 'Called':'bg-amber-50 text-amber-800 ring-amber-200 [&>i]:bg-amber-500',
 'Serving':'bg-sky-50 text-sky-800 ring-sky-200 [&>i]:bg-sky-500',
 'Done':'bg-emerald-50 text-emerald-800 ring-emerald-200 [&>i]:bg-emerald-500',
 'Skipped':'bg-red-50 text-red-700 ring-red-200 [&>i]:bg-red-500',
 'Transferred':'bg-violet-50 text-violet-800 ring-violet-200 [&>i]:bg-violet-500',
}
SERVICES = [
 # key, name, prefix, icon, desc, waiting, est, color, counters
 ('MED','Medical Assistance','MED','medical','Hospital bills, medicines, laboratory and procedures',12,25,'#2563EB',[1,2,3]),
 ('BUR','Burial Assistance','BUR','candle','Funeral and burial expenses for a family member',3,10,'#7C3AED',[3]),
 ('EDU','Educational Assistance','EDU','grad','School fees and supplies for students',7,18,'#0D9488',[4]),
 ('FIN','Financial Assistance','FIN','wallet','Emergency cash aid for families in crisis',5,15,'#EA580C',[2]),
 ('INQ','Inquiry & Follow-up','INQ','message','Questions, requirements and status of a request',2,5,'#64748B',[5]),
]
def pill(s):
    return f'<span class="inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2 py-0.5 text-[11.5px] font-medium ring-1 ring-inset {STATUS[s]}"><i class="h-1.5 w-1.5 rounded-full"></i>{s}</span>'

def trend(v, good=True):
    if good:
        return f'<span class="inline-flex items-center gap-1 rounded-md bg-emerald-50 px-1.5 py-0.5 text-[11px] font-semibold text-emerald-700 tnum">{ic("up","h-3 w-3")}{v}</span>'
    return f'<span class="inline-flex items-center gap-1 rounded-md bg-red-50 px-1.5 py-0.5 text-[11px] font-semibold text-red-700 tnum">{ic("dn","h-3 w-3")}{v}</span>'

TYPE = {'GL':'Guarantee Letter','CA':'Cash Advance','Cheque':'Cheque'}
def tchip(t):
    return f'<span class="inline-flex items-center rounded-md border border-zinc-200 bg-white px-1.5 py-0.5 text-[11.5px] font-medium text-zinc-700" title="{TYPE[t]}">{TYPE[t]}</span>'

INTAKES = [
 ('2026-11-1284','Dela Cruz, Rosalinda M.','Matti','Digos City','Self','Medical','GL','15,000.00','For review','Nov 30, 2026','4:12 PM'),
 ('2026-11-1283','Mangubat, Ernesto P.','Astorga','Santa Cruz','Mangubat, Liza · Child','Hospital Bill','GL','25,000.00','Approved','Nov 30, 2026','3:47 PM'),
 ('2026-11-1282','Sumalinog, Jovelyn A.','Dolo','Bansalan','Self','Burial','CA','10,000.00','Released','Nov 30, 2026','2:05 PM'),
 ('2026-11-1281','Abellanosa, Ricardo T.','Tres de Mayo','Digos City','Abellanosa, Nena · Spouse','Medical','Cheque','8,500.00','Released','Nov 29, 2026','11:20 AM'),
 ('2026-11-1280','Labrador, Maricel D.','Poblacion','Hagonoy','Self','Educational','CA','3,000.00','Released','Nov 29, 2026','10:02 AM'),
 ('2026-11-1279','Tumanda, Arnel S.','Kapatagan','Digos City','Tumanda, Lito · Parent','Transportation','CA','2,500.00','Draft','Nov 29, 2026','9:15 AM'),
 ('2026-11-1278','Pacheco, Gemma L.','Poblacion','Kiblawan','Self','Food','CA','2,000.00','Returned','Nov 28, 2026','4:40 PM'),
 ('2026-11-1277','Villaruz, Dionisio B.','Sinawilan','Digos City','Self','Hospital Bill','GL','30,000.00','Approved','Nov 28, 2026','2:31 PM'),
 ('2026-11-1276','Ompad, Charisse V.','Poblacion','Matanao','Ompad, Kyle · Child','Medical','GL','12,000.00','Released','Nov 28, 2026','1:08 PM'),
 ('2026-11-1275','Bacalso, Teodoro R.','Zone I','Santa Cruz','Self','Burial','Cheque','15,000.00','Released','Nov 27, 2026','3:55 PM'),
 ('2026-11-1274','Gumapac, Lorna E.','Poblacion','Sulop','Self','Medical','GL','7,500.00','Released','Nov 27, 2026','10:44 AM'),
 ('2026-11-1273','Aldaba, Wilfredo C.','Poblacion','Malalag','Aldaba, Perla · Spouse','Medical','GL','20,000.00','For review','Nov 27, 2026','9:30 AM'),
]
def initials(name):
    last, rest = name.split(', ')
    return (rest[0] + last[0]).upper()

# ---------- Floating queue widget (optional overlay: ?queue=pill | ?queue=open, &cooldown=1) ----------
def _qw_prio(label):
    return f'<span class="inline-flex items-center whitespace-nowrap rounded-md bg-amber-50 px-1.5 py-0.5 text-[11px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">Priority · {label}</span>'
_RING = '<svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9" fill="none" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M12 3a9 9 0 0 1 9 9" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>'
def _qw_callbtn(cls=''):
    return (f'<button type="button" class="qw-call btn btn-primary {cls}" data-ready>{ic("volume")}Call next</button>'
            f'<button type="button" class="qw-cool btn {cls} hidden !bg-zinc-200 !text-zinc-600" disabled aria-busy="true">{_RING}Calling…<span class="text-[11px] font-normal text-zinc-500 tnum">2s</span></button>')
_NEXT3 = [('MED-016','Medical','PWD','20 min'),('BUR-004','Burial','Senior citizen','13 min'),('MED-017','Medical','','18 min')]
def _qw_next():
    return ''.join(f'<li class="flex items-center gap-2 py-1.5 text-[13px]"><span class="w-[68px] font-semibold text-zinc-900 tnum">{t.replace("-","&#8209;")}</span><span class="text-zinc-500">{s}</span>{_qw_prio(p) if p else ""}<span class="ml-auto text-xs text-zinc-500 tnum">{w}</span></li>' for t,s,p,w in _NEXT3)
def _qw_body():
    sb = lambda icon,l: f'<button type="button" class="btn btn-outline btn-sm !h-8 !gap-1 !px-1 !text-[12px]">{ic(icon,"h-3.5 w-3.5")}{l}</button>'
    return f'''<div class="px-4 pt-4">
    <div class="flex items-center gap-2">{_qw_prio('Senior citizen')}<span class="flex items-center gap-1.5 text-xs text-zinc-600"><span class="h-2 w-2 rounded-full" style="background:#2563EB"></span>Medical Assistance</span></div>
    <div class="mt-2 flex items-end justify-between"><p class="text-[44px] font-bold leading-none tracking-tight text-zinc-950 tnum">MED&#8209;015</p><p class="pb-1 text-right text-xs text-zinc-500">Serving for<br><b class="text-[15px] font-semibold text-zinc-900 tnum" role="timer">04:12</b></p></div>
  </div>
  <div class="space-y-2 px-4 pt-4">
    <div class="grid">{_qw_callbtn('w-full !h-11 !text-[14px]')}</div>
    <div class="grid grid-cols-4 gap-1.5">{sb('checkc','Complete')}{sb('refresh','Recall')}{sb('skip','Skip')}{sb('transfer','Transfer')}</div>
  </div>
  <div class="flex items-center justify-between px-4 pt-3 text-[13px]"><a href="intake-wizard.html" class="inline-flex items-center gap-1.5 font-semibold text-zinc-900 hover:underline">{ic('fileuser','h-4 w-4')}Start intake for MED&#8209;015</a></div>
  <div class="mx-4 mt-3 border-t border-zinc-100 pt-3"><p class="text-[11px] font-medium uppercase tracking-[.08em] text-zinc-400">Next in line · 9 waiting</p><ul class="mt-1">{_qw_next()}</ul></div>
  <div class="mt-3 flex items-center justify-between gap-2 border-t border-zinc-100 bg-zinc-50/70 px-4 py-2.5 text-[11.5px] text-zinc-500">
    <span class="qw-kbd flex items-center gap-1.5">{ic('kbd','h-3.5 w-3.5')}<span class="qw-kbd-on"><kbd class="rounded border border-zinc-200 bg-white px-1">N</kbd> next · <kbd class="rounded border border-zinc-200 bg-white px-1">R</kbd> recall · <kbd class="rounded border border-zinc-200 bg-white px-1">C</kbd> complete</span><span class="qw-kbd-off hidden font-medium text-zinc-700">Shortcuts off while you’re typing</span></span>
    <a href="queue-counter.html" class="inline-flex shrink-0 items-center gap-1 font-medium text-zinc-700 hover:text-zinc-950">Open counter page{ic('arrowr','h-3 w-3')}</a>
  </div>'''

QUEUE_WIDGET = f'''
<div id="qw" hidden aria-label="Queue widget, Counter 3">
  <!-- Desktop pill -->
  <div id="qw-pill" class="qw-d fixed right-6 z-40 hidden items-center gap-3 rounded-full border border-zinc-200 bg-white py-1.5 pl-2 pr-1.5 shadow-[0_8px_30px_rgba(0,0,0,.12)]" style="bottom:calc(var(--qw-bottom,0px) + 24px)" role="region" aria-label="Queue: Counter 3">
    <button type="button" class="grid h-8 w-8 place-items-center rounded-full bg-zinc-100 text-zinc-600" aria-label="Expand queue widget" aria-expanded="false">{ic('ticket','h-4 w-4')}</button>
    <p class="whitespace-nowrap text-[13px] text-zinc-600"><span class="font-medium text-zinc-900">Counter 3</span> · <span class="font-semibold text-zinc-950 tnum">MED&#8209;015</span> · <span class="tnum">9 waiting</span></p>
    <span class="flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-[11.5px] font-medium text-sky-800 ring-1 ring-inset ring-sky-200 tnum" role="timer" aria-label="Serving for 4 minutes 12 seconds"><span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>04:12</span>
    {_qw_callbtn('btn-sm !h-8 !rounded-full !px-3')}
  </div>
  <!-- Desktop expanded card -->
  <section id="qw-card" class="qw-d fixed right-6 z-40 hidden w-[360px] flex-col overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-[0_16px_50px_rgba(0,0,0,.16)]" style="bottom:calc(var(--qw-bottom,0px) + 24px)" role="dialog" aria-label="Queue: Counter 3">
    <div class="flex items-center gap-2 border-b border-zinc-100 px-3 py-2.5">
      <span class="grid h-7 w-5 cursor-grab place-items-center text-zinc-400" title="Drag to move" aria-hidden="true">{ic('grip','h-4 w-4')}</span>
      <div class="leading-tight"><p class="text-[13px] font-semibold text-zinc-900">Counter 3</p><p class="text-[11px] text-zinc-500">Medical, Burial</p></div>
      {pill('Serving')}
      <button type="button" class="btn btn-ghost ml-auto h-8 w-8 !p-0 text-zinc-500" aria-label="Minimize queue widget">{ic('down')}</button>
    </div>
    {_qw_body()}
  </section>
  <!-- Mobile bar -->
  <div id="qw-bar" class="qw-m fixed inset-x-0 z-30 hidden items-center gap-3 border-t border-zinc-200 bg-white px-4 py-2.5 shadow-[0_-6px_20px_rgba(0,0,0,.06)]" style="bottom:var(--qw-bottom,0px)" role="region" aria-label="Queue: Counter 3">
    <button type="button" class="flex min-w-0 flex-1 items-center gap-3 text-left" aria-label="Expand queue" aria-expanded="false">
      <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-zinc-100 text-zinc-600">{ic('ticket','h-4 w-4')}</span>
      <span class="min-w-0 leading-tight"><span class="block text-[15px] font-semibold text-zinc-950 tnum">MED&#8209;015 <span class="font-normal text-zinc-400">·</span> <span class="text-[13px] font-medium text-zinc-600">C3</span></span><span class="mt-0.5 block text-xs text-zinc-500 tnum">Serving 04:12 · 9 waiting</span></span>
      <span class="ml-auto text-zinc-400">{ic('down','h-4 w-4 rotate-180')}</span>
    </button>
    {_qw_callbtn('!h-10 !px-3.5')}
  </div>
  <!-- Mobile sheet -->
  <div id="qw-scrim" class="qw-m fixed inset-0 z-40 hidden bg-zinc-950/30"></div>
  <section id="qw-sheet" class="qw-m fixed inset-x-0 z-50 hidden flex-col overflow-hidden rounded-t-2xl border-t border-zinc-200 bg-white shadow-2xl" style="bottom:var(--qw-bottom,0px)" role="dialog" aria-label="Queue: Counter 3">
    <div class="flex justify-center pt-2"><span class="h-1 w-10 rounded-full bg-zinc-300"></span></div>
    <div class="flex items-center gap-2 px-4 pt-2"><p class="text-[13px] font-semibold text-zinc-900">Counter 3 <span class="font-normal text-zinc-500">· Medical, Burial</span></p>{pill('Serving')}<button type="button" class="btn btn-ghost ml-auto h-8 w-8 !p-0 text-zinc-500" aria-label="Collapse queue">{ic('down')}</button></div>
    {_qw_body()}
  </section>
</div>
<script>
(function(){{
  const q = new URLSearchParams(location.search), mode = q.get('queue');
  if (!mode || /queue-counter/.test(location.pathname)) return;
  const root = document.getElementById('qw'); root.hidden = false;
  const desk = matchMedia('(min-width:1024px)').matches;
  const show = id => {{ const e = document.getElementById(id); e.classList.remove('hidden'); e.classList.add('flex'); }};
  if (mode === 'open') {{ desk ? show('qw-card') : (show('qw-sheet'), show('qw-scrim')); }} else {{ desk ? show('qw-pill') : show('qw-bar'); }}
  // Never cover a page's sticky footer (wizard Save draft / Next, roles save bar)
  function place(){{
    const f = [...document.querySelectorAll('[data-sticky-footer]')].find(e => e.offsetParent !== null && getComputedStyle(e).display !== 'none');
    const h = f ? f.getBoundingClientRect().height : 0;
    root.style.setProperty('--qw-bottom', h + 'px');
    if (!h) document.body.style.paddingBottom = (desk ? 88 : 64) + 'px';
    if (!desk && f) f.style.marginBottom = '0';
  }}
  place(); addEventListener('resize', place);
  if (!desk && mode !== 'open') {{ const bar = document.getElementById('qw-bar'); const f = [...document.querySelectorAll('[data-sticky-footer]')].find(e => e.offsetParent !== null);
    if (f) {{ f.parentElement.style.paddingBottom = bar.offsetHeight + 'px'; f.style.bottom = '0'; }} }}
  // 2-second cooldown after Call next
  function cool(){{ document.querySelectorAll('.qw-call').forEach(b => b.classList.add('hidden')); document.querySelectorAll('.qw-cool').forEach(b => {{ b.classList.remove('hidden'); b.classList.add('inline-flex'); }}); }}
  if (q.get('cooldown') === '1') cool();
  document.querySelectorAll('.qw-call').forEach(b => b.addEventListener('click', () => {{ cool(); setTimeout(() => location.reload(), 2000); }}));
  // Shortcuts are off while typing in a field
  const typing = () => {{ const a = document.activeElement; return a && (/INPUT|TEXTAREA|SELECT/.test(a.tagName) || a.isContentEditable) || document.querySelector('.field.is-focus'); }};
  function kbdHint(){{ const t = !!typing(); document.querySelectorAll('.qw-kbd-on').forEach(e => e.classList.toggle('hidden', t)); document.querySelectorAll('.qw-kbd-off').forEach(e => e.classList.toggle('hidden', !t)); }}
  kbdHint(); document.addEventListener('focusin', kbdHint); document.addEventListener('focusout', () => setTimeout(kbdHint));
}})();
</script>'''
SCRIPT_DRAWER = SCRIPT_DRAWER + QUEUE_WIDGET
