export type Feedback = 'error' | 'success' | 'handoff' | 'closed' | 'project';
export const gestures = {
  error: 'Think', success: 'Celebrate', handoff: 'Nod', closed: 'Wave', project: 'Hop',
} as const;

export function seasonalGesture(date = new Date()) {
  try {
    const calendar = new Intl.DateTimeFormat('en-US-u-ca-islamic-umalqura', {
      month: 'numeric', day: 'numeric', timeZone: 'Asia/Karachi',
    });
    if (calendar.resolvedOptions().calendar !== 'islamic-umalqura') return;
    const parts = calendar.formatToParts(date);
    const month = Number(parts.find(p => p.type === 'month')?.value);
    const day = Number(parts.find(p => p.type === 'day')?.value);
    if (month === 9) return 'Nod';
    if ((month === 10 && day <= 3) || (month === 12 && day >= 10 && day <= 12)) return 'Celebrate';
  } catch { /* An unsupported calendar keeps the standard greeting. */ }
}

export function gestureGate() {
  let previous = '';
  let at = -Infinity;
  return (gesture: string, now: number) => {
    if (previous === gesture && now - at < 900) return false;
    previous = gesture;
    at = now;
    return true;
  };
}
