type EventName = 'pageview' | 'service' | 'work' | 'brief' | 'whatsapp' | 'package' | 'checkout' | 'estimate_started';

function source() {
  if (/([?&])utm_(campaign|source|medium)=/.test(location.search)) return 'campaign';
  let host = '';
  try { host = new URL(document.referrer).hostname; } catch { return 'direct'; }
  if (host === location.hostname) return 'direct';
  if (/(^|\.)(google|bing|duckduckgo|yahoo)\./.test(host)) return 'search';
  if (/(^|\.)(instagram|facebook|linkedin|x|twitter|tiktok)\./.test(host)) return 'social';
  return 'referral';
}

export function measurementChoice() {
  if (window.parent !== window || navigator.doNotTrack === '1' ||
      (navigator as Navigator & { globalPrivacyControl?: boolean }).globalPrivacyControl) return 'blocked';
  const cookie = document.cookie.split('; ').find((entry) => entry.startsWith('studio_measure='));
  return cookie === 'studio_measure=yes' ? 'yes' : cookie === 'studio_measure=no' ? 'no' : 'ask';
}

export function track(event: EventName, service?: string) {
  if (measurementChoice() !== 'yes') return;
  const query = new URLSearchParams(location.search);
  const tag = (name: string) => {
    const raw = query.get('utm_' + name)?.toLowerCase() || '';
    return /^[a-z0-9_-]{1,48}$/.test(raw) ? raw : '';
  };
  const tags = { service, source: tag('source'), medium: tag('medium'), campaign: tag('campaign') };
  void fetch('/api/v1/analytics/hit', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ event, tags, source: source(), path: location.pathname }),
    keepalive: true,
  }).catch(() => {});
}
