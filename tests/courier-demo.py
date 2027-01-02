"""Run against a local production build. No external provider or account required."""
from playwright.sync_api import sync_playwright, expect
import os
from pathlib import Path
base = 'http://127.0.0.1:3123'
with sync_playwright() as browser_api:
    browser = browser_api.chromium.launch(executable_path=os.getenv('CHROME_BIN','/usr/bin/chromium'),args=['--disable-webgl'])
    for edition, actions in [('enterprise',4), ('lite',3)]:
        page = browser.new_page(viewport={'width':390,'height':900}, reduced_motion='reduce',service_workers='block')
        page.context.add_cookies([dict(name='studio_measure',value='no',url=base)])
        page.set_default_timeout(8000)
        calls = []
        def inspect(route):
            if route.request.frame.parent_frame or not route.request.url.startswith(base+'/'):
                calls.append(route.request.url)
                return route.abort()
            return route.continue_()
        page.route('**/*',inspect)
        page.goto(base+'/portfolio/cheetah-'+edition+'#demo', wait_until='domcontentloaded')
        page.wait_for_timeout(650)
        panel=page.locator('#demo')
        expect(panel.locator('iframe')).to_have_count(0)
        calls.clear()
        panel.locator('summary').click()
        expect(panel.get_by_text('Assign a courier',exact=False)).to_be_visible()
        panel.locator('summary').click()
        panel.get_by_role('button',name='Try a delivery').click()
        iframe = panel.locator('iframe')
        expect(iframe).to_have_attribute('sandbox','allow-scripts')
        demo=iframe.content_frame
        button=demo.locator('#next')
        expect(button).to_have_text('Pick from bin A12' if actions==4 else 'Assign courier')
        assert demo.locator('body').evaluate('''() => {
          try { return parent.document.title; } catch { return self.origin === "null"; }
        }''') is True
        for width in (320,390,768,1440):
            page.set_viewport_size(dict(width=width,height=900))
            page.wait_for_timeout(150)
            assert demo.locator('body').evaluate('e=>e.scrollWidth<=innerWidth'),width
            assert page.evaluate('document.documentElement.scrollWidth<=innerWidth'),width
            if os.getenv('DEMO_SHOTS') and width in (390,1440):
                iframe.screenshot(path=Path(os.environ['DEMO_SHOTS'])/f'{edition}-{width}.png')
        for _ in range(actions):
            button.click()
        expect(button).to_be_disabled()
        expect(demo.locator('#count')).to_have_text('1 / 3 delivered')
        panel.get_by_role('button',name='Reset').click()
        expect(demo.locator('#count')).to_have_text('0 / 3 delivered')
        panel.get_by_role('button',name='Close').click()
        expect(iframe).to_have_count(0)
        assert not calls,calls
        print('PASS',edition,'opaque origin, no sends, mobile, workflow, reset, close')
        page.close()
    browser.close()
