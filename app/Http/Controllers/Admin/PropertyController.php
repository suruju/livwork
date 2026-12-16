<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\ReviewProperty;
use App\Enums\PropertyStatus;
use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Services\Housing\ListingCompleteness;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PropertyController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $status = in_array($status, [
            PropertyStatus::PendingReview->value,
            PropertyStatus::Published->value,
            PropertyStatus::Draft->value,
            PropertyStatus::Rejected->value,
            PropertyStatus::ChangesRequested->value,
            PropertyStatus::Suspended->value,
            PropertyStatus::Closed->value,
            'all',
        ], true) ? $status : PropertyStatus::PendingReview->value;

        $properties = Property::query()
            ->with(['hostProfile.user', 'images'])
            ->withCount('images')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest('submitted_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $counts = Property::query()
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('admin.properties.index', [
            'properties' => $properties,
            'status' => $status,
            'counts' => [
                'pending' => (int) ($counts[PropertyStatus::PendingReview->value] ?? 0),
                'published' => (int) ($counts[PropertyStatus::Published->value] ?? 0),
                'draft' => (int) ($counts[PropertyStatus::Draft->value] ?? 0),
                'rejected' => (int) ($counts[PropertyStatus::Rejected->value] ?? 0),
                'changes_requested' => (int) ($counts[PropertyStatus::ChangesRequested->value] ?? 0),
                'suspended' => (int) ($counts[PropertyStatus::Suspended->value] ?? 0),
                'closed' => (int) ($counts[PropertyStatus::Closed->value] ?? 0),
            ],
        ]);
    }

    public function show(Property $property, ListingCompleteness $completeness): View
    {
        $property->load([
            'hostProfile.user',
            'images',
            'reviewedBy',
            'submissionHistory.actor',
        ]);

        return view('admin.properties.show', [
            'property' => $property,
            'completenessMissing' => $completeness->missing($property),
        ]);
    }

    public function approve(Request $request, Property $property, ReviewProperty $review): RedirectResponse
    {
        $review->approve($property, $request->user());

        return back()->with('status', __('Property approved and published.'));
    }

    public function reject(Request $request, Property $property, ReviewProperty $review): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $review->reject($property, $request->user(), $data['reason']);

        return back()->with('status', __('Property rejected. The host can correct it and resubmit.'));
    }

    public function requestChanges(Request $request, Property $property, ReviewProperty $review): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:2000'],
        ]);

        $review->requestChanges($property, $request->user(), $data['reason']);

        return back()->with('status', __('Changes requested from the host.'));
    }

    public function suspend(Request $request, Property $property, ReviewProperty $review): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $review->suspend($property, $request->user(), $data['reason'] ?? null);

        return back()->with('status', __('Property suspended and removed from the public board.'));
    }

    public function reactivate(Request $request, Property $property, ReviewProperty $review): RedirectResponse
    {
        $review->reactivate($property, $request->user());

        return back()->with('status', __('Property reactivated and published again.'));
    }
}
