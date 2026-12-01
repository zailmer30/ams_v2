from common import *

cards = ''
for k,n,p,icon,d,w,est,col,cn in SERVICES:
    cards += f'''<button type="button" class="svc group flex min-h-[88px] flex-col rounded-[28px] border-2 border-zinc-200 bg-white p-8 text-left shadow-[0_1px_2px_rgba(0,0,0,.04)] transition active:scale-[.99] hover:border-zinc-900 focus-visible:border-zinc-900" aria-label="{n}. {w} waiting, about {est} minutes">
  <div class="flex items-start justify-between gap-4">
    <span class="grid h-20 w-20 place-items-center rounded-2xl text-white" style="background:{col}">{ic(icon,'h-10 w-10')}</span>
    <span class="rounded-full bg-zinc-100 px-4 py-1.5 font-mono text-xl font-semibold tracking-wide text-zinc-700">{p}</span>
  </div>
  <p class="mt-6 text-[40px] font-bold leading-[1.1] tracking-tight text-zinc-950">{n}</p>
  <p class="mt-2 text-[22px] leading-snug text-zinc-600">{d}</p>
  <div class="mt-auto flex items-center gap-6 pt-6 text-[22px] text-zinc-700">
    <span class="flex items-center gap-2">{ic('users','h-6 w-6 text-zinc-500')}<b class="font-semibold text-zinc-950 tnum">{w}</b> waiting</span>
    <span class="flex items-center gap-2">{ic('clock','h-6 w-6 text-zinc-500')}about <b class="font-semibold text-zinc-950 tnum">{est} min</b></span>
  </div>
</button>'''
cards += f'''<div class="flex flex-col justify-center rounded-[28px] border-2 border-dashed border-zinc-300 bg-zinc-50 p-8">
  <span class="grid h-20 w-20 place-items-center rounded-2xl bg-white text-zinc-600 ring-2 ring-zinc-200">{ic('help','h-10 w-10')}</span>
  <p class="mt-6 text-[34px] font-bold leading-tight tracking-tight text-zinc-950">Not sure which one?</p>
  <p class="mt-2 text-[22px] leading-snug text-zinc-600">Choose <b class="font-semibold text-zinc-900">Inquiry &amp; Follow-up</b> or ask the staff at the help desk.</p>
</div>'''

def prio(icon, label, sel=False):
    return f'''<button type="button" role="radio" aria-checked="{"true" if sel else "false"}" class="flex h-[88px] items-center gap-3 rounded-2xl border-2 px-6 text-[24px] font-semibold {"border-zinc-950 bg-zinc-950 text-white" if sel else "border-zinc-200 bg-white text-zinc-900"}">{ic(icon,'h-8 w-8')}{label}</button>'''

prios = prio('user','Regular',True) + prio('senior','Senior citizen') + prio('pwd','PWD') + prio('baby','Pregnant')

header = f'''<header class="flex h-[120px] shrink-0 items-center gap-5 border-b border-zinc-200 bg-white px-12 portrait:px-8">
  <span class="grid h-14 w-14 place-items-center rounded-2xl bg-zinc-950 text-white" aria-hidden="true"><svg viewBox="0 0 24 24" class="h-8 w-8"><path fill="currentColor" d="M10.6 3.5h2.8L20 20.5h-3.3l-1.5-4.1H8.8l-1.5 4.1H4L10.6 3.5Zm-.8 10.2h4.4L12 7.6l-2.2 6.1Z"/></svg></span>
  <div class="leading-tight"><p class="whitespace-nowrap text-[30px] font-bold tracking-tight text-zinc-950 portrait:text-[24px]">Provincial Social Welfare Office</p><p class="mt-1 text-lg text-zinc-500">Davao del Sur · Queue kiosk <span class="ml-2 rounded border border-zinc-200 px-1.5 text-sm font-semibold text-zinc-500">AMS v2</span></p></div>
  <div class="ml-auto flex items-center gap-8 portrait:gap-5">
    <div class="flex h-[72px] items-center gap-1 rounded-2xl bg-zinc-100 p-1.5" role="radiogroup" aria-label="Language">
      <span class="pl-3 pr-1 text-zinc-500">{ic('globe','h-6 w-6')}</span>
      <button role="radio" aria-checked="true" class="h-full rounded-xl bg-white px-6 text-[22px] portrait:px-4 font-semibold text-zinc-950 shadow-sm ring-1 ring-zinc-200">English</button>
      <button role="radio" aria-checked="false" class="h-full rounded-xl px-6 text-[22px] portrait:px-4 font-semibold text-zinc-600">Filipino</button>
    </div>
    <div class="text-right leading-tight"><p class="text-[40px] font-bold tracking-tight text-zinc-950 tnum">9:44 <span class="text-2xl font-semibold text-zinc-500">AM</span></p><p class="whitespace-nowrap text-lg text-zinc-500">Tue, Dec 1, 2026</p></div>
  </div>
</header>'''

choose = f'''<main id="choose" class="flex min-h-0 flex-1 flex-col gap-8 px-12 py-10 portrait:py-12">
  <div class="flex flex-wrap items-end justify-between gap-6 portrait:flex-col portrait:items-start">
    <div><h1 class="text-[56px] font-bold leading-none tracking-tight text-zinc-950">Get a queue number</h1><p class="mt-3 text-[26px] text-zinc-600">Tap the service you need. Please don’t share personal details here.</p></div>
    <div class="portrait:w-full"><p class="mb-3 text-[22px] font-semibold text-zinc-800">Priority lane <span class="font-normal text-zinc-500">(ID will be checked at the counter)</span></p><div class="flex gap-3 portrait:grid portrait:grid-cols-2" role="radiogroup" aria-label="Priority lane">{prios}</div></div>
  </div>
  <div class="grid min-h-0 flex-1 grid-cols-3 gap-6 portrait:grid-cols-2">{cards}</div>
</main>'''

ticket = f'''<main id="ticket" class="hidden min-h-0 flex-1 items-center justify-center px-12 py-10">
  <div class="grid w-full max-w-[1500px] grid-cols-[1fr_520px] gap-8 portrait:grid-cols-1">
    <section class="flex flex-col items-center justify-center rounded-[36px] border-2 border-zinc-200 bg-white px-12 py-14 text-center" aria-live="assertive">
      <p class="flex items-center gap-3 text-[28px] font-semibold text-zinc-600"><span class="grid h-12 w-12 place-items-center rounded-xl text-white" style="background:#2563EB">{ic('medical','h-7 w-7')}</span>Medical Assistance</p>
      <p class="mt-8 text-[30px] font-medium uppercase tracking-[.2em] text-zinc-500">Your number</p>
      <p class="mt-2 whitespace-nowrap font-bold leading-none tracking-tight text-zinc-950 tnum" style="font-size:184px">MED&#8209;021</p>
      <div class="mt-10 flex items-center gap-12 text-[30px] text-zinc-700">
        <span><b class="font-bold text-zinc-950 tnum">6</b> people ahead</span><span class="h-10 w-px bg-zinc-300"></span><span>About <b class="font-bold text-zinc-950 tnum">25 min</b></span>
      </div>
      <p class="mt-10 flex items-center gap-4 rounded-2xl bg-zinc-100 px-8 py-5 text-[30px] font-semibold text-zinc-900">{ic('monitor','h-9 w-9')}Please watch the screen for your number.</p>
    </section>
    <aside class="flex flex-col gap-6">
      <div class="rounded-[28px] border-2 border-zinc-200 bg-white p-8">
        <p class="text-[24px] font-semibold text-zinc-900">Take your number with you</p>
        <p class="mt-2 text-[20px] leading-snug text-zinc-600">Print a slip, or take a photo of this screen.</p>
        <button class="btn btn-primary mt-6 !h-[104px] w-full !gap-4 !rounded-2xl !text-[30px] !font-semibold">{ic('printer','h-9 w-9')}Print ticket</button>
        <button class="btn btn-outline mt-4 !h-[88px] w-full !rounded-2xl !text-[26px] !font-semibold">Done</button>
      </div>
      <div class="flex items-center gap-6 rounded-[28px] border-2 border-zinc-200 bg-white p-8">
        <svg viewBox="0 0 64 64" class="h-24 w-24 shrink-0 -rotate-90" aria-hidden="true"><circle cx="32" cy="32" r="28" fill="none" stroke="#e4e4e7" stroke-width="6"/><circle cx="32" cy="32" r="28" fill="none" stroke="#18181b" stroke-width="6" stroke-linecap="round" stroke-dasharray="175.9" stroke-dashoffset="70"/></svg>
        <div><p class="text-[26px] font-semibold text-zinc-950" role="timer">Back to start in <span class="tnum">12</span> s</p><p class="mt-1 text-[20px] text-zinc-500">Tap anywhere to stay on this screen.</p></div>
      </div>
      <p class="px-2 text-[18px] leading-snug text-zinc-500">Numbers reset every day. Missed your call? Ask the counter staff to recall your number.</p>
    </aside>
  </div>
</main>'''

html = head('Queue kiosk', 'html,body{height:100%} body{overflow:hidden} .svc:focus-visible{outline:4px solid var(--accent);outline-offset:4px}') + f'''
<body class="no-shell flex h-full flex-col bg-[#F4F4F5] text-zinc-900 select-none">
{header}
{choose}
{ticket}
<script>
if (new URLSearchParams(location.search).get('state') === 'ticket') {{ document.getElementById('choose').classList.add('hidden'); const t=document.getElementById('ticket'); t.classList.remove('hidden'); t.classList.add('flex'); }}
</script>
</body></html>'''
open('../queue-kiosk.html','w').write(html)
