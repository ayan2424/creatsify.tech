import type { Metadata } from 'next';
import Checkout from './Checkout';

export const metadata: Metadata = {
  title: 'Invoice payment · Creatsify',
  robots: { index: false, follow: false },
  referrer: 'no-referrer',
};

export default function Page() {
  return <Checkout />;
}
