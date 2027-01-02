"""Run against the local Next production build with the bundled Cheetah project."""
from playwright.sync_api import sync_playwright
import json
with sync_playwright() as p:
 b=p.chromium.launch(executable_path='/usr/bin/chromium',args=['--disable-webgl','--no-sandbox'])
 for width,fail in [(390,False),(1440,False),(390,True)]:
  t=b.new_page(viewport={'width':width,'height':880},reduced_motion='reduce')
  t.set_default_timeout(7000)
  t.add_init_script("""window.shift=0;new PerformanceObserver(l=>l.getEntries().forEach(e=>{if (!e.hadRecentInput) window.shift+=e.value})).observe({type:'layout-shift',buffered:true})""")
  t.context.add_cookies([dict(name='studio_measure',value='no',url='http://127.0.0.1:3123')])
  if fail:t.route('**/cheetah-showcase*.webp*',lambda r:r.abort())
  t.goto('http://127.0.0.1:3123/portfolio/cheetah-enterprise',wait_until='domcontentloaded')
  t.wait_for_timeout(1350)
  img=t.locator('.case-figure img').first
  img.scroll_into_view_if_needed()
  t.wait_for_function("() => document.querySelector('.case-figure img')?.naturalWidth > 0")
  t.wait_for_timeout(400)
  print(width,fail,img.evaluate("e=>[e.currentSrc,e.naturalWidth,e.width,performance.getEntriesByName(e.currentSrc).at(-1)?.transferSize,window.shift]"),flush=True)
  assert img.evaluate('e=>e.complete&&e.naturalWidth>0')
  assert t.evaluate('window.shift')<0.1
  assert img.evaluate("e=>Boolean(e.width && e.height && e.getAttribute('width') && e.getAttribute('height'))")
  assert ('.jpg' in img.evaluate('e=>e.currentSrc'))==fail
  assert t.locator('meta[property="og:image"]').first.get_attribute('content')==t.locator('meta[name="twitter:image"]').first.get_attribute('content')
  schema=json.loads(t.locator('article script[type="application/ld+json"]').first.inner_text())
  assert schema['headline']==t.locator('article h1').first.inner_text()=='Cheetah'
  t.close()
 b.close()
