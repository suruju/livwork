<?php

namespace App\Http\Controllers\Host;

use App\Actions\Host\UpdateHousingInquiryStatus;
use App\Enums\HousingInquiryStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Host\UpdateHousingInquiryStatusRequest;
use App\Models\HousingInquiry;
use App\Notifications\HousingInquiryStatusUpdatedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HousingInquiryController extends Controller
{
    public function index(Request $request): View
    {
        $hostProfile = $request->user()->hostProfileOrCreate();

        $baseQuery = HousingInquiry::query()
            ->whereHas('property', fn ($query) => $query->where('host_profile_id', $hostProfile->id));

        $statusCounts = (clone $baseQuery)
            ->select('status')
            ->selectRaw('count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return view('host.inquiries.index', [
            'inquiries' => $baseQuery
                ->with(['property.images', 'studentProfile.user'])
                ->latest()
                ->latest('id')
                ->paginate(10),
            'pendingCount' => (int) ($statusCounts[HousingInquiryStatus::Pending->value] ?? 0),
            'reviewingCount' => (int) ($statusCounts[HousingInquiryStatus::Reviewing->value] ?? 0),
            'acceptedCount' => (int) ($statusCounts[HousingInquiryStatus::Accepted->value] ?? 0),
            'totalCount' => (int) $statusCounts->sum(),
        ]);
    }

    public function show(Request $request, HousingInquiry $inquiry): View
    {
        $this->ensureOwnership($request, $inquiry);

        $inquiry->load(['property.hostProfile.user', 'property.images', 'studentProfile.user']);

        return view('host.inquiries.show', [
            'inquiry' => $inquiry,
            'statuses' => HousingInquiryStatus::hostOptions(),
        ]);
    }

    public function updateStatus(
        UpdateHousingInquiryStatusRequest $request,
        HousingInquiry $inquiry,
        UpdateHousingInquiryStatus $updateHousingInquiryStatus,
    ): RedirectResponse {
        $this->ensureOwnership($request, $inquiry);

        abort_if($inquiry->status === HousingInquiryStatus::Withdrawn, 403);

        $previousStatus = $inquiry->status;
        $previousResponse = $inquiry->host_response;

        $updateHousingInquiryStatus->handle(
            $inquiry,
            HousingInquiryStatus::from($request->validated('status')),
            $request->validated('host_response'),
        );

        if ($inquiry->status !== $previousStatus || $inquiry->host_response !== $previousResponse) {
            $inquiry->loadMissing('studentProfile.user');

            if ($student = $inquiry->studentProfile?->user) {
                $student->notify(new HousingInquiryStatusUpdatedNotification($inquiry->refresh()));
            }
        }

        return back()->with('status', __('Housing inquiry updated.'));
    }

    private function ensureOwnership(Request $request, HousingInquiry $inquiry): void
    {
        $inquiry->loadMissing('property.hostProfile');

        abort_unless($inquiry->isOwnedByHost($request->user()), 404);
    }
}
