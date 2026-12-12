<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Services\Pages\PageContentSanitizer;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(Page $page, PageContentSanitizer $sanitizer): View
    {
        abort_unless($page->isPublished(), 404);

        return view('pages.show', [
            'page' => $page,
            // Re-sanitize on output as defense in depth (content is also cleaned on save).
            'contentHtml' => $sanitizer->clean($page->content),
        ]);
    }
}
