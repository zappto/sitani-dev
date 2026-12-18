import tseslint from 'typescript-eslint';
import comments from '@eslint-community/eslint-plugin-eslint-comments';
import reactHooks from 'eslint-plugin-react-hooks';

export default tseslint.config(
    {
        ignores: [
            '**/*.{js,mjs,cjs}',
            'vendor/**',
            'node_modules/**',
            '.worktrees/**',
            'public/**',
            'storage/**',
            'bootstrap/**',
            'database/**',
            'vite.config.ts',
            'resources/js/actions/**',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
            'resources/js/components/ui/**',
        ],
    },
    ...tseslint.configs.strictTypeChecked,
    reactHooks.configs.flat.recommended,
    {
        files: ['resources/js/**/*.{ts,tsx}'],
        languageOptions: {
            parserOptions: {
                projectService: true,
                tsconfigRootDir: import.meta.dirname,
            },
        },
        linterOptions: {
            noInlineConfig: true,
            reportUnusedDisableDirectives: 'error',
        },
        plugins: {
            '@eslint-community/eslint-comments': comments,
        },
        rules: {
            '@eslint-community/eslint-comments/no-use': 'error',
            '@typescript-eslint/no-explicit-any': 'error',
            '@typescript-eslint/ban-ts-comment': [
                'error',
                {
                    'ts-ignore': true,
                    'ts-nocheck': true,
                    'ts-expect-error': true,
                },
            ],
            '@typescript-eslint/no-non-null-assertion': 'error',
            '@typescript-eslint/consistent-type-assertions': [
                'error',
                { assertionStyle: 'never' },
            ],
            '@typescript-eslint/switch-exhaustiveness-check': 'error',
            '@typescript-eslint/consistent-type-imports': 'error',
            '@typescript-eslint/no-unnecessary-condition': 'off',
            'no-restricted-syntax': [
                'error',
                {
                    selector: 'VariableDeclarator[definite=true]',
                    message: 'Definite assignment assertion dilarang.',
                },
                {
                    selector: 'PropertyDefinition[definite=true]',
                    message: 'Definite assignment assertion dilarang.',
                },
            ],
            complexity: ['error', 10],
            'max-depth': ['error', 3],
            'max-params': ['error', 3],
            'max-lines-per-function': [
                'error',
                { max: 100, skipBlankLines: true, skipComments: true },
            ],
            'max-lines': [
                'error',
                { max: 400, skipBlankLines: true, skipComments: true },
            ],
        },
    },
);
