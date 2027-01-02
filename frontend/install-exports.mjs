// aaPanel builds the Next app on the PHP host. Keep locked report libraries
// outside the web root, without running package scripts, plugins or updates.
import { spawnSync } from 'node:child_process';
import { existsSync, mkdtempSync, copyFileSync, renameSync, rmSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { join } from 'node:path';

const root = fileURLToPath(new URL('../tools/exports/', import.meta.url));
const panel = '/www/server/php/84/bin/php';
if (process.env.CREATSIFY_INSTALL_EXPORTS === '0') process.exit(0);
if (!existsSync(panel) && process.env.CREATSIFY_INSTALL_EXPORTS !== '1') process.exit(0);
if (existsSync(join(root, 'vendor/autoload.php'))) process.exit(0);
if (existsSync(join(root, 'vendor'))) {
  console.warn('An incomplete exports vendor directory exists. Check PHP dependencies in tools/exports.');
  process.exit(0);
}

const php = existsSync(panel) ? panel : 'php8.4';
const composer = ['/www/server/php/84/bin/composer', '/usr/local/bin/composer', '/usr/bin/composer', join(root, 'composer.phar')].find(existsSync);
const stage = mkdtempSync(join(root, '.install-'));
try {
  for (const file of ['composer.json', 'composer.lock']) copyFileSync(join(root,file), join(stage,file));
  const args = ['install','--no-dev','--no-plugins','--no-scripts','--prefer-dist','--no-interaction','--no-progress'];
  const result = spawnSync(composer ? php : 'composer', composer ? [composer, ...args] : args, {
    cwd: stage, timeout: 120000, stdio: 'inherit',
    env: { ...process.env, COMPOSER_ALLOW_SUPERUSER: '1', COMPOSER_PROCESS_TIMEOUT: '90' }
  });
  if (result.status === 0 && existsSync(join(stage,'vendor/autoload.php'))) {
    renameSync(join(stage, 'vendor'), join(root, 'vendor'));
    console.log('Installed locked PDF and spreadsheet dependencies.');
  } else {
    console.warn('Report libraries unavailable. Check PHP 8.4 extensions and Composer in tools/exports.');
  }
} finally {
  rmSync(stage, {recursive:true,force:true});
}
