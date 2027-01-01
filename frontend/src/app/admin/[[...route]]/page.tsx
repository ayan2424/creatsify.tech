import { InstallApp } from '@/components/InstallApp';
import Desk from '@/desk/Desk';
import '../desk.css';
import '@/components/ui/workspace.css';

export const metadata = {
  title: 'Creatsify Studio',
  manifest: '/studio.webmanifest',
  robots: { index: false, follow: false },
  icons: { icon: '/assets/brand/creatsify-icon.svg' },
};

export default async function Page({ params }: {params:Promise<{route?:string[]}>}) {
  const {route = []} = await params;
  return <><Desk route={route}/><InstallApp staff/></>;
}
