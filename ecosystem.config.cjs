const fs = require('node:fs');
const path = require('node:path');

/**
 * Directory holding the active node/pnpm binaries.
 * Derived from the node that runs PM2 (e.g. the nvm install) so it
 * tracks node version upgrades instead of being hardcoded.
 */
const binDir = path.dirname(process.execPath);

/**
 * Read APP_NAME from the project's .env so PM2 process names track the
 * application name instead of being hardcoded. Strips optional quotes and
 * slugifies the value; falls back to "app" when .env is missing or unset.
 */
function appSlug() {
    /** Prefer the runtime .env, falling back to .env.example for fresh checkouts. */
    for (const file of ['.env', '.env.example']) {
        let env;
        try {
            env = fs.readFileSync(path.join(__dirname, file), 'utf8');
        } catch {
            continue;
        }
        const match = env.match(/^APP_NAME=(.*)$/m);
        if (!match) continue;
        const name = match[1].trim().replace(/^["']|["']$/g, '');
        const slug = name
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-+|-+$/g, '');
        if (slug) return slug;
    }
    return 'app';
}

const slug = appSlug();

module.exports = {
    apps: [
        {
            name: `${slug}-vite`,

            /** Run `pnpm run dev` (Vite dev server with HMR). */
            script: path.join(binDir, 'pnpm'),
            args: 'run dev',

            /** pnpm is an executable, not a JS file — let PM2 exec it directly. */
            interpreter: 'none',

            cwd: __dirname,

            /** Vite has its own file watcher; PM2 must not also watch and restart. */
            watch: false,
            autorestart: true,
            max_restarts: 10,
            restart_delay: 2000,

            env: {
                /** Ensure pnpm can locate node when spawned by the PM2 daemon. */
                PATH: `${binDir}:${process.env.PATH}`,
            },

            /**
             * PM2 has no built-in log rotation — these two files grow unbounded on
             * their own. Rotation comes from `sudo scripts/logrotate-setup`, whose
             * policy matches storage/logs/pm2-*.log and uses copytruncate (PM2 opens
             * its logs with O_APPEND, so truncating in place needs no restart).
             * On a box where sudo is unavailable, use PM2's own module instead:
             *   pm2 install pm2-logrotate
             *   pm2 set pm2-logrotate:max_size 20M
             *   pm2 set pm2-logrotate:retain 14
             * Do not enable both — they would rotate the same files twice.
             */
            out_file: path.join(__dirname, 'storage/logs/pm2-vite-out.log'),
            error_file: path.join(__dirname, 'storage/logs/pm2-vite-error.log'),
            merge_logs: true,
            time: true,
        },
    ],
};
