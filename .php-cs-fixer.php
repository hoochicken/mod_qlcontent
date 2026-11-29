<?php

$finder = (new PhpCsFixer\Finder())
    ->in([
        __DIR__,
    ])
    ->exclude([
            'tmpl',
            'tests',
            'language',
            'vendor',
    ]);

return (new PhpCsFixer\Config())
    ->setRules([
        '@PER-CS' => true,
        '@PHP81Migration' => true,
    ])
    ->setFinder($finder);
