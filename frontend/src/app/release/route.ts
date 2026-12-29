import { execFileSync } from 'node:child_process';

// Capture the build input once. A later PHP-only pull need not rebuild Next.
export const dynamic = 'force-static';

export function GET() {
  try {
    const revision = execFileSync('git', ['rev-parse', 'HEAD', 'HEAD:frontend'], {
      encoding: 'utf8', stdio: ['ignore', 'pipe', 'ignore'],
    }).trim().split('\n');
    return Response.json({ commit: revision[0], frontend: revision[1] });
  } catch {
    return Response.json({ commit: null, frontend: null });
  }
}
