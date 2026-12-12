<?php

namespace App\Services\Pages;

use Mews\Purifier\Facades\Purifier;

class PageContentSanitizer
{
    public function clean(string $html): string
    {
        return Purifier::clean($html);
    }
}
