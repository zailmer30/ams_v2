from common import *
import re
def toggle(on, label, disabled=False):
    return f'<button type="button" role="switch" aria-checked="{"true" if on else "false"}" aria-label="{label}" {"disabled" if disabled else ""} class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition {"bg-zinc-900" if on else "bg-zinc-200"} {"opacity-50" if disabled else ""}"><span class="inline-block h-4 w-4 rounded-full bg-white shadow transition {"translate-x-[18px]" if on else "translate-x-0.5"}"></span></button>'


def tabs(active):
    items=[('services','Services','6','queue-services.html'),('counters','Counters','5','#'),('announcements','Announcements',None,'#'),('display','TV display',None,'?tab=display')]
    out='<div class="flex gap-6 overflow-x-auto border-b border-zinc-200 px-4" role="tablist">'
    for k,n,cnt,href in items:
        on = k==active
        badge = f'<span class="rounded-md {"bg-zinc-900 text-white" if on else "bg-zinc-100 text-zinc-600"} px-1.5 py-0.5 text-[11px]">{cnt}</span>' if cnt else ''
        out += f'<a href="{href}" role="tab" aria-selected="{"true" if on else "false"}" class="relative flex h-10 items-center gap-2 whitespace-nowrap px-1 text-[13px] font-medium {"text-zinc-950 after:absolute after:inset-x-0 after:-bottom-px after:h-0.5 after:rounded-full after:bg-zinc-950" if on else "text-zinc-500 hover:text-zinc-800"}">{n}{badge}</a>'
    return out+'</div>'

rows=''
for i,(k,n,p,icon,d,w,est,col,cn) in enumerate(SERVICES):
    sel = k=='FIN'
    chips=''.join(f'<span class="rounded-md border border-zinc-200 bg-white px-1.5 py-0.5 text-[11.5px] font-medium text-zinc-700 tnum">C{c}</span>' for c in cn)
    prio = k!='INQ'
    rows += f'''<tr class="border-t border-zinc-100 {"bg-zinc-50" if sel else "hover:bg-zinc-50/70"}">
  <td class="w-10 py-3 pl-3 pr-0"><button class="grid h-8 w-6 cursor-grab place-items-center rounded text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700" aria-label="Reorder {n}. Use arrow keys to move." aria-roledescription="sortable">{ic('grip','h-4 w-4')}</button></td>
  <td class="py-3 pl-1 pr-3"><div class="flex items-center gap-3"><span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-white" style="background:{col}">{ic(icon,'h-4 w-4')}</span><div class="min-w-0"><p class="font-medium text-zinc-900">{n}</p><p class="mt-0.5 text-xs text-zinc-500 tnum">{w} waiting now</p></div></div></td>
  <td class="px-3 py-3"><span class="rounded-md bg-zinc-100 px-1.5 py-0.5 font-mono text-[12px] font-semibold text-zinc-700">{p}</span></td>
  <td class="px-3 py-3"><div class="flex flex-wrap gap-1">{chips}</div></td>
  <td class="px-3 py-3">{toggle(prio, 'Priority lane for '+n)}</td>
  <td class="px-3 py-3">{toggle(True, n+' active')}</td>
  <td class="py-3 pl-2 pr-4 text-right"><button class="btn btn-ghost h-8 w-8 !p-0 text-zinc-500" aria-label="Edit {n}">{ic('pencil','h-[15px] w-[15px]')}</button></td>
</tr>'''
rows += f'''<tr class="border-t border-zinc-100 opacity-60"><td class="w-10 py-3 pl-3"><span class="grid h-8 w-6 place-items-center text-zinc-300">{ic('grip','h-4 w-4')}</span></td>  <td class="px-3 py-3"><div class="flex items-center gap-3"><span class="grid h-8 w-8 place-items-center rounded-lg bg-zinc-300 text-white">{ic('heart','h-4 w-4')}</span><div><p class="font-medium text-zinc-900">Calamity Relief</p><p class="mt-0.5 text-xs text-zinc-500">Inactive · hidden on kiosk</p></div></div></td>
  <td class="px-3 py-3"><span class="rounded-md bg-zinc-100 px-1.5 py-0.5 font-mono text-[12px] font-semibold text-zinc-700">CAL</span></td><td class="px-3 py-3 text-xs text-zinc-400">None</td>
  <td class="px-3 py-3">{toggle(True,'Priority lane for Calamity Relief')}</td><td class="px-3 py-3">{toggle(False,'Calamity Relief active')}</td><td class="py-3 pl-2 pr-4 text-right"><button class="btn btn-ghost h-8 w-8 !p-0 text-zinc-500" aria-label="Edit Calamity Relief">{ic('pencil','h-[15px] w-[15px]')}</button></td></tr>'''

swatches = ''.join(f'<button class="grid h-8 w-8 place-items-center rounded-full ring-offset-2 {"ring-2 ring-zinc-900" if c=="#EA580C" else ""}" style="background:{c}" aria-label="Colour {c}" aria-pressed="{"true" if c=="#EA580C" else "false"}">{ic("check","h-4 w-4 text-white") if c=="#EA580C" else ""}</button>' for c in ['#2563EB','#7C3AED','#0D9488','#EA580C','#DB2777','#64748B'])
ctrs = ''.join(f'<label class="flex h-10 items-center gap-2 rounded-lg border px-3 text-[13px] {"border-zinc-900 bg-zinc-50 font-medium text-zinc-900" if c in (2,) else "border-zinc-200 text-zinc-700"}"><input type="checkbox" {"checked" if c==2 else ""} class="h-4 w-4 accent-zinc-900">Counter {c}</label>' for c in range(1,6))

drawer = f'''<aside role="region" aria-labelledby="ed-h" class="card flex flex-col overflow-hidden xl:sticky xl:top-6">
  <div class="flex items-start gap-3 border-b border-zinc-100 px-6 py-5">
    <span class="grid h-10 w-10 place-items-center rounded-xl text-white" style="background:#EA580C">{ic('wallet','h-5 w-5')}</span>
    <div class="flex-1"><h2 id="ed-h" class="text-base font-semibold text-zinc-950">Edit service</h2><p class="mt-0.5 text-xs text-zinc-500">Financial Assistance · changes apply to new tickets</p></div>
    <button class="btn btn-ghost h-8 w-8 !p-0 text-zinc-500" aria-label="Close">{ic('x')}</button>
  </div>
  <div class="space-y-5 px-6 py-5">
    <div role="alert" class="flex items-start gap-2.5 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 text-[13px] text-red-800">{ic('alert','h-4 w-4 mt-0.5')}<p>Fix 1 field before saving.</p></div>
    <div class="grid grid-cols-[minmax(0,1fr)_120px] gap-4">
      <div><label for="sn" class="mb-1.5 block text-[13px] font-medium text-zinc-800">Service name<span class="text-red-600">*</span></label><input id="sn" class="field" value="Financial Assistance"></div>
      <div><label for="sp" class="mb-1.5 block text-[13px] font-medium text-zinc-800">Prefix<span class="text-red-600">*</span></label><input id="sp" class="field is-focus font-mono uppercase tracking-wide" value="MED" maxlength="3" aria-invalid="true" aria-describedby="sp-err"></div>
    </div>
    <p id="sp-err" class="-mt-3 flex items-start gap-1 text-xs font-medium text-red-600">{ic('alert','h-3.5 w-3.5 mt-px')}MED is already used by Medical Assistance. Use 2–4 letters that no other service uses, e.g. FIN.</p>
    <div><label for="sfil" class="mb-1.5 block text-[13px] font-medium text-zinc-800">Filipino name <span class="text-[11px] font-normal text-zinc-400">Shown on the kiosk when Filipino is selected</span></label><input id="sfil" class="field" value="Tulong Pinansyal"></div>
    <div><label for="sd" class="mb-1.5 flex items-baseline text-[13px] font-medium text-zinc-800">Kiosk description<span class="ml-auto text-[11px] font-normal text-zinc-400 tnum">42 / 60</span></label><input id="sd" class="field" value="Emergency cash aid for families in crisis"></div>
    <fieldset><legend class="mb-2 text-[13px] font-medium text-zinc-800">Colour</legend><div class="flex gap-2.5">{swatches}</div></fieldset>
    <fieldset><legend class="mb-2 text-[13px] font-medium text-zinc-800">Counters that serve it<span class="text-red-600">*</span></legend><div class="grid grid-cols-3 gap-2">{ctrs}</div></fieldset>
    <div class="grid grid-cols-2 gap-4">
      <div><label for="st" class="mb-1.5 block text-[13px] font-medium text-zinc-800">Avg. service time</label><div class="relative"><input id="st" class="field !pr-12 tnum" value="9"><span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-[13px] text-zinc-500">min</span></div><p class="mt-1.5 text-xs text-zinc-500">Used for kiosk wait estimates.</p></div>
      <div><label for="cap" class="mb-1.5 block text-[13px] font-medium text-zinc-800">Daily ticket limit <span class="text-[11px] font-normal text-zinc-400">Optional</span></label><input id="cap" class="field tnum" placeholder="No limit"></div>
    </div>
    <div class="divide-y divide-zinc-100 rounded-xl border border-zinc-200">
      <div class="flex items-center gap-3 px-4 py-3"><div class="flex-1"><p class="text-[13px] font-medium text-zinc-900">Allow priority lane</p><p class="text-xs text-zinc-500">Senior citizens, PWD and pregnant clients go first.</p></div>{toggle(True,'Allow priority lane')}</div>
      <div class="flex items-center gap-3 px-4 py-3"><div class="flex-1"><p class="text-[13px] font-medium text-zinc-900">Active</p><p class="text-xs text-zinc-500">Shown on the kiosk and accepting tickets.</p></div>{toggle(True,'Active')}</div>
    </div>
    <p class="flex items-start gap-2 text-xs text-zinc-500">{ic('refresh','h-3.5 w-3.5 mt-px')}Numbers restart at 001 every day at 12:00 AM. Today’s FIN tickets keep their numbers if you change the prefix.</p>
  </div>
  <div class="flex items-center gap-2 border-t border-zinc-100 px-6 py-4">
    <button class="btn btn-ghost !text-red-600 hover:!bg-red-50">{ic('trash','h-4 w-4')}Deactivate</button>
    <div class="ml-auto flex gap-2"><button class="btn btn-outline">Cancel</button><button class="btn btn-primary">Save service</button></div>
  </div>
</aside>'''

links = [('Office playlist','playlist','youtube.com/playlist?list=PLdsw-PSWO-office','8 videos · 54 min',None),
         ('Health tips: Keeping your home safe from dengue','video','youtu.be/dsw-dengue-tips','7:40',None),
         ('How to apply for AICS assistance','video','youtu.be/dsw-aics-howto','5:12',None),
         ('Pasko sa Davao del Sur 2026','video','youtu.be/dsw-pasko-2026','3:58',None)]
lrows = ''.join(f"""<li class="flex items-center gap-3 border-t border-zinc-100 px-4 py-3 first:border-t-0 {'bg-zinc-50' if i==0 else ''}">
  <button class="grid h-8 w-6 cursor-grab place-items-center rounded text-zinc-400 hover:bg-zinc-100" aria-label="Reorder {t}">{ic('grip','h-4 w-4')}</button>
  <span class="grid h-10 w-14 shrink-0 place-items-center rounded-md bg-zinc-900 text-white/80">{ic('film','h-4 w-4') if k=='playlist' else ic('play','h-4 w-4')}</span>
  <div class="min-w-0 flex-1"><div class="flex items-center gap-2"><p class="truncate text-[13px] font-medium text-zinc-900">{t}</p><span class="shrink-0 rounded border border-zinc-200 px-1.5 text-[10.5px] font-semibold uppercase text-zinc-500">{k}</span>{'<span class="shrink-0 text-[11px] font-medium text-emerald-700">● Now playing</span>' if i==0 else ''}</div>
    <p class="mt-0.5 truncate font-mono text-[11.5px] text-zinc-500">{u} <span class="font-sans text-zinc-400">· {d}</span></p></div>
  <button class="btn btn-ghost h-8 w-8 !p-0 text-zinc-500 hover:!text-red-600" aria-label="Remove {t}">{ic('x')}</button>
</li>""" for i,(t,k,u,d,_) in enumerate(links))
def setrow(title, desc, on, extra=''):
    return f'<div class="flex items-center gap-4 px-5 py-4"><div class="flex-1"><p class="text-[13px] font-medium text-zinc-900">{title}</p><p class="mt-0.5 text-xs text-zinc-500">{desc}</p>{extra}</div>{toggle(on,title)}</div>'
tvs = ''.join(f'<li class="flex items-center gap-2 text-[13px]"><span class="h-2 w-2 rounded-full {c}"></span><span class="font-medium text-zinc-800">{n}</span><span class="text-xs text-zinc-500">{st}</span></li>' for n,st,c in [('Lobby TV','Online · updated 9:43 AM','bg-emerald-500'),('Waiting area TV','Online · updated 9:43 AM','bg-emerald-500'),('Training room TV','Offline since 8:15 AM','bg-zinc-400')])
display_main = f"""<main id="main-display" data-tab="display" hidden style="display:none" class="space-y-5 px-4 pb-10 pt-3 lg:px-8">
  <section class="card overflow-hidden">{tabs('display')}
    <div class="flex flex-wrap items-center gap-x-4 gap-y-2 bg-zinc-50/60 px-4 py-3 text-xs text-zinc-600">{ic('monitor','h-4 w-4 text-zinc-500')}<span><b class="font-semibold text-zinc-900">Changes go to the TVs live.</b> No reload needed on the TVs.</span><ul class="flex flex-wrap gap-x-5 gap-y-1 md:ml-auto">{tvs}</ul></div>
  </section>
  <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_420px]">
    <div class="space-y-5">
      <section class="card overflow-hidden" aria-labelledby="yt-h">
        <div class="flex items-center gap-3 border-b border-zinc-100 px-5 py-4"><div><h2 id="yt-h" class="text-sm font-semibold text-zinc-900">YouTube videos and playlists</h2><p class="mt-0.5 text-xs text-zinc-500">Played in this order on the big video area. Drag to reorder.</p></div><span class="ml-auto text-xs text-zinc-500 tnum">4 items</span></div>
        <ul>{lrows}</ul>
        <div class="border-t border-zinc-100 px-5 py-4">
          <label for="yt" class="mb-1.5 block text-[13px] font-medium text-zinc-800">Add a video or playlist</label>
          <div class="flex gap-2"><div class="relative flex-1"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400">{ic('link')}</span><input id="yt" class="field !pl-9" value="https://vimeo.com/812345" aria-invalid="true" aria-describedby="yt-err"></div><button class="btn btn-outline !h-10">{ic('plus')}Add</button></div>
          <p id="yt-err" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">{ic('alert','h-3.5 w-3.5')}Only YouTube links work here, e.g. youtube.com/watch?v=… or youtube.com/playlist?list=…</p>
        </div>
        <div class="divide-y divide-zinc-100 border-t border-zinc-100">{setrow('Loop','Start again from the first item after the last one.',True)}{setrow('Shuffle','Play items in random order instead of the list order.',False)}</div>
      </section>
      <section class="card p-5" aria-labelledby="fb-h">
        <h2 id="fb-h" class="text-sm font-semibold text-zinc-900">Offline fallback video</h2><p class="mt-0.5 text-xs text-zinc-500">Plays automatically when YouTube or the internet is down. The queue keeps updating either way.</p>
        <div class="mt-4 flex items-center gap-4 rounded-xl border border-zinc-200 p-3">
          <span class="grid h-12 w-20 shrink-0 place-items-center rounded-lg text-white/80" style="background:linear-gradient(135deg,#7c2d12,#18181b)">{ic('film','h-5 w-5')}</span>
          <div class="min-w-0 flex-1"><p class="truncate font-mono text-[13px] font-medium text-zinc-900">pswo-welcome-loop.mp4</p><p class="mt-0.5 text-xs text-zinc-500 tnum">184 MB · 4:32 · uploaded Nov 20, 2026 · downloaded to each TV for offline play</p></div>
          <button class="btn btn-outline">{ic('export')}Replace</button>
        </div>
        <p class="mt-2 text-xs text-zinc-500">MP4, up to 500 MB.</p>
        <p class="mt-5 text-[13px] font-medium text-zinc-800">Copy on each TV</p>
        <ul class="mt-2 divide-y divide-zinc-100 rounded-xl border border-zinc-200 text-[13px]">
          <li class="flex items-center gap-3 px-4 py-3"><span class="grid h-7 w-7 place-items-center rounded-lg bg-zinc-100 text-zinc-500">{ic('monitor','h-4 w-4')}</span><span class="font-medium text-zinc-900">Lobby TV</span><span class="ml-auto inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2 py-0.5 text-[11.5px] font-medium text-emerald-800 ring-1 ring-inset ring-emerald-200"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>Synced 9:40 AM</span></li>
          <li class="flex items-center gap-3 px-4 py-3"><span class="grid h-7 w-7 place-items-center rounded-lg bg-zinc-100 text-zinc-500">{ic('monitor','h-4 w-4')}</span><span class="font-medium text-zinc-900">Waiting area TV</span>
            <div class="ml-auto flex items-center gap-3"><div class="h-1.5 w-28 overflow-hidden rounded-full bg-zinc-100" role="progressbar" aria-valuenow="62" aria-valuemin="0" aria-valuemax="100" aria-label="Waiting area TV download"><div class="h-full w-[62%] rounded-full bg-amber-500"></div></div><span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2 py-0.5 text-[11.5px] font-medium text-amber-800 ring-1 ring-inset ring-amber-200 tnum"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>Syncing 62%</span></div></li>
          <li class="flex items-center gap-3 px-4 py-3"><span class="grid h-7 w-7 place-items-center rounded-lg bg-zinc-100 text-zinc-500">{ic('monitor','h-4 w-4')}</span><span class="font-medium text-zinc-900">Training room TV</span><span class="text-xs text-zinc-500">Offline since 8:15 AM</span><span class="ml-auto inline-flex items-center gap-1.5 rounded-full bg-zinc-100 px-2 py-0.5 text-[11.5px] font-medium text-zinc-700 ring-1 ring-inset ring-zinc-200"><span class="h-1.5 w-1.5 rounded-full bg-zinc-400"></span>Not synced yet</span></li>
        </ul>
      </section>
    </div>
    <section class="card overflow-hidden xl:sticky xl:top-6" aria-labelledby="snd-h">
      <div class="border-b border-zinc-100 px-5 py-4"><h2 id="snd-h" class="text-sm font-semibold text-zinc-900">Sound during calls</h2><p class="mt-0.5 text-xs text-zinc-500">What the TVs do when a counter calls a number.</p></div>
      <div class="divide-y divide-zinc-100">
        {setrow('Mute video during calls','Video sound drops while a number is announced, then comes back.',True)}
        {setrow('Chime','Short chime before each call.',True)}
        {setrow('Voice announcement','Reads the number and counter aloud.',True, '<div class="mt-3 flex items-center gap-2"><label for="vl" class="text-xs text-zinc-600">Language</label><select id="vl" class="field !h-8 !w-[140px] !text-[13px]"><option>English</option><option>Filipino</option><option>English, then Filipino</option></select></div>')}
      </div>
      <div class="border-t border-zinc-100 bg-zinc-50/60 px-5 py-4">
        <p class="text-xs text-zinc-500">Sample</p><p class="mt-1 text-[13px] font-medium text-zinc-900">“Now calling MED&#8209;015, at Counter 3.”</p>
        <button class="btn btn-outline btn-sm mt-3">{ic('volume','h-3.5 w-3.5')}Test on Lobby TV</button>
      </div>
    </section>
  </div>
</main>"""

actions = f'<span data-tab="display" hidden style="display:none" class="contents"><a href="queue-display.html" class="btn btn-outline">{ic("monitor")}Open TV view</a><button class="btn btn-primary">{ic("check")}Save changes</button></span><span data-tab="services" class="contents"><a href="queue-kiosk.html" class="btn btn-outline">{ic("eye")}Preview kiosk</a><button class="btn btn-outline" title="Finish editing Financial Assistance first, or start a new one">{ic("plus")}New service</button></span>'
html = head('Queue services') + f'''
<body class="bg-[#F4F4F5] text-zinc-900">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-[60] btn btn-outline">Skip to content</a>
{sidebar('Services')}
<div class="lg:pl-60">
{topbar('Queue services','Services clients can pick at the kiosk. The order here is the order on the kiosk.', actions, crumbs=['Queuing','Services'])}
<main id="main" data-tab="services" class="grid items-start gap-5 px-4 pb-10 pt-3 lg:px-8 xl:grid-cols-[minmax(0,1fr)_440px]">
  <section class="card overflow-hidden">
    {tabs("services")}
    <div class="flex items-center gap-3 border-b border-zinc-100 bg-zinc-50/60 px-4 py-2.5 text-xs text-zinc-600">{ic('refresh','h-3.5 w-3.5 text-zinc-500')}<span>Numbers reset to <b class="font-semibold text-zinc-900">001</b> for each service at 12:00 AM daily.</span><span class="ml-auto whitespace-nowrap text-zinc-500">Drag to reorder</span></div>
    <div class="overflow-x-auto"><table class="w-full whitespace-nowrap text-[13px]">
      <thead class="text-left text-[11px] uppercase tracking-wide text-zinc-500"><tr><th class="w-10"><span class="sr-only">Order</span></th><th class="py-2.5 pl-1 pr-3 font-medium">Service</th><th class="px-3 py-2.5 font-medium">Prefix</th><th class="px-3 py-2.5 font-medium">Counters</th><th class="px-3 py-2.5 font-medium">Priority</th><th class="px-3 py-2.5 font-medium">Active</th><th class="pr-4"><span class="sr-only">Edit</span></th></tr></thead>
      <tbody>{rows}</tbody></table></div>
  </section>
  {drawer}
</main>
{display_main}
</div>
{SCRIPT_DRAWER}
<script>
if (new URLSearchParams(location.search).get('tab') === 'display') {{
  document.querySelectorAll('[data-tab]').forEach(el => {{ const show = el.dataset.tab === 'display'; el.hidden = !show; el.style.display = show ? '' : 'none'; }});
  const cr = document.querySelector('nav[aria-label=Breadcrumb] span:last-child'); if (cr) cr.textContent = 'TV display';
  document.title = 'TV display settings · AMS v2';
  const h = document.querySelector('h1'); h.textContent = 'TV display';
  h.nextElementSibling.textContent = 'What the waiting-area TVs play between calls, and how calls sound.';
}}
</script>
</body></html>'''
html = re.sub(r'\b(MED|BUR|EDU|FIN|INQ)-(\d{3})', r'\1&#8209;\2', html)
open('../queue-services.html','w').write(html)
