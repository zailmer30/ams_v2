from common import *

tabs = [('All',"1,284"),('Draft','18'),('For review','37'),('Approved','52'),('Released',"1,171"),('Returned','6')]
tabhtml = ''.join(f'<button role="tab" aria-selected="{"true" if i==0 else "false"}" class="relative flex h-10 items-center gap-2 whitespace-nowrap px-1 text-[13px] font-medium {"text-zinc-950 after:absolute after:inset-x-0 after:-bottom-px after:h-0.5 after:rounded-full after:bg-zinc-950" if i==0 else "text-zinc-500 hover:text-zinc-800"}">{n}<span class="rounded-md {"bg-zinc-900 text-white" if i==0 else "bg-zinc-100 text-zinc-600"} px-1.5 py-0.5 text-[11px] tnum">{c}</span></button>' for i,(n,c) in enumerate(tabs))

def chip(label, value=None, active=False):
    if active:
        return f'<span class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-zinc-300 bg-zinc-50 pl-2.5 pr-1 text-[12.5px] text-zinc-700">{ic("cal","h-3.5 w-3.5 text-zinc-500")}<span class="text-zinc-500">{label}:</span><span class="font-medium text-zinc-900">{value}</span><button class="grid h-6 w-6 place-items-center rounded-md text-zinc-500 hover:bg-zinc-200" aria-label="Remove {label} filter">{ic("x","h-3.5 w-3.5")}</button></span>'
    return f'<button class="inline-flex h-8 items-center gap-1.5 rounded-lg border border-dashed border-zinc-300 bg-white px-2.5 text-[12.5px] font-medium text-zinc-600 hover:border-zinc-400 hover:text-zinc-900">{ic("plus","h-3.5 w-3.5")}{label}</button>'

chips = chip('Date','Nov 1 – 30, 2026',True) + chip('Intake type') + chip('Municipality') + chip('Assistance') + chip('Fund source') + chip('Encoded by')

def th(label, sort=None, right=False, cls=''):
    icon = ''
    if sort == 'desc': icon = ic('arrowdown','h-3.5 w-3.5 text-zinc-900')
    elif sort == 'yes': icon = f'<span class="opacity-40 group-hover:opacity-100">{ic("sort","h-3.5 w-3.5")}</span>'
    aria = ' aria-sort="descending"' if sort=='desc' else ''
    inner = f'<button class="group inline-flex items-center gap-1 {"flex-row-reverse" if right else ""} font-medium uppercase hover:text-zinc-900">{label}{icon}</button>' if sort else label
    return f'<th scope="col"{aria} class="px-2.5 py-2.5 font-medium {"text-right" if right else ""} {cls}">{inner}</th>'

def act(label, icon, c, tone=''):
    t = {'ok':'text-emerald-700 hover:!bg-emerald-50 hover:!border-emerald-200','bad':'text-red-700 hover:!bg-red-50 hover:!border-red-200'}.get(tone,'text-zinc-800')
    return f'<button class="btn btn-outline !h-7 !gap-1 !px-2 !text-xs {t}" aria-label="{label} {c}">{ic(icon,"h-3.5 w-3.5")}{label}</button>'
def iconbtn(label, icon, c):
    return f'<button class="btn btn-ghost h-7 w-7 !p-0 text-zinc-500" aria-label="{label} {c}" title="{label}">{ic(icon,"h-[15px] w-[15px]")}</button>'
def row_actions(s_, c):
    if s_=='For review': return act('Approve','check',c,'ok') + act('Return','arrowl',c,'bad')
    if s_=='Approved': return act('Release','banknote',c)
    if s_=='Draft': return act('Edit','pencil',c) + act('Submit','arrowr',c)
    if s_=='Returned': return '<span class="mr-1 inline-flex items-center gap-1 text-[11.5px] text-red-700" title="Remark: Valid ID is expired. Please attach a current ID.">' + ic('alert','h-3.5 w-3.5') + 'Remark</span>' + act('Edit','pencil',c)
    return iconbtn('View','eye',c) + iconbtn('Generate PDF','filedown',c)
rows = ''
for i,(c,n,b,m,ben,a,t,amt,s,dt,tm) in enumerate(INTAKES):
    sel = i in (1,7)
    rows += f'''<tr class="border-t border-zinc-100 {"bg-zinc-50" if sel else "hover:bg-zinc-50/70"}">
  <td class="w-10 py-2.5 pl-4 pr-1"><input type="checkbox" {"checked" if sel else ""} class="h-4 w-4 rounded border-zinc-300 accent-zinc-900" aria-label="Select {c}"></td>
  <td class="px-2.5 py-2.5 text-[12.5px] font-medium text-zinc-500 tnum"><a href="#" class="hover:text-zinc-900 hover:underline">{c}</a></td>
  <td class="px-2.5 py-2.5"><div class="flex items-center gap-2.5"><span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-zinc-100 text-[10.5px] font-semibold text-zinc-600" aria-hidden="true">{initials(n)}</span><div class="min-w-0 leading-tight"><p class="truncate font-medium text-zinc-900">{n}</p><p class="mt-0.5 truncate text-xs text-zinc-500">{b}, {m}</p></div></div></td>
  <td class="px-2.5 py-2.5 text-zinc-600">{'<span class="text-zinc-400">Same as client</span>' if ben=='Self' else '<p class="text-zinc-800">'+ben.split(' · ')[0]+'</p><p class="mt-0.5 text-xs text-zinc-500">'+ben.split(' · ')[1]+'</p>'}</td>
  <td class="px-2.5 py-2.5 text-zinc-600">{a}</td>
    <td class="px-2.5 py-2.5 text-right tnum"><p class="font-medium text-zinc-900">₱{amt}</p><p class="mt-0.5 text-xs text-zinc-500">{TYPE[t]}</p></td>
  <td class="px-2.5 py-2.5">{pill(s)}</td>
  <td class="px-2.5 py-2.5 text-zinc-600 tnum"><p>{dt.replace(", 2026","")}</p><p class="mt-0.5 text-xs text-zinc-400">{tm}</p></td>
  <td class="py-2.5 pl-1 pr-4"><div class="flex items-center justify-end gap-1">{row_actions(s,c)}
    <button class="btn btn-ghost h-7 w-7 !p-0 text-zinc-500" aria-label="More actions for {c}">{ic('more','h-[15px] w-[15px]')}</button></div></td>
</tr>'''

def skel_rows(k):
    return ''.join(f'''<div class="flex items-center gap-4 border-t border-zinc-100 px-4 py-3.5"><div class="skeleton h-4 w-4"></div><div class="skeleton h-3 w-24"></div><div class="flex items-center gap-2.5"><div class="skeleton h-7 w-7 !rounded-full"></div><div class="space-y-1.5"><div class="skeleton h-3 w-32"></div><div class="skeleton h-2.5 w-20"></div></div></div><div class="skeleton ml-auto h-3 w-16"></div><div class="skeleton h-5 w-16 !rounded-full"></div></div>''' for _ in range(k))

pages = ''.join(f'<button class="grid h-8 min-w-8 place-items-center rounded-lg px-2 text-[13px] font-medium tnum {"bg-zinc-900 text-white" if p=="1" else "text-zinc-600 hover:bg-zinc-100"}" {"aria-current=page" if p=="1" else ""}>{p}</button>' if p!='…' else '<span class="px-1 text-zinc-400">…</span>' for p in ['1','2','3','…','107'])

actions = f'''<button class="btn btn-outline">{ic('export')}Export</button>
<a href="intake-wizard.html" class="btn btn-primary">{ic('plus')}New intake</a>'''

html = head('General Intakes') + f'''
<body class="bg-[#F4F4F5] text-zinc-900">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-[60] btn btn-outline">Skip to content</a>
{sidebar('General Intakes')}
<div class="lg:pl-60">
{topbar('General Intakes','Every assistance request encoded by the office, newest first.', actions)}
<main id="main" class="space-y-5 px-4 pb-10 pt-3 lg:px-8">
  <section class="card overflow-hidden" aria-label="Intake records">
    <div class="flex gap-6 overflow-x-auto border-b border-zinc-200 px-4" role="tablist" aria-label="Filter by status">{tabhtml}</div>
    <div class="space-y-3 p-4">
      <div class="flex items-center gap-2">
        <label class="relative w-full sm:w-80"><span class="sr-only">Search intakes</span>
          <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400">{ic('search')}</span>
          <input class="field !h-9 !pl-9 !pr-9 text-[13px]" placeholder="Search name or control no.">
          <kbd class="absolute right-2 top-1/2 -translate-y-1/2 rounded border border-zinc-200 bg-zinc-50 px-1.5 text-[10px] font-medium text-zinc-500">/</kbd></label>
        <div class="ml-auto flex items-center gap-2"><button class="btn btn-outline btn-sm">{ic('columns','h-3.5 w-3.5')}<span class="hidden sm:inline">Columns</span></button><button class="btn btn-outline btn-sm">{ic('filter','h-3.5 w-3.5')}<span class="hidden sm:inline">Saved views</span></button></div>
      </div>
      <div class="flex flex-wrap items-center gap-2">{chips}<button class="ml-1 text-[12.5px] font-medium text-zinc-500 underline-offset-2 hover:text-zinc-900 hover:underline">Clear all</button><span class="ml-auto hidden text-xs text-zinc-500 md:inline">1,284 results</span></div>
    </div>
    <!-- Bulk selection bar -->
    <div class="flex items-center gap-3 border-y border-zinc-200 bg-zinc-50 px-4 py-2 text-[13px]" role="region" aria-live="polite" aria-label="Bulk actions">
      <span class="font-medium text-zinc-900">2 selected</span><span class="h-4 w-px bg-zinc-300"></span>
      <button class="btn btn-ghost btn-sm">{ic('filedown','h-3.5 w-3.5')}Generate PDFs</button>
      <button class="btn btn-ghost btn-sm">{ic('export','h-3.5 w-3.5')}Export selected</button>
      <span class="relative inline-flex">
        <button class="btn btn-ghost btn-sm !text-red-600" disabled aria-disabled="true" aria-describedby="del-tip" title="Only drafts can be deleted">{ic('trash','h-3.5 w-3.5')}Delete</button>
        <span id="del-tip" role="tooltip" class="pointer-events-none absolute bottom-full left-1/2 z-10 mb-2 -translate-x-1/2 whitespace-nowrap rounded-md bg-zinc-900 px-2 py-1 text-[11px] font-medium text-white shadow-lg">Only drafts can be deleted<span class="absolute left-1/2 top-full -ml-1 border-4 border-transparent border-t-zinc-900"></span></span>
      </span>
      <button class="ml-auto text-xs font-medium text-zinc-500 hover:text-zinc-900">Clear selection</button>
    </div>
    <div class="overflow-x-auto">
    <table class="w-full min-w-[1000px] whitespace-nowrap text-[13px]">
      <caption class="sr-only">General intakes, sorted by control number, descending</caption>
      <thead class="bg-white text-left text-[11px] uppercase tracking-wide text-zinc-500"><tr>
        <th class="w-10 py-2.5 pl-4 pr-1"><input type="checkbox" class="h-4 w-4 rounded border-zinc-300 accent-zinc-900" aria-label="Select all on this page"></th>
        {th('Control no.','desc')}{th('Client','yes')}{th('Beneficiary')}{th('Assistance','yes')}{th('Amount · Type','yes',True)}{th('Status')}{th('Encoded','yes')}<th class="py-2.5 pr-4 text-right font-medium">Actions</th>
      </tr></thead>
      <tbody>{rows}</tbody>
    </table></div>
    <div class="flex flex-col gap-3 border-t border-zinc-200 px-4 py-3 text-[13px] text-zinc-500 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex items-center gap-3"><span>Showing <b class="font-medium text-zinc-900 tnum">1–12</b> of <b class="font-medium text-zinc-900 tnum">1,284</b></span>
        <label class="flex items-center gap-2"><span>Rows</span><select class="field !h-8 !w-[72px] !text-[13px]"><option>12</option><option>25</option><option>50</option></select></label></div>
      <nav class="flex items-center gap-1" aria-label="Pagination"><button class="btn btn-outline btn-sm" disabled>{ic('left','h-3.5 w-3.5')}Prev</button>{pages}<button class="btn btn-outline btn-sm">Next{ic('right','h-3.5 w-3.5')}</button></nav>
    </div>
  </section>

  <section aria-labelledby="states-h">
    <div class="mb-3 flex items-baseline gap-3"><h2 id="states-h" class="text-sm font-semibold text-zinc-900">Table states</h2><p class="text-xs text-zinc-500">How the same table looks while loading, with no results, and when the request fails.</p></div>
    <div class="grid gap-4 lg:grid-cols-3">
      <div class="card overflow-hidden" aria-busy="true" aria-label="Loading example">
        <div class="flex items-center justify-between px-4 py-3"><p class="text-[13px] font-medium text-zinc-900">Loading</p><span class="text-xs text-zinc-500">Skeleton rows, layout stays put</span></div>
        {skel_rows(5)}
      </div>
      <div class="card flex flex-col items-center justify-center px-6 py-10 text-center">
        <span class="grid h-11 w-11 place-items-center rounded-xl border border-zinc-200 bg-zinc-50 text-zinc-500">{ic('inbox','h-5 w-5')}</span>
        <p class="mt-4 text-sm font-semibold text-zinc-900">No intakes match these filters</p>
        <p class="mt-1 max-w-[260px] text-[13px] text-zinc-500">Nothing for “Pacheco” in Hagonoy between Nov 1 and 30. Try a wider date range or clear the filters.</p>
        <div class="mt-5 flex gap-2"><button class="btn btn-outline btn-sm">Clear filters</button><button class="btn btn-ghost btn-sm">{ic('plus','h-3.5 w-3.5')}New intake</button></div>
      </div>
      <div class="card flex flex-col items-center justify-center px-6 py-10 text-center" role="alert">
        <span class="grid h-11 w-11 place-items-center rounded-xl border border-red-200 bg-red-50 text-red-600">{ic('alert','h-5 w-5')}</span>
        <p class="mt-4 text-sm font-semibold text-zinc-900">Couldn’t load intakes</p>
        <p class="mt-1 max-w-[260px] text-[13px] text-zinc-500">The server took too long to respond. Your filters are kept, so nothing is lost.</p>
        <div class="mt-5 flex gap-2"><button class="btn btn-outline btn-sm">{ic('refresh','h-3.5 w-3.5')}Try again</button></div>
        <p class="mt-3 text-[11px] text-zinc-400">Error ref. AMS-504-7F2K</p>
      </div>
    </div>
  </section>

  <section aria-labelledby="dlg-h">
    <div class="mb-3 flex items-baseline gap-3"><h2 id="dlg-h" class="text-sm font-semibold text-zinc-900">Return intake dialog</h2><p class="text-xs text-zinc-500">Opens from “Return” on a For review row. Shown here with the empty-remark error.</p></div>
    <div class="grid place-items-center rounded-2xl border border-zinc-200 bg-zinc-900/40 px-4 py-10">
      <div role="dialog" aria-modal="true" aria-labelledby="ret-title" aria-describedby="ret-desc" class="w-full max-w-[520px] rounded-2xl bg-white shadow-2xl ring-1 ring-zinc-900/5">
        <div class="flex items-start gap-3 px-6 pt-6">
          <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl border border-red-200 bg-red-50 text-red-600">{ic('arrowl','h-5 w-5')}</span>
          <div class="flex-1"><h3 id="ret-title" class="text-base font-semibold text-zinc-950">Return intake</h3><p id="ret-desc" class="mt-1 text-[13px] text-zinc-500">It goes back to the encoder as <b class="font-medium text-zinc-700">Returned</b>. They’ll see your remark and can fix and resubmit it.</p></div>
          <button class="btn btn-ghost h-8 w-8 !p-0 text-zinc-500" aria-label="Close dialog">{ic('x')}</button>
        </div>
        <div class="px-6 pt-5">
          <div class="flex items-center gap-3 rounded-xl border border-zinc-200 bg-zinc-50 px-4 py-3 text-[13px]">
            <span class="grid h-8 w-8 place-items-center rounded-full bg-white text-[11px] font-semibold text-zinc-600 ring-1 ring-zinc-200">RD</span>
            <div class="min-w-0 flex-1"><p class="font-medium text-zinc-900">Dela Cruz, Rosalinda M.</p><p class="text-xs text-zinc-500 tnum">2026-11-1284 · Medical · Guarantee Letter</p></div>
            <p class="font-semibold text-zinc-900 tnum">₱15,000.00</p>
          </div>
          <p class="mt-5 mb-2 text-[13px] font-medium text-zinc-800">Common reasons</p>
          <div class="flex flex-wrap gap-2">
            <button class="rounded-full border border-zinc-200 bg-white px-3 py-1 text-xs font-medium text-zinc-700 hover:border-zinc-300">Missing valid ID</button>
            <button class="rounded-full border border-zinc-200 bg-white px-3 py-1 text-xs font-medium text-zinc-700 hover:border-zinc-300">Incomplete documents</button>
            <button class="rounded-full border border-zinc-200 bg-white px-3 py-1 text-xs font-medium text-zinc-700 hover:border-zinc-300">Amount doesn’t match bill</button>
            <button class="rounded-full border border-zinc-200 bg-white px-3 py-1 text-xs font-medium text-zinc-700 hover:border-zinc-300">Wrong fund source</button>
          </div>
          <label for="remark" class="mt-5 mb-1.5 flex items-baseline text-[13px] font-medium text-zinc-800">Remark<span class="text-red-600" aria-hidden="true">*</span><span class="sr-only">(required)</span><span class="ml-auto text-[11.5px] font-normal text-zinc-400 tnum">0 / 500</span></label>
          <textarea id="remark" rows="4" class="field !h-auto py-2.5 leading-5 is-focus" aria-invalid="true" aria-describedby="remark-err" placeholder="Tell the encoder what to fix, e.g. “Attach the latest Statement of Account.”"></textarea>
          <p id="remark-err" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">{ic('alert','h-3.5 w-3.5')}Add a remark so the encoder knows what to fix.</p>
          <label class="mt-4 flex items-center gap-2.5 text-[13px] text-zinc-700"><input type="checkbox" checked class="h-4 w-4 accent-zinc-900">Notify the encoder (Juan Bautista) by SMS and in-app</label>
        </div>
        <div class="mt-6 flex items-center justify-end gap-2 border-t border-zinc-100 px-6 py-4">
          <span class="mr-auto flex items-center gap-1.5 text-xs text-zinc-500">{ic('clip','h-3.5 w-3.5')}Logged to audit trail</span>
          <button class="btn btn-outline">Cancel</button><button class="btn btn-primary">Return intake</button>
        </div>
      </div>
    </div>
  </section>
</main>
</div>
{SCRIPT_DRAWER}
<script>document.addEventListener('keydown',e=>{{ if(e.key==='/' && document.activeElement.tagName!=='INPUT'){{ e.preventDefault(); document.querySelector('main input').focus(); }} }});</script>
</body></html>'''
open('../intakes-list.html','w').write(html)
