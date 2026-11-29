import pluginVue from 'eslint-plugin-vue'
import tseslint from 'typescript-eslint'

export default tseslint.config(
    // Vue recommended sets vue-eslint-parser for *.vue files
    ...pluginVue.configs['flat/recommended'],
    // TypeScript plugin + rules — no global parser override
    {
        plugins: { '@typescript-eslint': tseslint.plugin },
        rules: Object.assign({}, ...tseslint.configs.recommended.map((c) => c.rules ?? {})),
    },
    // TypeScript parser for .ts files
    {
        files: ['**/*.ts'],
        languageOptions: { parser: tseslint.parser },
    },
    // TypeScript as sub-parser inside <script> blocks in .vue files
    {
        files: ['**/*.vue'],
        languageOptions: {
            parserOptions: { parser: tseslint.parser },
        },
        rules: {
            'vue/multi-word-component-names': 'off',
            'vue/html-indent': 'off',
            'vue/singleline-html-element-content-newline': 'off',
            'vue/max-attributes-per-line': 'off',
            // Prettier handles self-closing; disable conflicting Vue rule
            'vue/html-self-closing': 'off',
        },
    },
    {
        ignores: ['public/**', 'vendor/**', 'node_modules/**', 'resources/js/types/**'],
    },
)
