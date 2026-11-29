import '@fontsource/inter/400.css'
import '@fontsource/inter/500.css'
import '@fontsource/inter/600.css'

import type { DefineComponent } from 'vue'
import { createApp, h } from 'vue'
import { createInertiaApp } from '@inertiajs/vue3'

const pages = import.meta.glob<{ default: DefineComponent }>('./Modules/**/Pages/**/*.vue', { eager: true })

createInertiaApp({
    title: (title) => `${title} — ${import.meta.env.VITE_APP_NAME}`,
    resolve: (name: string) => {
        const [module, ...rest] = name.split('/')
        const page = rest.join('/')
        return pages[`./Modules/${module}/Pages/${page}.vue`]
    },
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el)
    },
    progress: {
        color: '#7c5aff',
    },
})
