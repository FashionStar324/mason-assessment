import { defineConfig } from 'vitest/config'
import vue from '@vitejs/plugin-vue'

export default defineConfig({
    plugins: [vue()],
    test: {
        environment: 'happy-dom',
        globals: true,
        include: ['resources/js/tests/**/*.test.js'],
        exclude: ['node_modules/**', 'e2e/**'],
    },
})
