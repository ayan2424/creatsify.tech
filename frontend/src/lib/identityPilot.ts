export type IdentityPilot = {
  title: string;
  price: number;
  revision: string;
  features: string[];
  delivery: string;
  terms: string;
  rate: number;
  extras: Record<string, { label: string; price: number }>;
  options: { selected: string[]; total: number; deposit: number }[];
};

export const usd = (cents: number) => 'USD ' + (cents / 100).toFixed(2);
export function pilotInquiry(offer: IdentityPilot | null | undefined, choice: unknown) {
  if (!offer || typeof choice !== 'string') return;
  const index = offer.options.findIndex((_, i) => choice === offer.revision + '-' + i);
  const option = offer.options[index];
  if (!option) return;
  const extras = option.selected.map(key => offer.extras[key].label).join(' + ') || 'None';
  return {
    offering: offer.title + ' · Deposit review',
    note: [
      'Please review my request for ' + offer.title + '.',
      'Add-ons · ' + extras,
      'Total · ' + usd(option.total) + ' including a ' + usd(option.deposit) + ' deposit after approval.',
      'Cancellation terms · ' + offer.terms,
    ].join('\n'),
  };
}
