import type { Metadata } from 'next';
import Review from '../proposal-review/Review';
export const metadata: Metadata = {
  title: 'Private agreement · Creatsify',
  robots: { index: false, follow: false },
  referrer: 'no-referrer',
};
export default function Page() {
  return <Review contract />;
}
