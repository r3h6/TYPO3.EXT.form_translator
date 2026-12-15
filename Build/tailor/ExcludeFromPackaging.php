<?php

// Replaces tailor's default exclude configuration for TER packages; keep in
// sync with the export-ignore entries in .gitattributes. Matching is
// case-insensitive: directories match as a prefix of the path, files as a
// suffix of the filename. Do not exclude `config`, it would match
// `Configuration`.

return [
    'directories' => [
        '.build',
        '.claude',
        '.ddev',
        '.git',
        '.github',
        'build',
        'tests',
        'var',
    ],
    'files' => [
        'agents.md',
        'claude.md',
        'composer.lock',
        'editorconfig',
        'gitattributes',
        'gitignore',
        'php-cs-fixer.cache',
        'php-cs-fixer.php',
        'phpmd-ruleset.xml',
        'phpstan-v13.neon',
        'phpstan-v14.neon',
        'rector.php',
        'todo.md',
        'typoscript-lint.yml',
    ],
];
