<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PageStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePageRequest;
use App\Models\Page;
use App\Services\Pages\PageContentSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(private PageContentSanitizer $sanitizer) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(PageStatus::class)],
        ]);

        $pages = Page::query()
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', '%'.$search.'%')
                        ->orWhere('slug', 'like', '%'.$search.'%');
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.pages.index', [
            'pages' => $pages,
            'filters' => $filters,
            'statuses' => PageStatus::options(),
            'publishedCount' => Page::query()->published()->count(),
            'draftCount' => Page::query()->where('status', PageStatus::Draft)->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.pages.create', [
            'page' => new Page,
            'statuses' => PageStatus::options(),
        ]);
    }

    public function store(SavePageRequest $request): RedirectResponse
    {
        $data = $this->sanitizedData($request);

        Page::create($data);

        return redirect()
            ->route('admin.pages.index')
            ->with('status', __('Page created.'));
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.edit', [
            'page' => $page,
            'statuses' => PageStatus::options(),
        ]);
    }

    public function update(SavePageRequest $request, Page $page): RedirectResponse
    {
        $data = $this->sanitizedData($request);

        $page->update($data);

        return redirect()
            ->route('admin.pages.index')
            ->with('status', __('Page updated.'));
    }

    public function destroy(Page $page): RedirectResponse
    {
        $page->delete();

        return redirect()
            ->route('admin.pages.index')
            ->with('status', __('Page deleted.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function sanitizedData(SavePageRequest $request): array
    {
        $data = $request->validated();
        $data['content'] = $this->sanitizer->clean((string) $data['content']);

        $text = trim(str_replace("\u{00A0}", ' ', html_entity_decode(strip_tags($data['content']), ENT_QUOTES, 'UTF-8')));

        if ($text === '') {
            throw ValidationException::withMessages([
                'content' => __('The page content must not be empty.'),
            ]);
        }

        return $data;
    }
}
