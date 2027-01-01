"""Run on a local production build at 127.0.0.1:3123 with Python Playwright.
Use a disposable local super-admin in DESK_TEST_EMAIL and DESK_TEST_PASSWORD.
Only the traffic endpoint uses sample data. No settings are submitted.
"""

from playwright.sync_api import sync_playwright, expect
import os, shutil

base = "http://127.0.0.1:3123"
p = sync_playwright().start()
b = p.chromium.launch(executable_path=shutil.which("chromium"))
t = b.new_page(viewport={"width": 320, "height": 800}, reduced_motion="reduce")
t.set_default_timeout(7000)
errors = []
t.on("pageerror", lambda e: errors.append(str(e)))
e, pw = os.environ["DESK_TEST_EMAIL"], os.environ["DESK_TEST_PASSWORD"]
csrf = t.request.get(base + "/api/v1/admin/session").json()["csrf"]
resp = t.request.post(
    base + "/api/v1/admin/login",
    data={"email": e, "password": pw},
    headers={"X-CSRF-Token": csrf, "Origin": base, "X-Requested-With": "XMLHttpRequest"},
)
assert resp.ok, resp.status


def btn(label):
    return t.get_by_role("button", name=label, exact=True)


def done():
    t.request.post(
        base + "/api/v1/admin/logout",
        data={},
        headers={
            "X-CSRF-Token": t.request.get(base + "/api/v1/admin/session").json()["csrf"],
            "Origin": base,
        },
    )
    b.close()
    p.stop()


t.set_default_timeout(14000)


def group(name):
    return t.get_by_role("group", name=name, exact=True)


def view(label, key):
    button = group(label + " views").locator('[data-view="' + key + '"]')
    button.click()
    expect(button).to_have_attribute("aria-pressed", "true")


def cycle(label):
    group(label + " views").wait_for()
    keys = group(label + " views").locator("[data-view]").evaluate_all("els=>els.map(el=>el.dataset.view)")
    assert len(keys) >= 4
    if label in ("Traffic", "Breakdown", "Traffic sources", "Devices"):
        assert len(keys) == 8
    for key in keys:
        view(label, key)
        assert not errors, errors
        assert not t.locator('svg [d*="NaN"],svg [points*="NaN"]').count()
    print("PASS", label, len(keys), "modes", flush=True)


def shot(name, w):
    t.set_viewport_size(dict(width=w, height=960))
    t.mouse.move(0, 0)
    t.wait_for_timeout(350)

    assert t.evaluate("document.documentElement.scrollWidth<=innerWidth"), (name, w)
    assert not errors, errors


def fixture(r):
    totals = {
        "sessions": 1284,
        "views": 3400,
        "inquiries": 57,
        "whatsapp": 92,
        "service": 730,
        "work": 506,
        "brief": 182,
        "completed": 47,
    }
    points = [
        dict(
            day="2026-12-" + str(21 + i),
            observed=1,
            sessions=v,
            views=v * 2,
            inquiries=5 + i,
            whatsapp=7 + i,
        )
        for i, v in enumerate([98, 208, 170, 114, 265, 237, 192])
    ]
    rows = [
        dict(label=name, sessions=v, inquiries=round(v * 0.04))
        for name, v in zip(
            ["Web development", "Mobile apps", "Product design", "SEO", "Branding"],
            [422, 312, 283, 193, 74],
        )
    ]
    dims = "services countries cities landing exit depth browsers systems returning campaigns channels medium".split()
    r.fulfill(
        json=dict(
            success=True,
            daysList=points,
            totals=totals,
            previous={"sessions": 1028, "views": 2422, "inquiries": 72, "whatsapp": 72},
            recent=17,
            outcomes={"first_staff_reply": 19, "project_won": 5},
            intent={"checkout": 98, "chat": 134, "package": 301},
            sources=[
                dict(source=k, sessions=v)
                for k, v in zip(["search", "direct", "referral", "social"], [544, 367, 257, 116])
            ],
            devices=[
                dict(device=k, sessions=v) for k, v in zip(["mobile", "desktop", "tablet"], [620, 553, 111])
            ],
            groups={d: rows for d in dims},
        )
    )


try:
    t.set_viewport_size(dict(width=1440, height=900))
    t.goto(base + "/admin/analytics")
    group("Traffic views").wait_for()
    assert not errors, errors
    print("PASS local authenticated analytics data", flush=True)
    t.route("**/api/v1/admin/traffic?*", fixture)
    for theme in ["light", "dark"]:
        t.evaluate("s=>localStorage.setItem('creatsify-admin-theme',s)", theme)
        t.goto(base + "/admin/analytics")
        group("Traffic views").wait_for()
        for w in [1440, 390, 320, 768, 1024, 1280, 375, 1920]:
            shot(theme, w)
    cycle("Traffic")
    view("Traffic", "area")
    group("Traffic views").locator("[aria-pressed=true]").press("ArrowRight")
    t.keyboard.press("Enter")
    expect(group("Traffic views").locator("[data-view=bars]")).to_have_attribute("aria-pressed", "true")
    t.reload()
    expect(group("Traffic views").locator("[data-view=bars]")).to_have_attribute("aria-pressed", "true")
    btn("Expand chart").click()
    view("Traffic", "step")
    t.keyboard.press("Escape")
    expect(btn("Expand chart")).to_be_visible()
    print("PASS keyboard, persistence, expand and close", flush=True)
    for name in [
        "Breakdown",
        "Traffic sources",
        "Devices",
        "Inquiry funnel",
        "Engaged sessions",
        "Verified outcomes",
    ]:
        cycle(name)
    view("Breakdown", "radar")
    group("Breakdown views").evaluate("e=>e.scrollIntoView({block:'center',behavior:'instant'})")
    shot("radar", 1280)
    btn("Filters").click()
    group("Source").get_by_text("Search", exact=True).click()
    group("Device").get_by_text("Mobile", exact=True).click()
    btn("Reset filters").click()
    group("Date range").get_by_text("14 days").click()
    t.goto(base + "/admin")
    for name in ["Workload", "Agency activity", "Project status", "Client pipeline"]:
        cycle(name)
    group("Filter priorities").get_by_text("Overdue").click()
    t.goto(base + "/admin/inquiries")
    group("Rows per page").wait_for()
    btn("Columns").click()
    group("Table density").get_by_text("Compact").click()
    t.keyboard.press("Escape")
    btn("Export").first.click()
    group("Format").get_by_text("PDF").click()
    group("Records").get_by_text("Current page").click()
    t.keyboard.press("Escape")
    print("PASS filter and table controls", flush=True)
    assert not errors, errors
    for page, key in [("backups", "daily"), ("integrations", "sandbox")]:
        t.goto(base + "/admin/" + page)
        radio = t.locator("fieldset input[type=radio][value=" + key + "]").first
        radio.locator("..").click()
        assert radio.evaluate("e=>new FormData(e.form).get(e.name)===e.value")
        print("PASS radio", page, flush=True)
finally:
    done()
