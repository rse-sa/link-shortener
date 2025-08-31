<?php

namespace RSE\LinkShortener\Facades;

use Illuminate\Support\Facades\Facade;

class LinkShortener extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'link-shortener';
    }
}
