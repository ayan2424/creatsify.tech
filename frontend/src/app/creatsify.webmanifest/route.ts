import { readFile } from 'node:fs/promises';
import { resolve } from 'node:path';

// Use the same manifest even on hosts whose static MIME table lacks webmanifest.
export const dynamic = 'force-static';

export async function GET() {
  const source = await readFile(resolve(process.cwd(), '../public/site.webmanifest'), 'utf8');
  return new Response(source, {
    headers: { 'Content-Type': 'application/manifest+json; charset=utf-8' },
  });
}
