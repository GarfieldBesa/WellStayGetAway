<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\PropertyInquiryMail;
use App\Models\CalendarBlock;
use App\Models\Inquiry;
use App\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class InquiryApiController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'property_id' => ['required', 'integer', 'exists:properties,id'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => ['nullable', 'string', 'max:40'],
            'check_in' => ['nullable', 'date', 'after_or_equal:today'],
            'check_out' => ['nullable', 'required_with:check_in', 'date', 'after:check_in'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:20'],
            'reserve_dates' => ['nullable', 'boolean'],
            'message' => ['required', 'string', 'min:3', 'max:2000'],
        ]);

        $property = Property::query()
            ->published()
            ->findOrFail($validated['property_id']);

        $checkIn = $validated['check_in'] ?? null;
        $checkOut = $validated['check_out'] ?? null;
        $shouldReserve = (bool) ($validated['reserve_dates'] ?? false) && $checkIn && $checkOut;

        $result = DB::transaction(function () use ($property, $validated, $checkIn, $checkOut, $shouldReserve): array {
            if ($checkIn && $checkOut) {
                $conflict = $property->calendarBlocks()
                    ->active()
                    ->overlapping($checkIn, $checkOut)
                    ->first();

                if ($conflict) {
                    throw ValidationException::withMessages([
                        'check_in' => [
                            "Selected dates overlap an existing {$conflict->source_label} booking ({$conflict->start_date->format('M j')} – {$conflict->end_date->format('M j')}). Please choose different dates.",
                        ],
                    ]);
                }
            }

            $inquiry = Inquiry::query()->create([
                'property_id' => $property->id,
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'guests' => $validated['guests'] ?? null,
                'message' => $validated['message'],
                'status' => $shouldReserve ? 'scheduled' : 'new',
            ]);

            $block = null;
            if ($shouldReserve) {
                $block = CalendarBlock::query()->create([
                    'property_id' => $property->id,
                    'source' => 'direct',
                    'guest_name' => $validated['name'],
                    'summary' => "Direct Booking — {$validated['name']}",
                    'start_date' => $checkIn,
                    'end_date' => $checkOut,
                    'status' => 'confirmed',
                    'notes' => "Booked directly via Vue.js listings portal ({$validated['email']}).",
                ]);
            }

            return ['inquiry' => $inquiry, 'block' => $block];
        });

        /** @var Inquiry $inquiry */
        $inquiry = $result['inquiry'];
        /** @var CalendarBlock|null $block */
        $block = $result['block'];

        $recipientEmail = (string) config('mail.inquiry_recipient', 'maryann.mendoza@wellstaygetaway.com');
        $emailSent = false;

        try {
            Mail::to($recipientEmail)->send(new PropertyInquiryMail($inquiry, $property, $block));
            $emailSent = true;
        } catch (\Throwable $e) {
            Log::warning('Failed to send property inquiry email.', [
                'inquiry_id' => $inquiry->id,
                'recipient' => $recipientEmail,
                'error' => $e->getMessage(),
            ]);
        }

        return response()->json([
            'message' => $block
                ? 'Your inquiry has already been sent to Mary Ann Mendoza and your selected dates are reserved. She will get in touch shortly. Thank you.'
                : 'Your inquiry has already been sent to Mary Ann Mendoza and she will get in touch shortly. Thank you.',
            'recipient' => [
                'name' => 'Mary Ann Mendoza',
                'email' => $recipientEmail,
            ],
            'email_sent' => $emailSent,
            'data' => [
                'id' => $inquiry->id,
                'property_id' => $inquiry->property_id,
                'status' => $inquiry->status,
                'check_in' => $inquiry->check_in?->toDateString(),
                'check_out' => $inquiry->check_out?->toDateString(),
                'calendar_block_id' => $block?->id,
                'created_at' => $inquiry->created_at?->toISOString(),
            ],
        ], 201);
    }
}
