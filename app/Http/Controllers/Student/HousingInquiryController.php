<?php

namespace App\Http\Controllers\Student;

use App\Actions\Student\SubmitHousingInquiry;
use App\Actions\Student\WithdrawHousingInquiry;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreHousingInquiryMessageRequest;
use App\Http\Requests\Student\StoreHousingInquiryRequest;
use App\Models\AccommodationReservation;
use App\Models\HousingInquiry;
use App\Models\Property;
use App\Notifications\HousingInquiryMessageReceivedNotification;
use App\Notifications\HousingInquiryReceivedNotification;
use App\Notifications\HousingInquiryStatusUpdatedNotification;
use App\Services\Payments\AccommodationReservePricing;
use App\Services\Payments\FonepayGateway;
use App\Services\Payments\PayPalGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HousingInquiryController extends Controller
{
    public function index(Request $request): View
    {
        $inquiries = HousingInquiry::query()
            ->with(['property.hostProfile.user', 'property.images'])
            ->whereHas('studentProfile', fn ($query) => $query->where('user_id', $request->user()->id))
            ->latest()
            ->latest('id')
            ->paginate(10);

        return view('student.housing-inquiries.index', [
            'inquiries' => $inquiries,
        ]);
    }

    public function show(Request $request, HousingInquiry $inquiry, AccommodationReservePricing $pricing, PayPalGateway $payPal, FonepayGateway $fonepay): View
    {
        $this->ensureOwnership($request, $inquiry);

        $inquiry->load(['property.hostProfile.user', 'property.images', 'messages.sender', 'studentProfile.user']);
        $this->ensureInitialMessage($inquiry);

        $reservation = AccommodationReservation::query()
            ->with('payment')
            ->where('property_id', $inquiry->property_id)
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['pending', 'confirmed'])
            ->latest('id')
            ->first();

        return view('student.housing-inquiries.show', [
            'inquiry' => $inquiry,
            'chatOpen' => $request->boolean('chat'),
            'reservation' => $reservation,
            'protectionEnabled' => $pricing->enabled(),
            'protectionAmountLabel' => $pricing->amountLabel(),
            'protectionHostReleaseLabel' => $pricing->formatAmount(min($pricing->hostReleaseMinor(), $pricing->amountMinor())),
            'protectionRemainderLabel' => $pricing->formatAmount(max(0, $pricing->amountMinor() - min($pricing->hostReleaseMinor(), $pricing->amountMinor()))),
            'paypalConfigured' => $payPal->isConfigured(),
            'fonepayConfigured' => $fonepay->isConfigured(),
        ]);
    }

    public function store(
        StoreHousingInquiryRequest $request,
        Property $property,
        SubmitHousingInquiry $submitHousingInquiry,
    ): RedirectResponse {
        abort_unless($property->isListed(), 404);

        $inquiry = $submitHousingInquiry->handle(
            $request->user()->studentProfileOrCreate(),
            $property,
            $request->validated('message'),
            $request->validated('move_in_date'),
            (int) $request->validated('stay_months'),
            (int) $request->validated('guests'),
        );

        if ($inquiry->wasRecentlyCreated) {
            $property->loadMissing('hostProfile.user');

            if ($host = $property->hostProfile?->user) {
                $host->notify(new HousingInquiryReceivedNotification($inquiry));
            }
        }

        $message = $inquiry->wasRecentlyCreated
            ? __('Housing inquiry sent.')
            : __('You have already enquired about this home.');

        return to_route('student.housing-inquiries.show', $inquiry)
            ->with('status', $message);
    }

    public function storeMessage(
        StoreHousingInquiryMessageRequest $request,
        HousingInquiry $inquiry,
    ): RedirectResponse {
        $this->ensureOwnership($request, $inquiry);

        $message = $inquiry->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => $request->validated('body'),
        ]);

        $inquiry->loadMissing('property.hostProfile.user');

        if ($host = $inquiry->property?->hostProfile?->user) {
            $host->notify(new HousingInquiryMessageReceivedNotification($inquiry, $message));
        }

        return to_route('student.housing-inquiries.show', ['inquiry' => $inquiry, 'chat' => 1])
            ->with('status', __('Message sent.'));
    }

    public function withdraw(
        Request $request,
        HousingInquiry $inquiry,
        WithdrawHousingInquiry $withdrawHousingInquiry,
    ): RedirectResponse {
        $this->ensureOwnership($request, $inquiry);

        abort_unless($inquiry->isWithdrawable(), 403);

        $withdrawHousingInquiry->handle($inquiry);

        $inquiry->loadMissing(['property.hostProfile.user', 'studentProfile.user']);

        if ($host = $inquiry->property?->hostProfile?->user) {
            $host->notify(new HousingInquiryStatusUpdatedNotification($inquiry->refresh()));
        }

        return back()->with('status', __('Housing inquiry withdrawn.'));
    }

    private function ensureOwnership(Request $request, HousingInquiry $inquiry): void
    {
        $inquiry->loadMissing('studentProfile');

        abort_unless($inquiry->isOwnedByStudent($request->user()), 404);
    }

    private function ensureInitialMessage(HousingInquiry $inquiry): void
    {
        if ($inquiry->messages->isNotEmpty() || blank($inquiry->message)) {
            return;
        }

        $inquiry->messages()->create([
            'sender_id' => $inquiry->studentProfile->user_id,
            'body' => $inquiry->message,
        ]);

        $inquiry->load('messages.sender');
    }
}
