import { createInertiaApp } from '@inertiajs/vue3'
import createServer from '@inertiajs/vue3/server'

import { renderToString } from '@vue/server-renderer'
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers'
import { createSSRApp, h } from 'vue'
import type { DefineComponent } from 'vue'

import OpenVue from 'openvue/config'
import ToastService from 'openvue/toastservice'

import { useSiteColorMode } from '@/composables/useSiteColorMode'
import AppRoot from '@/components/AppRoot.vue'

const appName = import.meta.env.VITE_APP_NAME || 'Laravel'

createServer((page) =>
    createInertiaApp({
        page,
        render: renderToString,
        title: (title) => (title ? `${title} - ${appName}` : appName),
        resolve: (name) => resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
        setup({ App, props, plugin }) {
            // Site light/dark mode, set from cookie for SSR
            const cookieColorMode = props.initialPage.props.colorScheme
            const colorMode = useSiteColorMode({
                cookieColorMode,
                emitAuto: true,
            })

            return createSSRApp({
                render: () => h(AppRoot, {}, {
                    default: () => h(App, props)
                })
            })
                .use(plugin)
                .use(OpenVue, { theme: 'none' }) // OpenVue does not render styles during SSR
                .use(ToastService)
                .provide('colorMode', colorMode)
        },
    }),
)
