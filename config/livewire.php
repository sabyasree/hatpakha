<?php

/*
 * Only what differs from Livewire's own settings (Laravel merges the top level with the package's file).
 *
 * D334 (2026-11-29, a serial episode could not be saved: "payload is too large (1963KB)"): Livewire sends Bengali
 * text as \uXXXX escapes, six bytes a letter, and the desk's rich editor sends the whole piece on save, so a long
 * episode passed the 1 MB default. 6 MB stays under PHP's smallest usual post_max_size (8 MB). The other guards keep
 * Livewire's values. Rich text is still cleaned on save (HtmlSanitizer drops pasted data: pictures).
 */
return [
    'payload' => [
        'max_size' => 6 * 1024 * 1024,
        'max_nesting_depth' => 10,
        'max_calls' => 50,
        'max_components' => 200,
    ],
];
