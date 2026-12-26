/**
 * Admin credentials for the local dev/test scripts — never hardcoded in a file that ships.
 * Order: real environment (ADMIN_EMAIL / ADMIN_PASS) wins, then tools/creds.local.sh, which is
 * git-ignored and excluded from the Docker image and the deployment ZIP.
 */
import { readFileSync, existsSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const here = dirname(fileURLToPath(import.meta.url));

export function adminCreds() {
  const file = join(here, 'creds.local.sh');
  const local = {};
  if (existsSync(file)) {
    for (const line of readFileSync(file, 'utf8').split('\n')) {
      const m = /^(?:export\s+)?([A-Z_]+)\s*=\s*(.*)$/.exec(line.trim());
      if (m) local[m[1]] = m[2].replace(/^["']|["']$/g, '');
    }
  }
  const email = process.env.ADMIN_EMAIL || local.ADMIN_EMAIL;
  const pass = process.env.ADMIN_PASS || local.ADMIN_PASS;
  if (!email || !pass) {
    throw new Error(
      'Set ADMIN_EMAIL and ADMIN_PASS, or create tools/creds.local.sh ' +
      '(git-ignored) with those two lines. See tools/creds.local.example.'
    );
  }
  return { email, pass };
}
