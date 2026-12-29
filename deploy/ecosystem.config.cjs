const path = require('node:path');

module.exports = {
  apps: [
    {
      name: 'creatsify-frontend',
      cwd: path.resolve(__dirname, '../frontend'),
      script: 'node_modules/next/dist/bin/next',
      args: 'start -H 127.0.0.1 -p 3010',
      instances: 1,
      exec_mode: 'fork',
      autorestart: true,
      max_memory_restart: '768M',
      // Next reads the same frontend/.env.production.local at build and start.
      env: { NODE_ENV: 'production', NEXT_TELEMETRY_DISABLED: '1' },
    },
  ],
};
