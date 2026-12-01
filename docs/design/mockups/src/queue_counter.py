from common import *
SVC = {s[0]:s for s in SERVICES}
def dot(k): return f'<span class="h-2 w-2 shrink-0 rounded-full" style="background:{SVC[k][7]}"></span>'
def prio(label): return f'<span class="inline-flex items-center gap-1 whitespace-nowrap rounded-md bg-amber-50 px-1.5 py-0.5 text-[11px] font-semibold text-amber-800 ring-1 ring-inset ring-amber-200">Priority · {label}</span>'

waiting = [
 ('MED-016','MED','PWD','9:24 AM','20 min','Waiting',''),
 ('BUR-004','BUR','Senior citizen','9:31 AM','13 min','Waiting',''),
 ('MED-017','MED','','9:26 AM','18 min','Waiting',''),
 ('MED-012','MED','','9:02 AM','42 min','Skipped','No-show at 9:30 AM · can be recalled'),
 ('MED-018','MED','','9:29 AM','15 min','Waiting',''),
 ('MED-021','MED','','9:33 AM','11 min','Transferred','From Counter 2 · Financial'),
 ('BUR-005','BUR','','9:36 AM','8 min','Waiting',''),
 ('MED-019','MED','','9:38 AM','6 min','Waiting',''),
 ('MED-020','MED','','9:41 AM','3 min','Waiting',''),
]
rows = ''
for i,(t,k,p,iss,w,st,note) in enumerate(waiting):
    rows += f'''<tr class="border-t border-zinc-100 hover:bg-zinc-50/70">
  <td class="py-3 pl-5 pr-2 text-xs text-zinc-400 tnum">{i+1}</td>
  <td class="px-3 py-3"><div class="flex items-center gap-2"><span class="text-[15px] font-semibold tracking-tight text-zinc-950 tnum">{t}</span>{prio(p) if p else ''}</div></td>
  <td class="px-3 py-3"><span class="flex items-center gap-2 text-zinc-700">{dot(k)}{SVC[k][1]}</span></td>
  <td class="px-3 py-3 text-right tnum"><p class="font-medium {"text-red-700" if int(w.split()[0])>=30 else "text-zinc-900"}">{w}</p><p class="mt-0.5 text-[11.5px] text-zinc-500">since {iss}</p></td>
  <td class="px-3 py-3">{pill(st)}{f'<p class="mt-1 max-w-[220px] whitespace-normal text-[11.5px] leading-4 text-zinc-500">{note}</p>' if note else ''}</td>
  <td class="py-3 pl-3 pr-5 text-right"><button class="btn btn-outline btn-sm" aria-label="Call {t} now">{ic('volume','h-3.5 w-3.5')}{'Recall' if st=='Skipped' else 'Call'}</button></td>
</tr>'''
mrows = ''.join(f'''<li class="flex items-center gap-3 border-t border-zinc-100 px-4 py-3">
  <span class="w-5 text-xs text-zinc-400 tnum">{i+1}</span>
  <div class="min-w-0 flex-1"><div class="flex items-center gap-2"><span class="text-[15px] font-semibold text-zinc-950 tnum">{t}</span>{prio(p) if p else ''}</div><p class="mt-0.5 flex items-center gap-1.5 text-xs text-zinc-500">{dot(k)}{SVC[k][1].split()[0]} · {w}</p></div>
  {pill(st)}
</li>''' for i,(t,k,p,iss,w,st,note) in enumerate(waiting))

recent = [('MED-013','Done','9:38 AM','8 min'),('BUR-003','Done','9:29 AM','11 min'),('MED-011','Done','9:20 AM','6 min'),('MED-012','Skipped','9:30 AM','—'),('FIN-006','Transferred','9:12 AM','→ C2')]
rec = ''.join(f'<li class="flex items-center justify-between gap-3 border-t border-zinc-100 py-2.5 text-[13px] first:border-t-0"><span class="whitespace-nowrap font-semibold text-zinc-900 tnum">{t}</span><span class="ml-auto whitespace-nowrap text-xs text-zinc-500 tnum">{tm} · {d}</span>{pill(s)}</li>' for t,s,tm,d in recent)

def stat(label, val, sub, icon):
    return f'<div class="card p-4"><p class="flex items-center gap-2 text-[13px] font-medium text-zinc-500">{ic(icon,"h-4 w-4 text-zinc-400")}{label}</p><p class="mt-2 text-2xl font-semibold tracking-tight text-zinc-950 tnum">{val}</p><p class="mt-1 text-xs text-zinc-500">{sub}</p></div>'
stats = stat('Served today','23','Since 8:00 AM','checkc') + stat('Waiting','9','For Medical and Burial','users') + stat('Avg. wait','16 min','Target under 20 min','clock') + stat('Avg. service','7 min','Last 10 tickets','ticket')

actions = f'''<label class="relative"><span class="sr-only">Counter</span><select class="field !h-9 !w-auto !pl-3 !pr-9 text-[13px] font-medium" aria-label="Counter"><option selected>Counter 3 · Medical, Burial</option><option>Counter 1 · Medical</option><option>Counter 2 · Medical, Financial</option><option>Counter 4 · Educational</option><option>Counter 5 · Inquiry & Follow-up</option></select></label>
<button class="btn btn-outline">{ic('pause')}<span class="hidden sm:inline">Pause counter</span></button>'''

current = f'''<section class="card overflow-hidden" aria-labelledby="cur-h">
  <div class="flex flex-wrap items-center gap-2 border-b border-zinc-100 px-5 py-3.5"><h2 id="cur-h" class="text-sm font-semibold text-zinc-900">Current ticket</h2>{pill('Serving')}<span class="ml-auto flex items-center gap-1.5 text-xs font-medium text-emerald-700"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Counter open</span></div>
  <div class="grid gap-6 p-5 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
    <div>
      <div class="flex flex-wrap items-center gap-2">{prio('Senior citizen')}<span class="flex items-center gap-1.5 text-[13px] text-zinc-600">{dot('MED')}Medical Assistance</span></div>
      <p class="mt-3 text-[64px] font-bold leading-none tracking-tight text-zinc-950 tnum sm:text-[80px]">MED-015</p>
      <dl class="mt-4 grid grid-cols-3 gap-4 text-[13px] sm:max-w-md">
        <div><dt class="text-xs text-zinc-500">Issued</dt><dd class="mt-0.5 font-medium text-zinc-900 tnum">9:21 AM</dd></div>
        <div><dt class="text-xs text-zinc-500">Waited</dt><dd class="mt-0.5 font-medium text-zinc-900 tnum">19 min</dd></div>
        <div><dt class="text-xs text-zinc-500">Serving for</dt><dd class="mt-0.5 font-semibold text-zinc-900 tnum" role="timer">04:12</dd></div>
      </dl>
    </div>
    <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-4 md:w-[260px]">
      <p class="text-[13px] font-semibold text-zinc-900">Needs an intake?</p>
      <p class="mt-1 text-xs text-zinc-500">Opens a new intake linked to MED-015. The client’s details are entered there, not here.</p>
      <a href="intake-wizard.html" class="mt-3 inline-flex items-center gap-1.5 text-[13px] font-semibold text-zinc-900 underline-offset-2 hover:underline">{ic('fileuser','h-4 w-4')}Start intake{ic('arrowr','h-3.5 w-3.5')}</a>
    </div>
  </div>
  <div class="grid grid-cols-2 gap-2 border-t border-zinc-100 bg-zinc-50/60 px-5 py-4 sm:flex sm:flex-wrap sm:items-center">
    <button class="btn btn-primary col-span-2 !h-11 !px-5 !text-[14px]">{ic('volume')}Call next<kbd class="ml-1 rounded bg-white/15 px-1.5 text-[10.5px] font-medium">N</kbd></button>
    <button class="btn btn-outline !h-11">{ic('checkc')}Complete</button>
    <button class="btn btn-outline !h-11">{ic('refresh')}Recall</button>
    <button class="btn btn-outline !h-11">{ic('skip')}Skip <span class="hidden text-zinc-500 sm:inline">(no-show)</span></button>
    <button class="btn btn-outline !h-11" aria-haspopup="dialog">{ic('transfer')}Transfer{ic('down','h-3.5 w-3.5 text-zinc-400')}</button>
    <p class="ml-auto hidden text-xs text-zinc-500 xl:block">Call next completes MED-015 and calls the next ticket.</p>
  </div>
</section>'''

html = head('Counter') + f'''
<body class="bg-[#F4F4F5] text-zinc-900">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-[60] btn btn-outline">Skip to content</a>
{sidebar('Counter')}
<div class="lg:pl-60">
{topbar('Counter 3','Serving Medical Assistance and Burial Assistance. Only ticket numbers are shown on public screens.', actions, crumbs=['Queuing','Counter'])}
<main id="main" class="space-y-5 px-4 pb-10 pt-3 lg:px-8">
  <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_340px]">
    <div class="space-y-5">
      {current}
      <section class="card overflow-hidden" aria-labelledby="wl-h">
        <div class="flex flex-wrap items-center gap-3 px-5 py-4"><div><h2 id="wl-h" class="text-sm font-semibold text-zinc-900">Waiting list</h2><p class="mt-0.5 text-xs text-zinc-500">Priority first, then by time issued · Medical and Burial</p></div>
          <div class="ml-auto flex items-center gap-1 rounded-lg bg-zinc-100 p-1 text-xs font-medium" role="group" aria-label="Filter by service"><button class="h-7 rounded-md bg-white px-2.5 text-zinc-950 shadow-sm ring-1 ring-zinc-200" aria-pressed="true">All 9</button><button class="h-7 rounded-md px-2.5 text-zinc-500">Medical 7</button><button class="h-7 rounded-md px-2.5 text-zinc-500">Burial 2</button></div></div>
        <div class="hidden overflow-x-auto md:block"><table class="w-full whitespace-nowrap text-[13px]">
          <thead class="bg-zinc-50/80 text-left text-[11px] uppercase tracking-wide text-zinc-500"><tr><th class="py-2.5 pl-5 pr-2 font-medium">#</th><th class="px-3 py-2.5 font-medium">Ticket</th><th class="px-3 py-2.5 font-medium">Service</th><th class="px-3 py-2.5 text-right font-medium">Waiting</th><th class="px-3 py-2.5 font-medium">Status</th><th class="py-2.5 pl-3 pr-5"><span class="sr-only">Actions</span></th></tr></thead>
          <tbody>{rows}</tbody></table></div>
        <ul class="md:hidden">{mrows}</ul>
      </section>
    </div>
    <aside class="space-y-5">
      <section aria-label="Today’s stats" class="grid grid-cols-2 gap-3">{stats}</section>
      <section class="card p-5"><div class="flex items-center justify-between"><h2 class="text-sm font-semibold text-zinc-900">Recent at this counter</h2><a href="#" class="text-xs font-medium text-zinc-500 hover:text-zinc-900">History</a></div><ul class="mt-3">{rec}</ul></section>
      <section class="card p-5 text-[13px]"><h2 class="flex items-center gap-2 font-semibold text-zinc-900">{ic('kbd','h-4 w-4 text-zinc-500')}Shortcuts</h2>
        <dl class="mt-3 grid grid-cols-2 gap-y-2 text-xs text-zinc-600"><dt>Call next</dt><dd class="text-right"><kbd class="rounded border border-zinc-200 bg-zinc-50 px-1.5">N</kbd></dd><dt>Recall</dt><dd class="text-right"><kbd class="rounded border border-zinc-200 bg-zinc-50 px-1.5">R</kbd></dd><dt>Complete</dt><dd class="text-right"><kbd class="rounded border border-zinc-200 bg-zinc-50 px-1.5">C</kbd></dd><dt>Skip (no-show)</dt><dd class="text-right"><kbd class="rounded border border-zinc-200 bg-zinc-50 px-1.5">S</kbd></dd></dl></section>
    </aside>
  </div>
</main>
</div>
{SCRIPT_DRAWER}
</body></html>'''
import re
html = re.sub(r'\b(MED|BUR|EDU|FIN|INQ)-(\d{3})', r'\1&#8209;\2', html)
open('../queue-counter.html','w').write(html)
