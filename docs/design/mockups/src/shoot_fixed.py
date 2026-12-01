# Fixed-size (non full-page) screenshots for kiosk / TV screens.
import sys, asyncio
from playwright.async_api import async_playwright
BASE='file:///workspace/ams/design/mockups/'
async def main():
    async with async_playwright() as p:
        b = await p.chromium.launch(executable_path='/usr/bin/google-chrome', args=['--no-sandbox'])
        for job in sys.argv[1:]:
            f,out,w,h,q = job.split('|')
            pg = await b.new_page(viewport={'width':int(w),'height':int(h)})
            await pg.goto(BASE+f+(('?'+q) if q else ''), wait_until='networkidle')
            await pg.wait_for_timeout(800)
            await pg.screenshot(path='/workspace/ams/design/mockups/png/'+out)
            await pg.close(); print('shot', out)
        await b.close()
asyncio.run(main())
