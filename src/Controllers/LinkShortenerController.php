<?php

namespace RSE\LinkShortener\Controllers;

use Illuminate\Http\RedirectResponse;
use RSE\LinkShortener\Models\ShortLink;

class LinkShortenerController
{
    public function __invoke(ShortLink $link): RedirectResponse
    {
        $link->registerClick();

        return redirect()->to($link->url);
    }
}
