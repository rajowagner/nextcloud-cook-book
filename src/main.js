import { createApp } from 'vue'
import { createPinia } from 'pinia'
import { translate as t, translatePlural as n } from '@nextcloud/l10n'

import App from './App.vue'
import router from './router.js'

const app = createApp(App)

// Expose Nextcloud translation helpers in templates.
app.config.globalProperties.t = t
app.config.globalProperties.n = n

app.use(createPinia())
app.use(router)

app.mount('#mdcookbook')
