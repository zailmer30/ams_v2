from common import *

steps = [('Client','Personal details','done-current'),('Beneficiary','Who receives aid',''),('Family','Household members',''),('Sector & Assistance','Category, aid, amount',''),('Intake info','Type, source, records',''),('Review','Check and submit','')]
sh = ''
for i,(n,d,st) in enumerate(steps):
    cur = i==0
    num = f'<span class="grid h-7 w-7 shrink-0 place-items-center rounded-full text-xs font-semibold {"bg-zinc-950 text-white ring-4 ring-zinc-950/10" if cur else "border border-zinc-300 bg-white text-zinc-500"}">{i+1}</span>'
    line = '' if i==len(steps)-1 else '<span class="mx-3 hidden h-px flex-1 bg-zinc-200 xl:block" aria-hidden="true"></span>'
    sh += f'<li class="flex flex-1 items-center" {"aria-current=step" if cur else ""}><div class="flex items-center gap-2.5">{num}<div class="leading-tight"><p class="whitespace-nowrap text-[13px] font-semibold {"text-zinc-950" if cur else "text-zinc-500"}">{n}</p><p class="mt-0.5 whitespace-nowrap text-[11.5px] text-zinc-400">{d}</p></div></div>{line}</li>'

sh_rev = ''
for i,(n,d,st) in enumerate(steps):
    cur = i==5
    num = (f'<span class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-zinc-950 text-white ring-4 ring-zinc-950/10 text-xs font-semibold">{i+1}</span>' if cur else f'<span class="grid h-7 w-7 shrink-0 place-items-center rounded-full border border-zinc-900 bg-white text-zinc-900">{ic("check","h-3.5 w-3.5")}</span>')
    line = '' if i==len(steps)-1 else '<span class="mx-3 hidden h-px flex-1 bg-zinc-900 xl:block" aria-hidden="true"></span>'
    sh_rev += f'<li class="flex flex-1 items-center" {"aria-current=step" if cur else ""}><a href="#rv-{i}" class="flex items-center gap-2.5 rounded-lg">{num}<div class="leading-tight"><p class="whitespace-nowrap text-[13px] font-semibold text-zinc-950">{n}</p><p class="mt-0.5 whitespace-nowrap text-[11.5px] {"text-zinc-400" if cur else "text-emerald-700"}">{d if cur else "Complete"}</p></div></a>{line}</li>'

def label(t, req=False, fid='', hint=''):
    r = '<span class="text-red-600" aria-hidden="true">*</span><span class="sr-only">(required)</span>' if req else '<span class="ml-1 text-[11px] font-normal text-zinc-400">Optional</span>'
    h = f'<span class="ml-auto text-[11.5px] font-normal text-zinc-400">{hint}</span>' if hint else ''
    return f'<label for="{fid}" class="mb-1.5 flex items-baseline gap-0.5 text-[13px] font-medium text-zinc-800">{t}{r}{h}</label>'

def section(icon, title, desc, body, extra=''):
    return f'''<section class="card" aria-labelledby="h-{title[:4]}">
  <div class="flex items-start gap-3 border-b border-zinc-100 px-5 py-4"><span class="grid h-8 w-8 place-items-center rounded-lg border border-zinc-200 text-zinc-600">{ic(icon)}</span><div><h2 id="h-{title[:4]}" class="text-sm font-semibold text-zinc-900">{title}</h2><p class="mt-0.5 text-xs text-zinc-500">{desc}</p></div>{extra}</div>
  <div class="p-5">{body}</div></section>'''

personal = f'''<div class="grid gap-x-4 gap-y-5 sm:grid-cols-2 xl:grid-cols-12">
  <div class="xl:col-span-4">{label('Last name',True,'ln')}<input id="ln" class="field" value="Dela Cruz" autocomplete="family-name" required></div>
  <div class="xl:col-span-4">{label('First name',True,'fn')}<input id="fn" class="field" value="Rosalinda" autocomplete="given-name" required></div>
  <div class="xl:col-span-4">{label('Middle name',False,'mn')}<input id="mn" class="field is-focus" value="Magbanua" autocomplete="additional-name"></div>
  <div class="xl:col-span-2">{label('Suffix',False,'sx')}<select id="sx" class="field"><option>None</option><option>Jr.</option><option>Sr.</option><option>II</option><option>III</option></select></div>
  <div class="xl:col-span-4">{label('Birth date',True,'bd','Age 46')}<div class="relative"><input id="bd" class="field !pr-9 tnum" value="03/14/1980" inputmode="numeric" placeholder="MM/DD/YYYY"><span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-zinc-400">{ic('cal')}</span></div></div>
  <fieldset class="xl:col-span-3"><legend class="mb-1.5 text-[13px] font-medium text-zinc-800">Sex<span class="text-red-600" aria-hidden="true">*</span></legend>
    <div class="grid h-10 grid-cols-2 gap-1 rounded-lg bg-zinc-100 p-1" role="radiogroup">
      <label class="grid cursor-pointer place-items-center rounded-md text-[13px] font-medium text-zinc-500"><input type="radio" name="sex" class="sr-only">Male</label>
      <label class="grid cursor-pointer place-items-center rounded-md bg-white text-[13px] font-semibold text-zinc-950 shadow-sm ring-1 ring-zinc-200"><input type="radio" name="sex" class="sr-only" checked>Female</label></div></fieldset>
  <div class="xl:col-span-3">{label('Civil status',True,'cs')}<select id="cs" class="field"><option>Married</option><option>Single</option><option>Widowed</option><option>Separated</option></select></div>
  <div class="xl:col-span-6">{label('Mobile number',True,'mob')}
    <div class="relative"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[13px] text-zinc-500">+63</span><input id="mob" class="field !pl-11 tnum" value="917 123 45" inputmode="tel" aria-invalid="true" aria-describedby="mob-err"><span class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-red-600">{ic('alert')}</span></div>
    <p id="mob-err" class="mt-1.5 flex items-center gap-1 text-xs font-medium text-red-600">Enter all 10 digits after +63, e.g. 917 123 4567.</p></div>
  <div class="xl:col-span-6">{label('Email',False,'em')}<input id="em" class="field" placeholder="name@example.com" type="email" autocomplete="email"></div>
</div>'''

address = f'''<div class="grid gap-x-4 gap-y-5 sm:grid-cols-2 xl:grid-cols-12">
  <div class="xl:col-span-4">{label('Province',True,'pv')}<select id="pv" class="field" disabled><option>Davao del Sur</option></select><p class="mt-1.5 text-xs text-zinc-500">Fixed for this office.</p></div>
  <div class="xl:col-span-4">{label('City / Municipality',True,'mu')}<select id="mu" class="field" onchange="fillBrgy()" aria-controls="br"></select></div>
  <div class="xl:col-span-4">{label('Barangay',True,'br')}<select id="br" class="field"></select><p id="br-help" class="mt-1.5 flex items-center gap-1 text-xs text-zinc-500" aria-live="polite"></p></div>
  <div class="sm:col-span-2 xl:col-span-12">{label('Street, house no. or purok',False,'st')}<input id="st" class="field" value="Purok 3, Rizal St." autocomplete="address-line1"></div>
</div>'''

livelihood = f'''<div class="grid gap-x-4 gap-y-5 sm:grid-cols-2">
  <div>{label('Occupation',False,'oc')}<input id="oc" class="field" value="Market vendor"></div>
  <div>{label('Monthly income',False,'inc')}<div class="relative"><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-[13px] text-zinc-500">₱</span><input id="inc" class="field !pl-7 tnum" value="8,500.00" inputmode="decimal"></div></div>
</div>'''

def opt(title, desc, checked):
    return f'''<label class="flex cursor-pointer items-start gap-3 rounded-xl border p-4 {"border-zinc-900 bg-zinc-50 ring-1 ring-zinc-900" if checked else "border-zinc-200 hover:border-zinc-300"}">
  <input type="radio" name="isben" {"checked" if checked else ""} class="mt-0.5 h-4 w-4 accent-zinc-900"><span><span class="block text-[13px] font-semibold text-zinc-900">{title}</span><span class="mt-0.5 block text-xs text-zinc-500">{desc}</span></span></label>'''
relation = f'''<fieldset><legend class="mb-3 text-[13px] font-medium text-zinc-800">Who is the assistance for?<span class="text-red-600" aria-hidden="true">*</span></legend>
  <div class="grid gap-3 sm:grid-cols-2">{opt('The client','The client is also the beneficiary. The Beneficiary step will be skipped.',False)}{opt('Someone else','You will enter the beneficiary on the next step.',True)}</div></fieldset>
  <div class="mt-5 max-w-sm">{label('Relationship to beneficiary',True,'rel')}<select id="rel" class="field"><option>Parent</option><option>Spouse</option><option>Child</option><option>Sibling</option><option>Relative</option><option>Other</option></select></div>'''

dup = f'''<div class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-4 sm:flex-row sm:items-center">
  <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-zinc-100 text-zinc-600">{ic('search')}</span>
  <div class="flex-1"><p class="text-[13px] font-semibold text-zinc-900">Returning client?</p><p class="text-xs text-zinc-500">Search existing records first. Picking one fills this step and keeps their assistance history together.</p></div>
  <label class="relative w-full sm:w-72"><span class="sr-only">Find existing client</span><span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-zinc-400">{ic('search')}</span><input class="field !h-9 !pl-9 text-[13px]" placeholder="Name or mobile number"></label>
</div>'''

summary = f'''<aside class="space-y-4 lg:sticky lg:top-6" aria-label="Intake summary">
  <div class="card p-5">
    <div class="flex items-center justify-between"><p class="text-[11px] font-medium uppercase tracking-[.08em] text-zinc-400">Intake summary</p>{pill('Draft')}</div>
    <div class="mt-4 flex items-center gap-3"><span class="grid h-11 w-11 place-items-center rounded-full bg-zinc-900 text-sm font-semibold text-white">RD</span>
      <div class="min-w-0"><p class="truncate text-[15px] font-semibold text-zinc-950">Rosalinda M. Dela Cruz</p><p class="text-xs text-zinc-500">Female · 46 · Married</p></div></div>
    <dl class="mt-4 space-y-2.5 border-t border-zinc-100 pt-4 text-[13px]">
      <div class="flex gap-2.5">{ic('pin','h-4 w-4 mt-0.5 text-zinc-400')}<dd class="text-zinc-700"><span id="sum-addr">Purok 3, Rizal St., Matti, Digos City</span></dd></div>
      <div class="flex gap-2.5">{ic('phone','h-4 w-4 mt-0.5 text-zinc-400')}<dd class="text-red-600">Mobile number incomplete</dd></div>
      <div class="flex gap-2.5">{ic('brief','h-4 w-4 mt-0.5 text-zinc-400')}<dd class="text-zinc-700">Market vendor · ₱8,500/mo</dd></div>
      <div class="flex gap-2.5">{ic('users','h-4 w-4 mt-0.5 text-zinc-400')}<dd class="text-zinc-700">For someone else · Parent</dd></div>
    </dl>
  </div>
  <div class="card p-5">
    <div class="flex items-center justify-between"><p class="text-[13px] font-semibold text-zinc-900">Progress</p><p class="text-xs text-zinc-500 tnum">1 of 6 steps</p></div>
    <div class="mt-3 h-1.5 overflow-hidden rounded-full bg-zinc-100" role="progressbar" aria-valuenow="14" aria-valuemin="0" aria-valuemax="100" aria-label="Form progress"><div class="h-full w-[14%] rounded-full bg-zinc-900"></div></div>
    <ul class="mt-4 space-y-2.5 text-[13px]">
      <li class="flex items-center gap-2.5"><span class="grid h-5 w-5 place-items-center rounded-full bg-red-50 text-red-600 ring-1 ring-red-200">{ic('alert','h-3 w-3')}</span><span class="flex-1 font-medium text-zinc-900">Client</span><span class="text-xs text-red-600">1 to fix</span></li>
      <li class="flex items-center gap-2.5"><span class="h-5 w-5 rounded-full border border-zinc-300"></span><span class="flex-1 text-zinc-600">Beneficiary</span><span class="text-xs text-zinc-400">Required</span></li>
      <li class="flex items-center gap-2.5"><span class="h-5 w-5 rounded-full border border-zinc-300"></span><span class="flex-1 text-zinc-600">Family</span><span class="text-xs text-zinc-400">Optional</span></li>
      <li class="flex items-center gap-2.5"><span class="h-5 w-5 rounded-full border border-zinc-300"></span><span class="flex-1 text-zinc-600">Sector & Assistance</span></li>
      <li class="flex items-center gap-2.5"><span class="h-5 w-5 rounded-full border border-zinc-300"></span><span class="flex-1 text-zinc-600">Intake info</span></li>
      <li class="flex items-center gap-2.5"><span class="h-5 w-5 rounded-full border border-zinc-300"></span><span class="flex-1 text-zinc-600">Review</span></li>
    </ul>
  </div>
  <div class="rounded-xl border border-zinc-200 bg-white/60 p-4 text-xs text-zinc-500">
    <p class="flex items-center gap-2 font-medium text-zinc-700">{ic('kbd','h-4 w-4')}Shortcuts</p>
    <p class="mt-2 flex justify-between"><span>Next step</span><kbd class="rounded border border-zinc-200 bg-white px-1.5 font-sans text-[10.5px]">Ctrl ↵</kbd></p>
    <p class="mt-1.5 flex justify-between"><span>Save draft</span><kbd class="rounded border border-zinc-200 bg-white px-1.5 font-sans text-[10.5px]">Ctrl S</kbd></p>
    <p class="mt-3 flex gap-2 border-t border-zinc-200 pt-3">{ic('shield','h-4 w-4 text-zinc-400')}<span>Personal data is protected under the Data Privacy Act of 2012 (RA 10173). Contact details and birth date are stored encrypted.</span></p>
  </div>
</aside>'''

actions = f'''<span class="flex items-center gap-1.5 text-xs text-zinc-500">{ic('checkc','h-3.5 w-3.5 text-emerald-600')}Draft saved 9:02 AM</span>
<a href="intakes-list.html" class="btn btn-ghost">Cancel</a>'''


def dl(items, cols='sm:grid-cols-2 xl:grid-cols-4'):
    return f'<dl class="grid gap-x-6 gap-y-4 {cols}">' + ''.join(f'<div class="{"sm:col-span-2" if wide else ""}"><dt class="text-xs text-zinc-500">{k}</dt><dd class="mt-1 text-[13px] font-medium text-zinc-900 {"tnum" if any(ch.isdigit() for ch in v) else ""}">{v}</dd></div>' for k,v,wide in items) + '</dl>'
def rsec(i, icon, title, body, step):
    return f"""<section id="rv-{i}" class="card" aria-labelledby="rvh-{i}">
  <div class="flex items-center gap-3 border-b border-zinc-100 px-5 py-3.5"><span class="grid h-8 w-8 place-items-center rounded-lg border border-zinc-200 text-zinc-600">{ic(icon)}</span><h2 id="rvh-{i}" class="text-sm font-semibold text-zinc-900">{title}</h2>
    <span class="ml-2 inline-flex items-center gap-1 text-xs text-emerald-700">{ic('checkc','h-3.5 w-3.5')}Complete</span>
    <a href="?step={step}" class="btn btn-ghost btn-sm ml-auto" aria-label="Edit {title}">{ic('pencil','h-3.5 w-3.5')}Edit</a></div>
  <div class="p-5">{body}</div></section>"""
def chips(xs): return '<div class="flex flex-wrap gap-1.5">' + ''.join(f'<span class="rounded-md border border-zinc-200 bg-zinc-50 px-2 py-0.5 text-xs font-medium text-zinc-700">{x}</span>' for x in xs) + '</div>'

rv_client = dl([('Full name','Rosalinda Magbanua Dela Cruz',True),('Birth date','Mar 14, 1980 · 46 yrs',False),('Sex','Female',False),
 ('Civil status','Married',False),('Mobile number','+63 917 123 4567',False),('Email','—',False),('Relationship to beneficiary','Parent',False),
 ('Address','Purok 3, Rizal St., Matti, Digos City, Davao del Sur',True),('Occupation','Market vendor',False),('Monthly income','₱8,500.00',False)])
rv_ben = dl([('Full name','Joshua Magbanua Dela Cruz',True),('Birth date','Jun 2, 2009 · 17 yrs',False),('Sex','Male',False),
 ('Civil status','Single',False),('Occupation','Student',False),('Contact number','—',False),('Address','Same as client',False)])
fam = [('Ramon B. Dela Cruz','Husband','Male','Married','High school graduate','Tricycle driver','₱7,000.00'),('Joshua M. Dela Cruz','Son','Male','Single','Senior high (Grade 11)','Student','—'),('Angela M. Dela Cruz','Daughter','Female','Single','Elementary (Grade 5)','Student','—')]
rv_fam = '<div class="overflow-x-auto"><table class="w-full whitespace-nowrap text-[13px]"><thead class="text-left text-[11px] uppercase tracking-wide text-zinc-500"><tr><th class="pb-2 pr-4 font-medium">Name</th><th class="pb-2 pr-4 font-medium">Relationship</th><th class="pb-2 pr-4 font-medium">Sex</th><th class="pb-2 pr-4 font-medium">Civil status</th><th class="pb-2 pr-4 font-medium">Education</th><th class="pb-2 pr-4 font-medium">Occupation</th><th class="pb-2 text-right font-medium">Income</th></tr></thead><tbody>' + ''.join(f'<tr class="border-t border-zinc-100"><td class="py-2.5 pr-4 font-medium text-zinc-900">{a}</td><td class="py-2.5 pr-4 text-zinc-600">{b}</td><td class="py-2.5 pr-4 text-zinc-600">{c}</td><td class="py-2.5 pr-4 text-zinc-600">{d}</td><td class="py-2.5 pr-4 text-zinc-600">{e}</td><td class="py-2.5 pr-4 text-zinc-600">{f}</td><td class="py-2.5 text-right text-zinc-900 tnum">{g}</td></tr>' for a,b,c,d,e,f,g in fam) + '</tbody></table></div><p class="mt-3 border-t border-zinc-100 pt-3 text-xs text-zinc-500">3 household members · combined monthly income <b class="font-semibold text-zinc-900 tnum">₱15,500.00</b></p>'
rv_sec = f"""<div class="grid gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
  <div class="sm:col-span-2"><p class="text-xs text-zinc-500">Client sector</p><div class="mt-1.5">{chips(["4P's Beneficiary"])}</div></div>
  <div><p class="text-xs text-zinc-500">Type of disability</p><p class="mt-1 text-[13px] font-medium text-zinc-900">None</p></div>
  <div><p class="text-xs text-zinc-500">Assistance</p><p class="mt-1 text-[13px] font-medium text-zinc-900">Medical</p></div>
  <div class="sm:col-span-2"><p class="text-xs text-zinc-500">Payee</p><p class="mt-1 text-[13px] font-medium text-zinc-900">Davao del Sur Provincial Hospital</p></div>
  <div><p class="text-xs text-zinc-500">Illness / diagnosis</p><p class="mt-1 text-[13px] font-medium text-zinc-900">Dengue fever</p></div>
  <div><p class="text-xs text-zinc-500">Total bill amount</p><p class="mt-1 text-[13px] font-medium text-zinc-900 tnum">₱48,500.00</p></div>
  <div class="sm:col-span-2"><p class="text-xs text-zinc-500">Fund source</p><p class="mt-1 text-[13px] font-medium text-zinc-900">AICS – Provincial Fund</p></div>
  <div><p class="text-xs text-zinc-500">Reviewer</p><p class="mt-1 text-[13px] font-medium text-zinc-900">Liza P. Garcia</p></div>
  <div class="rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2"><p class="text-xs text-zinc-500">Assistance amount</p><p class="mt-0.5 text-lg font-semibold tracking-tight text-zinc-950 tnum">₱15,000.00</p></div>
</div>"""
rv_info = f"""<div class="grid gap-x-6 gap-y-4 sm:grid-cols-2 xl:grid-cols-4">
  <div><p class="text-xs text-zinc-500">Intake type</p><p class="mt-1 text-[13px] font-medium text-zinc-900">Guarantee Letter</p></div>
  <div><p class="text-xs text-zinc-500">Intake source</p><p class="mt-1 text-[13px] font-medium text-zinc-900">Walk-in</p></div>
  <div><p class="text-xs text-zinc-500">Material assistance</p><p class="mt-1 text-[13px] font-medium text-zinc-900">None</p></div>
  <div><p class="text-xs text-zinc-500">Psychosocial support</p><p class="mt-1 text-[13px] font-medium text-zinc-900">Psychosocial First Aid</p></div>
  <div class="sm:col-span-2 xl:col-span-4"><p class="text-xs text-zinc-500">Intake records attached <span class="text-zinc-400 tnum">(4)</span></p><div class="mt-1.5">{chips(['General Intake Sheet','Valid ID','Medical Abstract','Statement of Account'])}</div></div>
</div>"""
consent = f"""<section class="card p-5" aria-labelledby="cons-h">
  <h2 id="cons-h" class="flex items-center gap-2 text-sm font-semibold text-zinc-900">{ic('shield','h-4 w-4 text-zinc-500')}Consent and confirmation</h2>
  <div class="mt-4 space-y-3">
    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-zinc-900 bg-zinc-50 p-4 ring-1 ring-zinc-900"><input type="checkbox" checked required class="mt-0.5 h-4 w-4 shrink-0 accent-zinc-900" aria-describedby="cons-d"><span><span class="block text-[13px] font-semibold text-zinc-900">The client gave data privacy consent<span class="text-red-600" aria-hidden="true">*</span></span><span id="cons-d" class="mt-0.5 block text-xs leading-5 text-zinc-500">I informed the client why their personal data is collected, how it is used and stored, and they agreed to its processing under the Data Privacy Act of 2012 (RA 10173).</span></span></label>
    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-zinc-200 p-4"><input type="checkbox" checked class="mt-0.5 h-4 w-4 shrink-0 accent-zinc-900"><span><span class="block text-[13px] font-semibold text-zinc-900">The information above is accurate and complete</span><span class="mt-0.5 block text-xs text-zinc-500">Recorded as encoded by Maria Santos on Dec 1, 2026.</span></span></label>
  </div>
</section>"""
rv_side = f"""<aside class="space-y-4 lg:sticky lg:top-6" aria-label="Submission summary">
  <div class="card p-5">
    <div class="flex items-center justify-between"><p class="text-[11px] font-medium uppercase tracking-[.08em] text-zinc-400">Ready to submit</p>{pill('Draft')}</div>
    <p class="mt-3 text-xs text-zinc-500">Assistance amount</p><p class="text-[26px] font-semibold tracking-tight text-zinc-950 tnum">₱15,000.00</p>
    <p class="mt-0.5 text-xs text-zinc-500">Guarantee Letter · Medical · AICS – Provincial Fund</p>
    <ul class="mt-4 space-y-2.5 border-t border-zinc-100 pt-4 text-[13px]">""" + ''.join(f'<li class="flex items-center gap-2.5"><span class="grid h-5 w-5 place-items-center rounded-full bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200">{ic("check","h-3 w-3")}</span><span class="flex-1 text-zinc-800">{n}</span><a href="#rv-{i}" class="text-xs text-zinc-500 hover:text-zinc-900">View</a></li>' for i,n in enumerate(['Client','Beneficiary','Family','Sector & Assistance','Intake info'])) + f"""</ul>
  </div>
  <div class="card p-5 text-[13px]">
    <p class="font-semibold text-zinc-900">What happens next</p>
    <ol class="mt-3 space-y-3 text-zinc-600">
      <li class="flex gap-3"><span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-zinc-100 text-[11px] font-semibold text-zinc-600">1</span><span>Status changes to {pill('For review')} and the control number <b class="font-medium text-zinc-900 tnum">2026-12-0001</b> is assigned.</span></li>
      <li class="flex gap-3"><span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-zinc-100 text-[11px] font-semibold text-zinc-600">2</span><span>Liza P. Garcia is notified to approve or return it.</span></li>
      <li class="flex gap-3"><span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-zinc-100 text-[11px] font-semibold text-zinc-600">3</span><span>You can’t edit it while it’s in review unless it’s returned.</span></li>
    </ol>
  </div>
</aside>"""
review_main = f"""<div data-variant="review" hidden>
<main id="main-review" class="px-4 pb-8 pt-3 lg:px-8">
  <nav aria-label="Intake steps" class="card mb-5 px-5 py-4">
    <ol class="hidden items-center gap-3 md:grid md:grid-cols-3 md:gap-y-4 xl:flex xl:gap-0">{sh_rev}</ol>
    <div class="md:hidden"><div class="flex items-center justify-between text-[13px]"><p class="font-semibold text-zinc-900">Step 6 of 6 · Review</p><p class="text-zinc-500">All steps complete</p></div><div class="mt-2 h-1.5 rounded-full bg-zinc-900"></div></div>
  </nav>
  <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
    <div class="space-y-5">
      <div role="status" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-[13px] text-emerald-900">{ic('checkc','h-4 w-4 mt-0.5')}<p><b class="font-semibold">Everything required is filled in.</b> Check the details below, then submit the intake for review.</p></div>
      {rsec(0,'user','Client',rv_client,'client')}
      {rsec(1,'users','Beneficiary',rv_ben,'beneficiary')}
      {rsec(2,'users','Family',rv_fam,'family')}
      {rsec(3,'heart','Sector & Assistance',rv_sec,'sector')}
      {rsec(4,'clip','Intake info',rv_info,'intake')}
      {consent}
    </div>
    {rv_side}
  </div>
</main>
<footer data-sticky-footer class="sticky bottom-0 z-20 border-t border-zinc-200 bg-white/95 backdrop-blur">
  <div class="flex items-center gap-2 px-4 py-3 lg:px-8">
    <a href="?step=intake" class="btn btn-outline">{ic('arrowl')}<span class="hidden sm:inline">Back</span></a>
    <p class="hidden text-xs text-zinc-500 md:block md:pl-2">Step 6 of 6 · <span class="text-zinc-700">Review</span></p>
    <div class="ml-auto flex items-center gap-2"><button class="btn btn-outline">{ic('save')}Save as draft</button><button class="btn btn-primary">{ic('check')}Submit for review</button></div>
  </div>
</footer>
</div>"""

html = head('New intake') + f'''
<body class="bg-[#F4F4F5] text-zinc-900">
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:left-3 focus:top-3 focus:z-[60] btn btn-outline">Skip to content</a>
{sidebar('General Intakes')}
<div class="lg:pl-60">
{topbar('New intake','Control number is assigned when the intake is submitted.', actions, crumbs=['General Intakes','New intake'])}
<div data-variant="client">
<main id="main" class="px-4 pb-8 pt-3 lg:px-8">
  <nav aria-label="Intake steps" class="card mb-5 px-5 py-4">
    <ol class="hidden items-center gap-3 md:grid md:grid-cols-3 md:gap-y-4 xl:flex xl:gap-0">{sh}</ol>
    <div class="md:hidden"><div class="flex items-center justify-between text-[13px]"><p class="font-semibold text-zinc-900">Step 1 of 6 · Client</p><p class="text-zinc-500">Next: Beneficiary</p></div><div class="mt-2 h-1.5 rounded-full bg-zinc-100"><div class="h-full w-1/6 rounded-full bg-zinc-900"></div></div></div>
  </nav>
  <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
    <form class="space-y-5" novalidate aria-describedby="form-err">
      <div id="form-err" role="alert" class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-[13px] text-red-800">{ic('alert','h-4 w-4 mt-0.5')}<p><b class="font-semibold">1 field needs attention</b> before you continue: <a href="#mob" class="font-medium underline underline-offset-2">Mobile number</a>.</p></div>
      {dup}
      {section('user','Personal information','Use the name exactly as it appears on a valid ID.', personal)}
      {section('pin','Address','Barangay options follow the selected city or municipality.', address)}
      {section('brief','Livelihood','Helps social workers assess eligibility.', livelihood)}
      {section('users','Beneficiary','Tell us who will receive the assistance.', relation)}
    </form>
    {summary}
  </div>
</main>
<footer data-sticky-footer class="sticky bottom-0 z-20 border-t border-zinc-200 bg-white/95 backdrop-blur">
  <div class="flex items-center gap-2 px-4 py-3 lg:px-8">
    <button class="btn btn-outline" disabled>{ic('arrowl')}<span class="hidden sm:inline">Back</span></button>
    <p class="hidden text-xs text-zinc-500 md:block md:pl-2">Step 1 of 6 · <span class="text-zinc-700">Client</span></p>
    <div class="ml-auto flex items-center gap-2"><button class="btn btn-outline">{ic('save')}Save draft</button><button class="btn btn-primary">Next: Beneficiary{ic('arrowr')}</button></div>
  </div>
</footer>
</div>
{review_main}
</div>
<script>
if (new URLSearchParams(location.search).get('step') === 'review') {{
  document.querySelector('[data-variant=client]').hidden = true; document.querySelector('[data-variant=review]').hidden = false;
  document.querySelector('a[href="#main"]').setAttribute('href','#main-review'); document.title = 'Review intake · AMS v2';
}}
const MUNI = {{
 'Digos City':['Aplaya','Balabag','Binaton','Cogon','Colorado','Dawis','Dulangan','Goma','Igpit','Kapatagan','Kiagot','Lungag','Mahayahay','Matti','Ruparan','San Agustin','San Jose','San Miguel','San Roque','Sinawilan','Soong','Tiguman','Tres de Mayo','Zone 1','Zone 2','Zone 3'],
 'Bansalan':['Alegre','Dolo','Managa','Poblacion','Tinongcop'], 'Hagonoy':['Balutakay','Guihing','Hagonoy Crossing','Poblacion','Sacub'],
 'Kiblawan':['Abnate','Kimlawis','Poblacion'], 'Magsaysay':['Bacungan','Poblacion','Tacul'], 'Malalag':['Bolton','Lourdes','Poblacion'],
 'Matanao':['Asbang','Kibuaya','Poblacion'], 'Padada':['Lower Malinao','Palili','Upper Limonzo'], 'Santa Cruz':['Astorga','Darong','Inawayan','Zone I','Zone II'], 'Sulop':['Balasinon','Poblacion','Tanwalang']
}};
const mu = document.getElementById('mu'), br = document.getElementById('br');
mu.innerHTML = Object.keys(MUNI).map(m=>`<option${{m==='Digos City'?' selected':''}}>${{m}}</option>`).join('');
function fillBrgy(sel){{ const list = MUNI[mu.value]; br.innerHTML = list.map(b=>`<option${{b===sel?' selected':''}}>${{b}}</option>`).join('');
  document.getElementById('br-help').textContent = `${{list.length}} barangays in ${{mu.value}}`; }}
fillBrgy('Matti');
document.addEventListener('keydown',e=>{{ if(e.ctrlKey && e.key==='s'){{ e.preventDefault(); }} }});
</script>
{SCRIPT_DRAWER}
</body></html>'''
open('../intake-wizard.html','w').write(html)
