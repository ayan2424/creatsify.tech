import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

// Keep the root scope and avoid CDN extension rules for static .js files.
export const dynamic = 'force-dynamic';

export async function GET() {
  const script = await readFile(resolve(process.cwd(), 'public/studio-sw.js'));
  return new Response(new Uint8Array(script), {
    headers: {
      'Content-Type': 'application/javascript; charset=utf-8',
      'Cache-Control': 'no-store, max-age=0, must-revalidate',
      'Service-Worker-Allowed': '/',
    },
  });
}
