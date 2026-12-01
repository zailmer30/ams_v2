import sys, asyncio
from playwright.async_api import async_playwright
BASE='file:///workspace/ams/design/mockups/'
JOBS=[a.split('|') for a in sys.argv[1:]]  # file|out|width|query
async def main():
    async with async_playwright() as p:
        b = await p.chromium.launch(executable_path='/usr/bin/google-chrome', args=['--no-sandbox'])
        for f,out,w,q in JOBS:
            w=int(w); mobile = w<500
            pg = await b.new_page(viewport={'width':w,'height':900 if not mobile else 844}, device_scale_factor=2 if mobile else 1)
            await pg.goto(BASE+f+(('?'+q) if q else ''), wait_until='networkidle')
            await pg.wait_for_timeout(700)
            h = await pg.evaluate('document.documentElement.scrollHeight')
            await pg.set_viewport_size({'width':w,'height':max(h, 900 if not mobile else 844)})
            await pg.wait_for_timeout(500)
            await pg.screenshot(path='/workspace/ams/design/mockups/png/'+out, full_page=True)
            await pg.close(); print('shot', out)
        await b.close()
asyncio.run(main())
