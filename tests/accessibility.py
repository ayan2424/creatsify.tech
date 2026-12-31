"""Run against a local Next production build with Python Playwright and a local axe-core bundle."""
import os
from playwright.sync_api import sync_playwright, expect

base = 'http://127.0.0.1:3123'
pages = '/ /portfolio /services /contact /support /admin/login /client /privacy /reviews /software /packages /about'
with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=os.getenv('CHROME_PATH'), args=['--disable-webgl'])
    page = browser.new_page(reduced_motion='reduce')
    page.route('**/*', lambda route: route.continue_() if route.request.url.startswith(base + '/') else route.abort())
    page.context.add_cookies([dict(name='studio_measure', value='no', url=base)])
    errors = []
    page.on('pageerror', lambda error: errors.append(str(error)))
    for theme, width in [('light', 1280), ('dark', 390)]:
        page.goto(base + '/offline.html')
        for key in ('creatsify-theme', 'creatsify-admin-theme'):
            page.evaluate('args => localStorage.setItem(...args)', [key, theme])
        page.set_viewport_size(dict(width=width, height=900))
        for path in pages.split():
            assert page.goto(base + path, wait_until='domcontentloaded').ok
            page.evaluate('document.fonts.ready')
            page.add_script_tag(path=os.environ['AXE_PATH'])
            issues = page.evaluate("""async () => (await axe.run({
                runOnly: {type:'tag', values:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']}
            })).violations.map(v => [v.id, v.nodes.map(n => n.target)])""")
            print(theme, path, issues, flush=True)
            if issues:
                errors.append((theme, path, issues))
    page.goto(base + '/')
    button = page.get_by_role('button', name='Toggle navigation menu')
    button.press('Enter')
    expect(page.locator('#mobileDrawerClose')).to_be_focused()
    page.keyboard.press('Escape')
    expect(button).to_be_focused()
    assert 'Web & SaaS services' in page.locator('main').aria_snapshot()
    browser.close()
    assert not errors, errors
