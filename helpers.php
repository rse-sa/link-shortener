<?php

use RSE\LinkShortener\LinkShortener;

function linkShortener(): LinkShortener
{
    return app('link-shortener');
}
