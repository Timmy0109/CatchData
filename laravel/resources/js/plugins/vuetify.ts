import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'
import 'vuetify/styles'
import '@mdi/font/css/materialdesignicons.css'

export default createVuetify({
    components,
    directives,
    theme: {
        defaultTheme: 'light',
        themes: {
            light: {
                colors: {
                    primary:   '#1565C0',
                    secondary: '#0288D1',
                    accent:    '#00ACC1',
                    success:   '#2E7D32',
                    warning:   '#F57F17',
                    error:     '#C62828',
                    surface:   '#F5F7FA',
                },
            },
        },
    },
    defaults: {
        VBtn:  { variant: 'flat', rounded: 'lg' },
        VCard: { rounded: 'lg', elevation: 1 },
    },
})
