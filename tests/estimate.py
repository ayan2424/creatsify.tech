"""Mobile estimate checks against a local build with mPDF installed and Turnstile disabled.

No contact request reaches the backend. tests/estimate.php checks the database transaction.
"""
import os
from playwright.sync_api import sync_playwright, expect

base = 'http://127.0.0.1:' + str(int(os.getenv('LOCAL_PORT', '3123')))
with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=os.getenv('CHROME_PATH'), args=['--disable-webgl'])
    page = browser.new_page(viewport={'width': 360, 'height': 800}, has_touch=True,
                            reduced_motion='reduce', service_workers='block')
    page.context.add_cookies([dict(name='studio_measure', value='no', url=base)])
    requests = []

    def handle(route):
        url = route.request.url
        if not url.startswith(base + '/'):
            return route.abort()
        if url == base + '/api/contact':
            requests.append(route.request.post_data_json)
            if len(requests) == 1:
                return route.abort('internetdisconnected')
            return route.fulfill(json={'success': True})
        return route.continue_()

    page.route('**/*', handle)
    page.goto(base + '/packages#scopeEstimator', wait_until='domcontentloaded')
    form = page.get_by_role('form', name='Project estimate')
    expect(form.locator('#seTotalPrice')).to_have_text('$425', timeout=15000)
    assert form.evaluate('node => node.scrollWidth <= node.clientWidth')
    form.get_by_label('What should we build?').fill('Booking dashboard')
    form.get_by_label('Preferred delivery window').fill('April')
    with page.expect_download() as download:
        form.get_by_role('button', name='Download PDF').tap()
    assert download.value.path().read_bytes().startswith(b'%PDF-')
    assert not requests
    form.get_by_role('button', name='Request a quote').tap()
    form.get_by_label('Your name').fill('Local test')
    form.get_by_label('Your email').fill('local@example.invalid')
    send = form.get_by_role('button', name='Send your brief')
    send.tap()
    expect(form.get_by_role('alert')).to_contain_text('Check your connection')
    expect(form.get_by_label('What should we build?')).to_have_value('Booking dashboard')
    send.tap()
    expect(form.get_by_role('status')).to_contain_text('Brief received')
    assert len(requests) == 2 and requests[0]['request_id'] == requests[1]['request_id']
    assert requests[1]['timeline'] == 'April' and requests[1]['estimate']['extras'] == ['web', 'brand']
    page.locator('#packages [data-package-choice]').first.tap()
    expect(form.get_by_role('combobox')).not_to_have_value('0')
    expect(form.locator('input:checked')).to_have_count(0)
    expect(form.get_by_role('button', name='Download PDF')).to_be_enabled()
    browser.close()
    print('PASS mobile layout, ungated PDF, offline retry, unchanged receipt key and package preselection')
