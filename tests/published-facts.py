"""Compare public project metadata with the published CMS fields, including the inquiry-only editions."""
import json
import os
from urllib.parse import urlparse
import requests
from lxml import html

base = os.getenv('SITE_ORIGIN', 'http://127.0.0.1:3123').rstrip('/')
def get(path):
    result = requests.get(base + path, timeout=20)
    result.raise_for_status()
    return result

catalogue = get('/api/v1/projects').json()['projects']
for project in catalogue:
    path = '/portfolio/' + project['slug']
    doc = html.fromstring(get(path).text)
    schema = json.loads(doc.xpath('//article//script[@type="application/ld+json"]/text()')[0])
    assert schema['@type'] == 'CreativeWork'
    assert schema['headline'] == project['title'] == doc.xpath('//article//h1')[0].text_content().strip()
    assert schema.get('description','') == (project.get('summary') or '')
    assert urlparse(schema['url']).path == path
    assert 'aggregateRating' not in schema
    if project.get('checkout_mode') != 'direct':
        assert not doc.xpath('//article//a[contains(@href,"gumroad.com/l/")]')
    social = doc.xpath('//meta[@property="og:image"]/@content')[0]
    assert social == doc.xpath('//meta[@name="twitter:image"]/@content')[0]
    assert doc.xpath('//meta[@property="og:title"]/@content')[0]
    if urlparse(social).path.startswith('/assets/'):
        assert get(urlparse(social).path).headers['content-type'].startswith('image/')
    print('PASS', path, 'headline, description, URL, sharing, checkout')
