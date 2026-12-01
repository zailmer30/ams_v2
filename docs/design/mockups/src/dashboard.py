from common import *

def kpi(label, value, tr, good, sub, icon):
    return f'''<div class="card p-4 sm:p-5">
  <div class="flex items-center gap-2"><span class="grid h-7 w-7 place-items-center rounded-lg border border-zinc-200 text-zinc-500">{ic(icon,"h-3.5 w-3.5")}</span><p class="text-[13px] font-medium leading-tight text-zinc-500">{label}</p></div>
  <p class="mt-3 text-xl font-semibold tracking-tight text-zinc-950 tnum sm:text-[26px]">{value}</p>
  <div class="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1">{trend(tr, good)}<span class="text-xs text-zinc-500">{sub}</span></div>
</div>'''

kpis = ''.join([
 kpi('Total assistance amount','₱4,826,500','12.4%',True,'+₱532,300 vs Oct','banknote'),
 kpi('Intakes','1,284','8.1%',True,'+97 vs Oct','fileuser'),
 kpi('Avg. amount per intake','₱3,759','3.2%',False,'−₱124 vs Oct','coins'),
 kpi('Awaiting approval','37','5 fewer',True,'12 waiting over 3 days','clip'),
])

ranges = ''.join(f'<button class="h-7 rounded-md px-2.5 text-xs font-medium {"bg-white text-zinc-950 shadow-sm ring-1 ring-zinc-200" if r=="1Y" else "text-zinc-500 hover:text-zinc-900"}" aria-pressed="{"true" if r=="1Y" else "false"}">{r}</button>' for r in ['1D','1W','1M','3M','1Y','ALL'])

donut_rows = [('Guarantee Letter','612','₱2,654,575','55%','var(--accent)'),('Cash Advance','498','₱1,302,155','27%','#27272a'),('Cheque','174','₱869,770','18%','#d4d4d8')]
legend = ''.join(f'<li class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm" style="background:{c}"></span>{n}</li>' for n,_,_,_,c in donut_rows)
drows = ''.join(f'<tr class="border-t border-zinc-100"><td class="py-2.5 pr-2 font-medium text-zinc-800"><span class="mr-2 inline-block h-2 w-2 rounded-full align-middle" style="background:{c}"></span>{n}</td><td class="py-2.5 text-right text-zinc-600 tnum">{k}</td><td class="py-2.5 text-right font-medium text-zinc-900 tnum">{a}</td><td class="py-2.5 pl-2 text-right text-zinc-500 tnum">{p}</td></tr>' for n,k,a,p,c in donut_rows)

munis = [('Digos City',412,'₱1,548,200',32),('Santa Cruz',198,'₱742,600',15),('Bansalan',154,'₱579,180',12),('Hagonoy',131,'₱482,650',10),('Matanao',109,'₱386,120',8),('Sulop',96,'₱337,860',7)]
mbars = ''.join(f'''<li>
  <div class="flex items-baseline justify-between text-[13px]"><span class="font-medium text-zinc-800">{n}</span><span class="text-zinc-500 tnum"><span class="font-semibold text-zinc-900">{c}</span> · {a}</span></div>
  <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-zinc-100" role="progressbar" aria-label="{n} share of intakes" aria-valuenow="{p}" aria-valuemin="0" aria-valuemax="100"><div class="h-full rounded-full bg-zinc-900" style="width:{p*3}%"></div></div>
</li>''' for n,c,a,p in munis)

funds = [('AICS – Provincial Fund','₱18,380,000',45),('Governor’s Assistance Fund','₱12,255,000',30),('PCSO Medical Partnership','₱6,130,000',15),('Quick Response Fund','₱4,085,000',10)]
fbars = ''.join(f'''<li>
  <div class="flex items-baseline justify-between gap-2 text-[13px]"><span class="truncate font-medium text-zinc-800">{n}</span><span class="shrink-0 text-zinc-500 tnum"><span class="font-semibold text-zinc-900">{amt}</span> · {p}%</span></div>
  <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-zinc-100" role="progressbar" aria-label="{n} share of the year’s total" aria-valuenow="{p}" aria-valuemin="0" aria-valuemax="100"><div class="h-full rounded-full bg-[color:var(--accent)]" style="width:{p}%"></div></div>
</li>''' for n,amt,p in funds)

week = [('Mon',62,18),('Tue',55,21),('Wed',70,15),('Thu',48,22),('Fri',66,19),('Sat',24,6)]
wbars = ''.join(f'''<div class="flex flex-1 flex-col items-center gap-2">
  <div class="flex h-40 w-full max-w-[30px] flex-col justify-end overflow-hidden rounded-md" role="img" aria-label="{d}: {w} walk-in, {r} referral">
    <div class="w-full bg-zinc-800" style="height:{r/90*100:.0f}%"></div><div class="w-full bg-[color:var(--accent)]" style="height:{w/90*100:.0f}%"></div>
  </div><span class="text-[11px] text-zinc-500">{d}</span></div>''' for d,w,r in week)

recent = INTAKES[:6]
trows = ''.join(f'''<tr class="border-t border-zinc-100 hover:bg-zinc-50/70">
  <td class="py-3 pl-5 pr-3 text-[12.5px] font-medium text-zinc-500 tnum">{c}</td>
  <td class="px-3 py-3"><div class="flex items-center gap-2.5"><span class="grid h-7 w-7 place-items-center rounded-full bg-zinc-100 text-[10.5px] font-semibold text-zinc-600">{initials(n)}</span><span class="font-medium text-zinc-900">{n}</span></div></td>
  <td class="px-3 py-3 text-zinc-600">{m}<span class="text-zinc-400"> · {b}</span></td>
  <td class="px-3 py-3 text-zinc-600">{a}</td>
  <td class="px-3 py-3">{tchip(t)}</td>
  <td class="px-3 py-3 text-right font-medium text-zinc-900 tnum">₱{amt}</td>
  <td class="px-3 py-3">{pill(s)}</td>
  <td class="py-3 pl-3 pr-5 text-right text-zinc-500 tnum">{dt.replace(", 2026","")} <span class="text-zinc-400">{tm}</span></td>
</tr>''' for c,n,b,m,ben,a,t,amt,s,dt,tm in recent)
mrows = ''.join(f'''<li class="flex items-start gap-3 border-t border-zinc-100 px-4 py-3.5">
  <span class="grid h-8 w-8 place-items-center rounded-full bg-zinc-100 text-[11px] font-semibold text-zinc-600">{initials(n)}</span>
  <div class="min-w-0 flex-1"><div class="flex items-center justify-between gap-2"><p class="truncate text-[13px] font-medium text-zinc-900">{n}</p><p class="text-[13px] font-semibold text-zinc-900 tnum">₱{amt}</p></div>
  <div class="mt-1 flex items-center justify-between gap-2"><p class="truncate text-xs text-zinc-500">{a} · {m}</p>{pill(s)}</div></div>
</li>''' for c,n,b,m,ben,a,t,amt,s,dt,tm in recent)

actions = f'''<button class="btn btn-outline flex-1 sm:flex-none">{ic('cal')}<span class="sm:hidden">Nov 2026</span><span class="hidden sm:inline">Nov 1 – 30, 2026</span>{ic('down','h-3.5 w-3.5 text-zinc-400')}</button>
<button class="btn btn-outline" aria-label="Export dashboard">{ic('export')}<span class="hidden sm:inline">Export</span></button>
<a href="intake-wizard.html" class="btn btn-primary">{ic('plus')}New intake</a>'''

html = head('Dashboard') + f'''
<body class="bg-[#F4F4F5] text-zinc-900">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-[60] btn btn-outline">Skip to content</a>
{sidebar('Dashboard')}
<div class="lg:pl-60">
{topbar('Dashboard','Good morning, Maria. Here’s how assistance is moving across Davao del Sur this month.', actions)}
<main id="main" class="space-y-4 px-4 pb-10 pt-4 lg:space-y-5 lg:px-8">
  <section aria-label="Key figures" class="grid grid-cols-2 gap-3 lg:gap-5 xl:grid-cols-4">{kpis}</section>

  <section class="grid gap-4 lg:gap-5 xl:grid-cols-3">
    <div class="card p-5 xl:col-span-2">
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h2 class="text-sm font-semibold text-zinc-900">Assistance amount approved</h2>
          <div class="mt-2 flex flex-wrap items-baseline gap-x-3 gap-y-1"><p class="text-[28px] font-semibold tracking-tight text-zinc-950 tnum">₱44,620,000</p><span class="flex items-center gap-1 text-xs font-medium text-emerald-700">{ic('up','h-3.5 w-3.5')}18.6% vs prior 12 months</span></div>
        </div>
        <div class="flex items-center gap-1 rounded-lg bg-zinc-100 p-1" role="group" aria-label="Date range">{ranges}</div>
      </div>
      <div class="relative mt-4 h-[220px] sm:h-[300px]"><canvas id="area" aria-label="Line chart of monthly assistance amount, December 2025 to November 2026" role="img"></canvas></div>
    </div>

    <div class="card flex flex-col p-5">
      <div class="flex items-center justify-between"><h2 class="text-sm font-semibold text-zinc-900">By intake type</h2>
        <button class="btn btn-outline btn-sm">This month{ic('down','h-3.5 w-3.5 text-zinc-400')}</button></div>
      <div class="relative mx-auto mt-3 h-[168px] w-[168px]"><canvas id="donut" role="img" aria-label="Donut chart: Guarantee Letter 55%, Cash Advance 27%, Cheque 18%"></canvas>
        <div class="pointer-events-none absolute inset-0 grid place-items-center text-center"><div><p class="text-lg font-semibold tracking-tight tnum">₱4.83M</p><p class="text-[11px] text-zinc-500">1,284 intakes</p></div></div></div>
      <ul class="mt-4 flex flex-wrap justify-center gap-x-4 gap-y-1 text-xs text-zinc-600">{legend}</ul>
      <table class="mt-4 w-full text-[13px]"><thead><tr class="text-left text-[11px] font-medium uppercase tracking-wide text-zinc-400"><th class="pb-2 font-medium">Type</th><th class="pb-2 text-right font-medium">Intakes</th><th class="pb-2 text-right font-medium">Amount</th><th class="pb-2 text-right font-medium">Share</th></tr></thead><tbody>{drows}</tbody></table>
      <a href="#" class="btn btn-outline mt-auto w-full translate-y-0 !mt-4">View intake type report</a>
    </div>
  </section>

  <section class="grid gap-4 lg:gap-5 md:grid-cols-2 xl:grid-cols-3">
    <div class="card p-5">
      <div class="flex items-center justify-between"><h2 class="text-sm font-semibold text-zinc-900">Intakes by municipality</h2><button class="btn btn-ghost h-8 w-8 !p-0" aria-label="More options">{ic('more')}</button></div>
      <ul class="mt-4 space-y-4">{mbars}</ul>
      <a href="#" class="mt-4 inline-flex items-center gap-1 text-xs font-medium text-zinc-600 hover:text-zinc-900">View all 10 municipalities {ic('right','h-3.5 w-3.5')}</a>
    </div>
    <div class="card p-5">
      <div class="flex items-center justify-between"><h2 class="text-sm font-semibold text-zinc-900">Fund sources</h2>
        <label class="relative"><span class="sr-only">Year</span><select class="field !h-8 !w-[92px] !text-xs !font-medium" aria-label="Year"><option selected>2026</option><option>2025</option><option>2024</option></select></label></div>
      <p class="mt-1 text-xs text-zinc-500">Approved and released intakes, Jan 1 – Nov 30, 2026</p>
      <ul class="mt-4 space-y-5">{fbars}</ul>
      <div class="mt-5 flex items-center justify-between border-t border-zinc-100 pt-4 text-[13px]"><span class="text-zinc-500">Total for 2026</span><span class="font-semibold text-zinc-900 tnum">₱40,850,000</span></div>
    </div>
    <div class="card p-5 md:col-span-2 xl:col-span-1">
      <div class="flex items-center justify-between"><h2 class="text-sm font-semibold text-zinc-900">Intakes this week by source</h2><button class="btn btn-ghost h-8 w-8 !p-0" aria-label="More options">{ic('more')}</button></div>
      <ul class="mt-3 flex gap-4 text-xs text-zinc-600"><li class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-[color:var(--accent)]"></span>Walk-in</li><li class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-zinc-800"></span>Referral</li></ul>
      <div class="mt-5 flex items-end justify-between gap-2">{wbars}</div>
      <div class="mt-5 flex items-center justify-between border-t border-zinc-100 pt-4 text-[13px]"><span class="text-zinc-500">Referral share</span><span class="flex items-center gap-2 font-semibold text-zinc-900 tnum">23.7% {trend('2.1%', True)}</span></div>
    </div>
  </section>

  <section class="card overflow-hidden">
    <div class="flex items-center justify-between px-5 py-4"><div><h2 class="text-sm font-semibold text-zinc-900">Recent intakes</h2><p class="mt-0.5 text-xs text-zinc-500">Latest records encoded by your office</p></div>
      <a href="intakes-list.html" class="btn btn-outline btn-sm">View all{ic('right','h-3.5 w-3.5')}</a></div>
    <div class="hidden overflow-x-auto md:block"><table class="w-full text-[13px]">
      <thead class="bg-zinc-50/80 text-left text-[11px] uppercase tracking-wide text-zinc-500"><tr><th class="py-2.5 pl-5 pr-3 font-medium">Control no.</th><th class="px-3 py-2.5 font-medium">Client</th><th class="px-3 py-2.5 font-medium">Municipality</th><th class="px-3 py-2.5 font-medium">Assistance</th><th class="px-3 py-2.5 font-medium">Type</th><th class="px-3 py-2.5 text-right font-medium">Amount</th><th class="px-3 py-2.5 font-medium">Status</th><th class="py-2.5 pl-3 pr-5 text-right font-medium">Encoded</th></tr></thead>
      <tbody>{trows}</tbody></table></div>
    <ul class="md:hidden">{mrows}</ul>
  </section>
</main>
</div>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const css = getComputedStyle(document.documentElement);
const accent = css.getPropertyValue('--accent').trim();
Chart.defaults.font.family = 'Inter, system-ui, sans-serif'; Chart.defaults.font.size = 11; Chart.defaults.color = '#71717a';
const actx = document.getElementById('area').getContext('2d');
const g = actx.createLinearGradient(0,0,0,300); g.addColorStop(0,'rgba(31,100,224,.18)'); g.addColorStop(1,'rgba(31,100,224,0)');
const months = ['Dec','Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov'];
const vals = [3.12,2.86,3.05,3.48,3.21,3.74,4.02,3.66,3.95,4.41,4.2942,4.8265];
const area = new Chart(actx,{{ type:'line', data:{{ labels:months, datasets:[{{ data:vals, borderColor:accent, borderWidth:2, backgroundColor:g, fill:true, tension:.42, pointRadius:0, pointHoverRadius:5, pointHoverBackgroundColor:'#fff', pointHoverBorderColor:accent, pointHoverBorderWidth:2, clip:false }}] }},
 options:{{ animation:false, maintainAspectRatio:false, layout:{{padding:{{right:10,top:6}}}}, interaction:{{mode:'index',intersect:false}}, plugins:{{ legend:{{display:false}},
  tooltip:{{ backgroundColor:'#fff', titleColor:'#18181b', bodyColor:'#52525b', borderColor:'#e4e4e7', borderWidth:1, padding:10, displayColors:false, titleFont:{{weight:'600',size:12}},
   callbacks:{{ title:(i)=> i[0].label+(i[0].dataIndex===0?' 2025':' 2026'), label:(i)=>'Approved: ₱'+(i.raw*1e6).toLocaleString('en-PH',{{maximumFractionDigits:0}}) }} }} }},
  scales:{{ x:{{ grid:{{display:false}}, border:{{display:false}}, ticks:{{ maxRotation:0, autoSkip:true, autoSkipPadding:10 }} }}, y:{{ min:0, max:6, ticks:{{ stepSize:1.5, callback:(v)=>'₱'+v+'M' }}, grid:{{color:'#f1f1f3'}}, border:{{display:false}} }} }} }} }});
area.setActiveElements([{{datasetIndex:0,index:11}}]); area.tooltip.setActiveElements([{{datasetIndex:0,index:11}}],{{x:0,y:0}}); area.update();
new Chart(document.getElementById('donut'),{{ type:'doughnut', data:{{ labels:['Guarantee Letter','Cash Advance','Cheque'], datasets:[{{ data:[55,27,18], backgroundColor:[accent,'#27272a','#d4d4d8'], borderWidth:3, borderColor:'#fff', borderRadius:4 }}] }},
 options:{{ animation:false, cutout:'70%', plugins:{{legend:{{display:false}}, tooltip:{{enabled:true}}}} }} }});
</script>
{SCRIPT_DRAWER}
</body></html>'''
open('../dashboard.html','w').write(html)
