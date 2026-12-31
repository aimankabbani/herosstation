<?php

namespace App\Http\Controllers;

use App\Http\Services\BotMessenger;
use App\Http\Services\WevlixService;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReservationController extends Controller
{
    public function store(Request $request, BotMessenger $bot)
    {
        // People often type the zero that a number has inside its own country.
        $request->merge(['customer_phone' => ltrim((string) $request->customer_phone, '0') ?: null]);
        $request->validate([
            'site_id' => 'required|exists:sites,id',
            'date' => 'required|date',
            'time' => 'required',
            'note' => 'nullable|string',
            'phone_number' => 'required|string',
            'country_code' => 'required_with:customer_phone|string|max:5|exists:countries,dial_code',
            'customer_phone' => ['nullable', $request->country_code === '+963' ? 'digits:9' : 'digits_between:6,12'],
            'locale' => 'nullable|in:ar,en',
        ]);

        $reservation = Reservation::create([
            'user_id' => Auth::id(),
            'site_id' => $request->site_id,
            'date' => $request->date,
            'time' => $request->time,
            'note' => $request->note,
            'phone_number' => $request->phone_number,
            'customer_phone' => $request->customer_phone
                ? WevlixService::phone($request->country_code . $request->customer_phone)
                : null,
            'locale' => $request->locale,
        ]);

        // Only signed-in customers, as on the page, so that a script cannot make the bot write to strangers.
        if (Auth::check() && $bot->enabled()) {
            dispatch(fn () => app(BotMessenger::class)->start($reservation))->afterResponse();
        }

        return response()->json([
            'status' => true,
            'reservation' => $reservation
        ]);
    }
}
