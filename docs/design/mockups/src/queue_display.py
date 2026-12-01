from common import *
import re
SVC = {s[0]:s for s in SERVICES}
serving = [(1,'MED-014',False),(2,'FIN-008',False),(3,'MED-015',True),(4,'EDU-011',False),(5,'INQ-006',False)]
srows = ''.join(f'''<li class="flex items-center gap-5 border-t border-white/10 px-6 py-[6px] first:border-t-0 {"bg-amber-400/10" if c else ""}">
  <span class="w-[150px] shrink-0 text-[24px] font-semibold text-zinc-400">Counter <span class="text-[34px] font-bold text-white tnum">{n}</span></span>
  <span class="whitespace-nowrap text-[50px] font-bold leading-none tracking-tight text-white tnum">{t}</span>
  <span class="ml-auto flex items-center gap-2 text-[20px] font-medium {"text-amber-300" if c else "text-zinc-400"}"><span class="h-3 w-3 rounded-full {"bg-amber-400" if c else "bg-emerald-400"}"></span>{"Calling" if c else "Serving"}</span>
</li>''' for n,t,c in serving)
nxt = [('MED-016','Medical',True),('BUR-004','Burial',False),('MED-017','Medical',False),('EDU-012','Educational',False)]
nl = ''.join(f'''<li class="flex items-center gap-3 rounded-2xl bg-white/5 px-5 py-3 ring-1 ring-white/10">
  <div class="min-w-0 flex-1"><p class="whitespace-nowrap text-[40px] font-bold leading-none tracking-tight text-white tnum">{t}</p><p class="mt-1.5 truncate text-[20px] text-zinc-400">{n}</p></div>
  {'<span class="rounded-md bg-amber-400 px-2 py-0.5 text-[16px] font-bold text-zinc-950">P</span>' if p else ''}
</li>''' for t,n,p in nxt)

video = f'''<section class="relative aspect-video w-full overflow-hidden rounded-[28px] bg-zinc-900 ring-1 ring-white/10" aria-label="Video">
  <div class="vid-yt absolute inset-0" style="background:radial-gradient(120% 90% at 20% 15%,#1e3a8a 0%,transparent 55%),radial-gradient(90% 80% at 85% 80%,#0f766e 0%,transparent 60%),linear-gradient(135deg,#0b1220,#111827 60%,#0a0f1a)"></div>
  <div class="vid-off absolute inset-0 hidden" style="background:radial-gradient(110% 90% at 75% 20%,#7c2d12 0%,transparent 55%),radial-gradient(90% 80% at 15% 85%,#3f3f46 0%,transparent 60%),linear-gradient(135deg,#18181b,#0c0a09)"></div>
  <div class="absolute -left-20 top-1/3 h-[380px] w-[380px] rounded-full bg-white/5 blur-3xl"></div>
  <div class="absolute bottom-10 right-24 h-[260px] w-[520px] rounded-full bg-white/5 blur-3xl"></div>
  <div class="absolute inset-0 grid place-items-center"><span class="grid h-36 w-36 place-items-center rounded-full bg-white/10 text-white/80 ring-1 ring-white/20 backdrop-blur">{ic('play','h-14 w-14 translate-x-1')}</span></div>
  <!-- title bar -->
  <div class="absolute inset-x-0 top-0 flex items-center gap-4 bg-gradient-to-b from-black/60 to-transparent px-8 pb-10 pt-6">
    <span class="vid-yt flex items-center gap-2 rounded-lg bg-white/10 px-3 py-1.5 text-[20px] font-semibold text-white ring-1 ring-white/15">{ic('film','h-5 w-5')}Office playlist · 2 of 8</span>
    <span class="vid-off hidden items-center gap-2 rounded-lg bg-amber-400 px-3 py-1.5 text-[20px] font-bold text-zinc-950">{ic('wifioff','h-5 w-5')}Playing offline video</span>
    <p class="vid-yt truncate text-[24px] font-medium text-white/90">Health tips: Keeping your home safe from dengue</p>
    <p class="vid-off hidden truncate text-[24px] font-medium text-white/90">Welcome to the Provincial Social Welfare Office</p>
    <span class="ml-auto grid h-12 w-12 shrink-0 place-items-center rounded-full bg-black/40 text-white ring-1 ring-white/15" aria-label="Sound on"><span class="snd-on">{ic('volume','h-6 w-6')}</span><span class="snd-off hidden">{ic('mute','h-6 w-6')}</span></span>
  </div>
  <!-- progress -->
  <div class="absolute inset-x-8 bottom-6 flex items-center gap-4 text-[18px] text-white/70 tnum"><span>3:12</span><div class="h-1.5 flex-1 overflow-hidden rounded-full bg-white/20"><div class="h-full w-[42%] rounded-full bg-white/80"></div></div><span class="vid-yt">7:40</span><span class="vid-off hidden">4:32</span></div>
  <!-- calling banner -->
  <div class="call-banner absolute inset-x-0 bottom-0 hidden h-[30%] items-center gap-8 border-t-4 border-amber-400 bg-zinc-950/90 px-10 backdrop-blur" role="alert">
    <span class="h-full w-3 shrink-0 bg-amber-400"></span>
    <div class="min-w-0"><p class="text-[26px] font-bold uppercase tracking-[.18em] text-amber-300">Now calling</p>
      <p class="mt-1 whitespace-nowrap text-[88px] font-bold leading-none tracking-tight text-white tnum">MED-015 <span class="text-zinc-500">·</span> Counter 3</p></div>
    <span class="ml-auto rounded-xl bg-amber-400 px-4 py-2 text-[24px] font-bold uppercase tracking-wide text-zinc-950">Priority</span>
  </div>
</section>'''

steps = ''.join(f'<li class="flex items-center gap-4"><span class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-white/10 text-[24px] font-bold text-white">{i}</span><span class="text-[26px] font-medium leading-tight text-zinc-200">{t}</span></li>' for i,t in [(1,'Get a number at the kiosk'),(2,'Watch for your number'),(3,'Go to the counter shown')])

html = head('Queue display', '''html,body{height:100%} body{overflow:hidden}
.calling-card{box-shadow:0 0 0 4px rgba(251,191,36,.85)}
.st-calling .calling-card::after{content:"";position:absolute;inset:-4px;border-radius:30px;animation:pulse 2s ease-out infinite}
@keyframes pulse{0%{box-shadow:0 0 0 0 rgba(251,191,36,.55)}100%{box-shadow:0 0 0 26px rgba(251,191,36,0)}}
@media (prefers-reduced-motion: reduce){.st-calling .calling-card::after{animation:none;box-shadow:0 0 0 12px rgba(251,191,36,.25)}}
@keyframes tick{from{transform:translateX(0)}to{transform:translateX(-50%)}}
.ticker{animation:tick 60s linear infinite}
.st-calling .call-banner{display:flex} .st-calling .snd-on{display:none} .st-calling .snd-off{display:block}
.v-off .vid-yt{display:none} .v-off .vid-off{display:flex} .v-off p.vid-off,.v-off span.vid-off.tnum{display:block}
.conn-live .live-only{display:flex} .conn-live .rec-only{display:none} .conn-rec .live-only{display:none} .conn-rec .rec-only{display:flex}''') + f'''
<body id="tv" class="no-shell conn-live flex h-full flex-col bg-zinc-950 text-white">
<header class="flex h-[104px] shrink-0 items-center gap-5 px-12">
  <span class="grid h-12 w-12 place-items-center rounded-xl bg-white text-zinc-950" aria-hidden="true"><svg viewBox="0 0 24 24" class="h-7 w-7"><path fill="currentColor" d="M10.6 3.5h2.8L20 20.5h-3.3l-1.5-4.1H8.8l-1.5 4.1H4L10.6 3.5Zm-.8 10.2h4.4L12 7.6l-2.2 6.1Z"/></svg></span>
  <div class="leading-tight"><p class="text-[30px] font-bold tracking-tight">Provincial Social Welfare Office</p><p class="mt-0.5 text-[18px] text-zinc-400">Please proceed to the counter when your number is called</p></div>
  <div class="ml-auto flex items-baseline gap-4 leading-none"><p class="text-[20px] text-zinc-400">Tuesday, December 1, 2026</p><p class="text-[52px] font-bold tracking-tight tnum">9:44 <span class="text-[26px] font-semibold text-zinc-400">AM</span></p></div>
</header>
<main class="grid min-h-0 flex-1 grid-cols-[1150px_minmax(0,1fr)] gap-8 px-12 pb-6">
  <div class="flex min-h-0 min-w-0 flex-col gap-6">
    {video}
    <ol class="flex flex-1 items-center justify-between gap-6 rounded-[28px] bg-zinc-900 px-10 ring-1 ring-white/10" aria-label="How the queue works">{steps}</ol>
  </div>
  <aside class="flex min-h-0 min-w-0 flex-col gap-5">
    <section class="calling-card relative shrink-0 rounded-[28px] bg-white px-8 py-6 text-zinc-950" aria-live="assertive" aria-label="Now calling MED-015 at Counter 3">
      <div class="flex items-center justify-between"><p class="flex items-center gap-3 text-[24px] font-bold uppercase tracking-[.16em] text-amber-700"><span class="h-4 w-4 rounded-full bg-amber-500"></span>Now calling</p><span class="rounded-lg bg-amber-400 px-3 py-1 text-[20px] font-bold uppercase tracking-wide">Priority</span></div>
      <p class="mt-3 whitespace-nowrap text-[104px] font-bold leading-[.9] tracking-tight tnum">MED-015</p>
      <p class="mt-3 flex items-center gap-3 text-[28px] font-medium text-zinc-500">{ic('arrowr','h-7 w-7 text-amber-600')}Go to <span class="text-[40px] font-bold leading-none text-zinc-950">Counter 3</span></p>
    </section>
    <section class="min-h-0 shrink-0">
      <h2 class="mb-2 text-[20px] font-semibold uppercase tracking-[.18em] text-zinc-400">Now serving</h2>
      <ol class="overflow-hidden rounded-[24px] bg-zinc-900 ring-1 ring-white/10">{srows}</ol>
    </section>
    <section class="flex min-h-0 flex-1 flex-col">
      <h2 class="mb-2 flex items-center justify-between text-[20px] font-semibold uppercase tracking-[.18em] text-zinc-400">Next in line<span class="flex items-center gap-2 text-[16px] font-medium normal-case tracking-normal"><span class="rounded bg-amber-400 px-1.5 text-[14px] font-bold text-zinc-950">P</span>Priority</span></h2>
      <ol class="grid grid-cols-2 gap-3">{nl}</ol>
    </section>
  </aside>
</main>
<footer class="relative flex h-[64px] shrink-0 items-center bg-white text-zinc-950">
  <div class="flex h-full shrink-0 items-center gap-3 bg-zinc-950 px-8 text-[22px] font-bold text-white ring-1 ring-white/10">{ic('megaphone','h-6 w-6')}Announcements</div>
  <div class="relative min-w-0 flex-1 overflow-hidden"><div class="ticker flex w-max gap-16 whitespace-nowrap pl-10 text-[24px] font-medium">
    <span>Bring a valid ID and your documents when your number is called.</span><span>·</span><span>Medical assistance requests close at 3:00 PM today.</span><span>·</span><span>Priority lane is for senior citizens, PWD and pregnant women.</span><span>·</span>
    <span>Bring a valid ID and your documents when your number is called.</span><span>·</span><span>Medical assistance requests close at 3:00 PM today.</span><span>·</span><span>Priority lane is for senior citizens, PWD and pregnant women.</span><span>·</span></div></div>
  <div class="flex h-full shrink-0 items-center gap-2 bg-white px-6 text-[16px] font-medium text-zinc-500" role="status" aria-live="polite">
    <span class="live-only items-center gap-2"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span>Live</span>
    <span class="rec-only items-center gap-2 text-amber-700"><span class="h-2.5 w-2.5 animate-pulse rounded-full bg-amber-500"></span>Reconnecting… showing last update 9:43 AM</span>
  </div>
</footer>
<script>
const q = new URLSearchParams(location.search), tv = document.getElementById('tv');
if (q.get('state') === 'calling') tv.classList.add('st-calling');
if (q.get('video') === 'offline') tv.classList.add('v-off');
if (q.get('conn') === 'reconnecting') tv.classList.replace('conn-live','conn-rec');
</script>
</body></html>'''
html = re.sub(r'\b(MED|BUR|EDU|FIN|INQ)-(\d{3})', r'\1&#8209;\2', html)
open('../queue-display.html','w').write(html)
