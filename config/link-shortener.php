<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Short Links Table
    |--------------------------------------------------------------------------
    |
    | The name of the table used to store short links.
    |
    */

    'table' => 'short_links',

    /*
    |--------------------------------------------------------------------------
    | Token Length
    |--------------------------------------------------------------------------
    |
    | The length of the generated tokens for short links.
    |
    */

    'token_length' => 8,

    /*
    |--------------------------------------------------------------------------
    | Token Character Sequence
    |--------------------------------------------------------------------------
    |
    | The characters used to generate random tokens.
    |
    */

    'token_sequence' => 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789',
];
