import Desk from '@/desk/Desk';
import '../desk.css';

export const metadata = {
  title: 'Creatsify Studio',
  robots: { index: false, follow: false },
  icons: { icon: '/assets/brand/creatsify-icon.svg' },
};

export default async function Page({ params }: {params:Promise<{route?:string[]}>}) {
  const {route = []} = await params;
  return <Desk route={route}/>;
}
