from common import *
roles = [('super','Super Admin','2','Every permission, always.',True),('admin','Administrator','3','Manages records, users and settings.',False),('sw','Social Worker','14','Interviews clients and encodes intakes.',False),('enc','Encoder','9','Encodes intakes from paper forms.',False),('rev','Reviewer','4','Reviews and approves intakes.',False),('fin','Finance','3','Releases cash, cheques and guarantee letters.',False)]
rl = ''
for k,n,c,d,locked in roles:
    lock = f'<span class="inline-flex shrink-0 items-center gap-1 whitespace-nowrap rounded-md bg-zinc-100 px-1.5 py-0.5 text-[10.5px] font-semibold text-zinc-600 ring-1 ring-inset ring-zinc-200"><svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>System role</span>' if locked else ''
    rl += f'''<li><a href="?role={k}" data-role="{k}" class="role-item group flex items-start gap-3 rounded-lg border border-transparent px-3 py-2.5 hover:bg-zinc-50" title="{'Super Admin always has all permissions and cannot be edited or deleted.' if locked else ''}">
  <span class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-lg border border-zinc-200 bg-white text-zinc-500">{ic('shield','h-4 w-4') if locked else ic('users','h-4 w-4')}</span>
  <span class="min-w-0 flex-1"><span class="flex items-center gap-2"><span class="truncate text-[13px] font-semibold text-zinc-900">{n}</span>{lock}</span><span class="mt-0.5 block truncate text-xs text-zinc-500">{d}</span></span>
  <span class="mt-0.5 shrink-0 text-xs text-zinc-500 tnum" aria-label="{c} users">{ic('user','h-3.5 w-3.5 inline -mt-0.5 mr-0.5 text-zinc-400')}{c}</span></a></li>'''

lockic = '<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>'

html = head('Roles & Permissions', '.role-item[aria-current="true"]{background:#f4f4f5;border-color:#e4e4e7} .cb{width:1rem;height:1rem;accent-color:var(--accent);cursor:pointer} .chip:has(.cb:checked){border-color:color-mix(in srgb,var(--accent) 45%,white);background:var(--accent-soft)} .chip.is-locked{cursor:not-allowed} .cb:disabled{cursor:not-allowed;opacity:.55} td.changed{background:rgba(31,100,224,.06)} td.changed .dot{display:block}') + f'''
<body class="bg-[#F4F4F5] text-zinc-900">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-[60] btn btn-outline">Skip to content</a>
{sidebar('Roles & Permissions')}
<div class="lg:pl-60">
{topbar('Roles & Permissions','Decide what each role can see and do. Users get the permissions of every role they hold.', f'<button class="btn btn-outline">{ic("clip")}Audit log</button>', crumbs=['Administration','Roles & Permissions'])}
<main id="main" class="px-4 pb-8 pt-3 lg:px-8">
<div class="grid items-start gap-5 lg:grid-cols-[320px_minmax(0,1fr)]">
  <section class="card p-3 lg:sticky lg:top-6" aria-label="Roles">
    <div class="flex items-center justify-between px-2 pb-2 pt-1"><h2 class="text-sm font-semibold text-zinc-900">Roles <span class="font-normal text-zinc-400 tnum">6</span></h2><button class="btn btn-outline btn-sm">{ic('plus','h-3.5 w-3.5')}New role</button></div>
    <label class="relative mx-1 mb-2 block"><span class="sr-only">Search roles</span><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400">{ic('search')}</span><input class="field !h-9 !pl-9 text-[13px]" placeholder="Search roles"></label>
    <ul class="space-y-0.5">{rl}</ul>
  </section>

  <div class="space-y-5">
    <div id="lockbanner" class="hidden items-start gap-3 rounded-xl border border-zinc-200 bg-white px-4 py-3 text-[13px] text-zinc-700" role="note"><span class="mt-0.5 text-zinc-500">{lockic}</span><p><b class="font-semibold text-zinc-900">Super Admin is a system role.</b> It always has every permission, so these boxes can’t be changed, and the role can’t be renamed or deleted.</p></div>
    <section class="card" aria-labelledby="det-h">
      <div class="flex items-center justify-between border-b border-zinc-100 px-5 py-4"><h2 id="det-h" class="text-sm font-semibold text-zinc-900">Role details</h2>
        <div class="flex items-center gap-2"><div class="flex -space-x-1.5" aria-hidden="true"><span class="grid h-7 w-7 place-items-center rounded-full bg-zinc-900 text-[10px] font-semibold text-white ring-2 ring-white">MS</span><span class="grid h-7 w-7 place-items-center rounded-full bg-zinc-200 text-[10px] font-semibold text-zinc-700 ring-2 ring-white">JB</span><span class="grid h-7 w-7 place-items-center rounded-full bg-zinc-100 text-[10px] font-semibold text-zinc-600 ring-2 ring-white">AL</span></div><a href="#" id="members" class="text-xs font-medium text-zinc-600 hover:text-zinc-900 hover:underline">14 users · Manage</a>
        <button id="delbtn" class="btn btn-ghost h-8 w-8 !p-0 text-zinc-500" aria-label="Delete role">{ic('trash','h-4 w-4')}</button></div></div>
      <div class="grid gap-5 p-5 md:grid-cols-[minmax(0,1fr)_minmax(0,1.6fr)]">
        <div><label for="rname" class="mb-1.5 block text-[13px] font-medium text-zinc-800">Role name<span class="text-red-600" aria-hidden="true">*</span></label><input id="rname" class="field" value="Social Worker"><p class="mt-1.5 text-xs text-zinc-500">Key: <code class="rounded bg-zinc-100 px-1 py-0.5 font-mono text-[11px] text-zinc-700" id="rkey">social-worker</code></p></div>
        <div><label for="rdesc" class="mb-1.5 block text-[13px] font-medium text-zinc-800">Description <span class="text-[11px] font-normal text-zinc-400">Optional</span></label><textarea id="rdesc" rows="2" class="field !h-auto py-2.5 leading-5">Interviews clients and encodes intakes.</textarea></div>
      </div>
    </section>

    <section class="card overflow-hidden" aria-labelledby="perm-h">
      <div class="flex flex-col gap-3 border-b border-zinc-100 px-5 py-4 md:flex-row md:items-center">
        <div><h2 id="perm-h" class="text-sm font-semibold text-zinc-900">Permissions</h2><p class="mt-0.5 text-xs text-zinc-500"><span id="granted" class="font-medium text-zinc-800 tnum"></span> granted · keys follow <code class="font-mono text-[11px]">module.action</code></p></div>
        <div class="flex items-center gap-3 md:ml-auto"><span id="legend" class="hidden items-center gap-1.5 text-xs text-zinc-500 sm:flex"><span class="h-2 w-2 rounded-full bg-[color:var(--accent)]"></span>Unsaved change</span>
        <label class="relative w-full md:w-64"><span class="sr-only">Filter modules</span><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400">{ic('search')}</span><input id="mfilter" class="field !h-9 !pl-9 text-[13px]" placeholder="Filter permissions or keys" oninput="render()"></label></div>
      </div>
      <div class="flex flex-wrap items-center gap-x-1.5 gap-y-1 bg-zinc-50/60 px-5 pb-1.5 pt-2.5 text-[11.5px] text-zinc-500"><span class="font-medium text-zinc-700">Intakes:</span>{pill('Draft')}<span aria-hidden="true">→ submit →</span>{pill('For review')}<span aria-hidden="true">→ approve →</span>{pill('Approved')}<span aria-hidden="true">→ release →</span>{pill('Released')}</div><div class="-mt-px flex flex-wrap items-center gap-x-1.5 border-b border-zinc-100 bg-zinc-50/60 px-5 pb-2.5 text-[11.5px] text-zinc-500"><span class="font-medium text-zinc-700">Or:</span>{pill('For review')}<span aria-hidden="true">→ return →</span>{pill('Returned')}<span>· a remark is required</span></div>
      <div id="mlist" class="divide-y divide-zinc-100" role="list" aria-label="Permissions by module"></div>
    </section>
  </div>
</div>
</main>
<div id="savebar" data-sticky-footer class="sticky bottom-0 z-20 border-t border-zinc-200 bg-white/95 backdrop-blur" role="region" aria-live="polite" aria-label="Unsaved changes">
  <div class="flex flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3 lg:px-8">
    <span class="grid h-7 w-7 place-items-center rounded-full bg-[color:var(--accent-soft)] text-[color:var(--accent)]">{ic('alert','h-4 w-4')}</span>
    <p class="text-[13px] text-zinc-700"><b id="chcount" class="font-semibold text-zinc-900">3 unsaved changes</b> to Social Worker</p>
    <div class="ml-auto flex items-center gap-3"><span class="hidden items-center gap-1.5 text-xs text-zinc-500 md:flex">{ic('clip','h-3.5 w-3.5')}Changes are logged in the audit trail</span>
      <button class="btn btn-ghost" onclick="discard()">Discard</button><button class="btn btn-primary">{ic('check')}Save changes</button></div>
  </div>
</div>
</div>
<script>
const M = [
 ['Dashboard','dashboard',[['dashboard.view','View']]],
 ['Users','users',[['users.view','View'],['users.create','Create'],['users.edit','Edit'],['users.delete','Delete']]],
 ['Roles','roles',[['roles.view','View'],['roles.create','Create'],['roles.edit','Edit'],['roles.delete','Delete']]],
 ['Intakes','intakes',[['intakes.view','View'],['intakes.create','Create'],['intakes.edit','Edit'],['intakes.delete','Delete','Drafts only'],['intakes.submit','Submit'],['intakes.approve','Approve'],['intakes.return','Return','Needs a remark'],['intakes.release','Release'],['intakes.export','Export','Allows bulk export of client personal data','warn']]],
 ['Fund sources','fund_sources',[['fund_sources.view','View'],['fund_sources.manage','Manage','Add, edit, delete']]],
 ['Assistances','assistances',[['assistances.view','View'],['assistances.manage','Manage','Add, edit, delete']]],
 ['Payees','payees',[['payees.view','View'],['payees.manage','Manage','Add, edit, delete']]],
 ['Municipalities and barangays','municipalities',[['municipalities.view','View'],['municipalities.manage','Manage','Add, edit, delete']]],
 ['Reports','reports',[['reports.view','View'],['reports.print','Print']]],
 ['Queue','queue',[['queue.view','View queue'],['queue.serve','Serve at a counter'],['queue.issue','Issue tickets']]],
 ['Queue setup','queue_setup',[['queue_services.manage','Services'],['counters.manage','Counters'],['devices.manage','Devices','Kiosks and TVs'],['queue_media.manage','TV media']]],
 ['System','system',[['settings.manage','Settings'],['audit.view','Audit log']]],
];
const SAVED = new Set(['dashboard.view','intakes.view','intakes.create','intakes.edit','intakes.submit','assistances.view','payees.view','fund_sources.view','municipalities.view','reports.view','reports.print','queue.view','queue.serve']);
let cur = new Set(SAVED); cur.add('intakes.export'); cur.add('intakes.return'); cur.delete('reports.print');
const role = new URLSearchParams(location.search).get('role') || 'sw';
const locked = role === 'super';
const NAMES = {{super:['Super Admin','Every permission, always.','super-admin',2],admin:['Administrator','Manages records, users and settings.','administrator',3],sw:['Social Worker','Interviews clients and encodes intakes.','social-worker',14],enc:['Encoder','Encodes intakes from paper forms.','encoder',9],rev:['Reviewer','Reviews and approves intakes.','reviewer',4],fin:['Finance','Releases cash, cheques and guarantee letters.','finance',3]}};
document.querySelectorAll('.role-item').forEach(a=>a.setAttribute('aria-current', a.dataset.role===role ? 'true':'false'));
if (role !== 'sw') {{ const n = NAMES[role]; document.getElementById('rname').value=n[0]; document.getElementById('rdesc').value=n[1]; document.getElementById('rkey').textContent=n[2]; document.getElementById('members').textContent=n[3]+' users · Manage'; cur = new Set(SAVED); }}
if (locked) {{
  M.forEach(m=>m[2].forEach(p=>cur.add(p[0])));
  ['rname','rdesc'].forEach(id=>document.getElementById(id).disabled=true);
  const d=document.getElementById('delbtn'); d.disabled=true; d.title='System roles cannot be deleted'; d.classList.add('opacity-40');
  document.getElementById('lockbanner').classList.replace('hidden','flex');
}}
const lockSvg = '<svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>';
function render(){{
  const q = (document.getElementById('mfilter').value||'').toLowerCase().trim();
  const sw = !locked && role==='sw';
  const dis = locked ? 'disabled title="Super Admin always has all permissions"' : '';
  let html='', changes=0, total=0, granted=0;
  M.forEach(([n,g,ps])=>{{
    ps.forEach(p=>{{ total++; if(cur.has(p[0])) granted++; if(sw && cur.has(p[0])!==SAVED.has(p[0])) changes++; }});
    if (q && !n.toLowerCase().includes(q) && !ps.some(p=>p[0].includes(q)||p[1].toLowerCase().includes(q))) return;
    const on = ps.filter(p=>cur.has(p[0])).length;
    const chips = ps.map(([k,l,h,w])=>{{ const ch = sw && cur.has(k)!==SAVED.has(k);
      return `<label class="chip relative flex min-w-0 cursor-pointer items-start gap-2.5 rounded-lg border border-zinc-200 bg-white px-3 py-2 hover:border-zinc-300 ${{locked?'is-locked':''}} " title="${{k}}">
        <input type="checkbox" class="cb mt-0.5 shrink-0" aria-label="${{l}} (${{k}})" ${{h?`aria-describedby="h-${{k}}"`:''}} ${{cur.has(k)?'checked':''}} ${{dis}} onchange="tog('${{k}}',this.checked)">
        <span class="min-w-0"><span class="block text-[13px] font-medium leading-5 text-zinc-900">${{l}}</span><span class="block font-mono text-[11px] leading-4 text-zinc-400 break-words">${{k.replace('.','.<wbr>')}}</span>${{h?`<span id="h-${{k}}" class="mt-1 flex items-start gap-1 text-[11.5px] leading-4 ${{w?'text-amber-700':'text-zinc-500'}}">${{w?'<svg class="mt-px h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>':''}}${{h}}</span>`:''}}</span>
        ${{ch?'<span class="absolute -right-1 -top-1 h-2.5 w-2.5 rounded-full bg-[color:var(--accent)] ring-2 ring-white" aria-label="Unsaved change"></span>':''}}</label>`; }}).join('');
    html += `<div role="listitem" class="grid gap-3 px-5 py-4 md:grid-cols-[140px_minmax(0,1fr)] md:gap-5">
      <div class="flex items-start justify-between gap-3 md:block">
        <div><p class="text-[13px] font-semibold text-zinc-900">${{n}}</p><p class="mt-0.5 text-xs text-zinc-500 tnum">${{on}} of ${{ps.length}} granted</p></div>
        ${{ps.length>1?`<label class="mt-0 inline-flex shrink-0 cursor-pointer items-center gap-2 text-xs font-medium text-zinc-600 md:mt-2"><input type="checkbox" class="cb" data-all="${{g}}" aria-label="Select all ${{n}} permissions" ${{on===ps.length?'checked':''}} ${{dis}} onchange="toggleAll('${{g}}',this.checked)">Select all</label>`:''}}
      </div>
      <div class="grid grid-cols-2 items-stretch gap-2 md:[grid-template-columns:repeat(auto-fill,minmax(180px,1fr))]">${{chips}}</div></div>`;
  }});
  document.getElementById('mlist').innerHTML = html || '<p class="px-5 py-10 text-center text-[13px] text-zinc-500">No permissions match “'+q+'”.</p>';
  M.forEach(([n,g,ps])=>{{ const el=document.querySelector(`[data-all="${{g}}"]`); if(!el) return; const on=ps.filter(p=>cur.has(p[0])).length; el.indeterminate = on>0 && on<ps.length; }});
  document.getElementById('granted').textContent = `${{granted}} of ${{total}}`;
  const bar=document.getElementById('savebar'); bar.style.display = changes ? '' : 'none';
  document.getElementById('legend').style.display = changes ? '' : 'none';
  document.getElementById('chcount').textContent = `${{changes}} unsaved change${{changes===1?'':'s'}}`;
}}
function tog(k,v){{ v?cur.add(k):cur.delete(k); render(); }}
function toggleAll(g,v){{ M.find(m=>m[1]===g)[2].forEach(p=>v?cur.add(p[0]):cur.delete(p[0])); render(); }}
function discard(){{ cur=new Set(SAVED); render(); }}
render();
</script>
{SCRIPT_DRAWER}
</body></html>'''
open('../roles.html','w').write(html)
