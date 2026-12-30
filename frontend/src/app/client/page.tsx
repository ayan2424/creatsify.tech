import type { Metadata } from 'next';
import Portal from './Portal';
export const metadata: Metadata = {
  title: 'Client workspace · Creatsify',
  robots: { index: false, follow: false },
  referrer: 'no-referrer',
};
export default function Page() {
  return <Portal />;
}
