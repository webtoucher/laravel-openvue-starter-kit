import { existsSync } from 'node:fs'
import { resolve } from 'node:path'
import { defineConfig, loadEnv } from 'vite'
import laravel from 'laravel-vite-plugin'
import { google } from 'laravel-vite-plugin/fonts'
import vue from '@vitejs/plugin-vue'
import tailwindcss from "@tailwindcss/vite"
import Components from 'unplugin-vue-components/vite'
import { PrimeVueResolver as OpenVueResolver } from '@openvue/auto-import-resolver'

// Auto-imported components are discovered lazily, so Vite would reload the page
// on first visit to pre-bundle them. Pre-bundle the libraries in dev to avoid it.
const openVueDeps = ['openvue/*', '@openvue/themes/*']

// https://vitejs.dev/config/
export default defineConfig(({ command, mode }) => {
    // https://vite.dev/config/#using-environment-variables-in-config
    const env = loadEnv(mode, process.cwd(), '')
    const devPort = env.VITE_APP_PORT ? Number(env.VITE_APP_PORT) : 5173
    const hostDomain = env.VITE_HOST_DOMAIN || 'localhost'
    // DDEV terminates TLS on the exposed port and proxies HTTP to Vite,
    // so the browser must still connect to HMR over wss.
    const hmrProtocol = env.APP_URL?.startsWith('https://') ? 'wss' : 'ws'
    const broadcastingDeps = ['laravel-echo', 'pusher-js'].filter((dep) =>
        existsSync(resolve(process.cwd(), 'node_modules', dep)),
    )
    const fontSubsets = (env.STARTER_KIT_FONT_SUBSETS ?? '')
        .split(',')
        .map((subset) => subset.trim())
        .filter((subset) => subset !== '')

    return {
        optimizeDeps: {
            include: [...openVueDeps, ...broadcastingDeps],
        },
        plugins: [
            laravel({
                input: 'resources/js/app.ts',
                ssr: 'resources/js/ssr.ts',
                refresh: true,
                fonts: [
                    google('Inter', {
                        alias: 'sans',
                        weights: [400, 500, 600, 700],
                        styles: ['normal', 'italic'],
                        subsets: fontSubsets.length > 0 ? fontSubsets : ['latin'],
                        display: 'swap',
                        // Dev font responses use Cache-Control: no-store, so Chrome
                        // cannot reuse the preload and logs an unused-preload warning.
                        preload: command === 'build' ? [
                            { weight: 400 },
                            { weight: 700 },
                        ] : false,
                        fallbacks: ['system-ui', 'sans-serif'],
                    }),
                ],
            }),
            vue({
                template: {
                    transformAssetUrls: {
                        base: null,
                        includeAbsolute: false,
                    },
                },
            }),
            tailwindcss(),
            Components({
                resolvers: [OpenVueResolver()],
            }),
        ],
        server: {
            port: devPort,
            host: true,
            hmr: {
                host: hostDomain,
                protocol: hmrProtocol,
            },
            cors: true,
            watch: {
                usePolling: true,
            },
        },
        preview: {
            port: devPort,
        },
    }
})
