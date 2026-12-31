# Accessibility regression checks

Start the production build on 127.0.0.1 port 3123 with local fixtures. Install Python Playwright and axe-core outside production. Set AXE_PATH to the absolute path of axe.min.js and CHROME_PATH to Chromium. Run `python tests/accessibility.py` from the repository root.

P7.2 checked 12 public and entry routes in light desktop and dark mobile layouts with reduced motion. All 24 axe runs passed after correcting price labels, the technology strip and the Nginx sample. Normal motion retains scroll perspective with readable text throughout. We checked the accessible name of the service link, 640 × 450 reflow (the CSS viewport of a 1280 × 900 window at 200%), and mobile menu focus and Escape.

In a local staff account, use the arrow keys to inspect the chart, switch to its daily table, then open Columns on Inquiries. Escape should return focus to Columns. Check the active sort and column headers in the accessibility tree. Repeat with VoiceOver and TalkBack on physical devices before claiming conformance. Automated checks do not establish full WCAG compliance.
