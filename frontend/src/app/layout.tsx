import './select.css';
import FormFeedback from '../components/FormFeedback';
import type { ReactNode } from 'react';

const theme = `try{const d=location.pathname.startsWith('/admin');document.documentElement.dataset.theme=localStorage.getItem(d?'creatsify-admin-theme':'creatsify-theme')||(!d&&localStorage.getItem('creatsify_theme'))||(matchMedia('(prefers-color-scheme: light)').matches?'light':'dark')}catch{}`;

export default function RootLayout({ children }: { children: ReactNode }) {
  return <html lang="en" data-theme="dark" suppressHydrationWarning>
    <head><script dangerouslySetInnerHTML={{__html:theme}} /></head>
    <body className="min-h-screen antialiased"><FormFeedback />{children}</body>
  </html>;
}
