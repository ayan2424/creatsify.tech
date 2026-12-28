type EventName = 'pageview' | 'service' | 'work' | 'brief' | 'whatsapp';

function source() {
  if (new URLSearchParams(location.search).has('utm_campaign')) return 'campaign';
  let host = '';
  try { host = new URL(document.referrer).hostname; } catch { return 'direct'; }
  if (host === location.hostname) return 'direct';
  if (/(^|\.)(google|bing|duckduckgo|yahoo)\./.test(host)) return 'search';
  if (/(^|\.)(instagram|facebook|linkedin|x|twitter|tiktok)\./.test(host)) return 'social';
  return 'referral';
}

export function track(event: EventName) {
  if (window.parent !== window || navigator.doNotTrack === '1' ||
      (navigator as Navigator & {globalPrivacyControl?: boolean}).globalPrivacyControl) return;
  void fetch('/api/v1/analytics/hit', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ event, source: source(), path: location.pathname }),
    keepalive: true,
  }).catch(() => {});
}
