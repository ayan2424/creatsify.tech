import { StudioScene } from '@/components/ui/StudioScene';
import { Discovery } from '@/components/Discovery';

export const metadata = {
  title: 'Discovery call',
  robots: { index: false, follow: false },
  referrer: 'no-referrer',
};

export default function DiscoveryPage() {
  return <div className="studio-width studio-page">
    <StudioScene scene="contact" compact>
      <h1>Discovery call</h1>
      <p className="mt-4 text-[var(--muted)]">Talk through your brief, priorities and timeline with the studio.</p>
    </StudioScene>
    <Discovery />
  </div>;
}
