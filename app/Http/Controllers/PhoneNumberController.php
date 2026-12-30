<?php

namespace App\Http\Controllers;

use App\Http\Services\PhoneNumberService;
use App\Models\Countries;
use App\Models\PhoneNumbers;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PhoneNumberController extends Controller
{
    protected $phoneNumberService;


    public function __construct(PhoneNumberService $service)
    {
        $this->phoneNumberService = $service;
    }

    public function show(string $locale, string $station)
    {
        return view('user.create', [
            'countries' => Countries::all(),
            'site' => $this->findSite($station),
        ]);
    }

    public function store(Request $request, string $locale, string $station)
    {
        $site = $this->findSite($station);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'dob' => 'required|date_format:Y-m-d|after:1900-01-01|before:today',
            'gender' => 'required|in:male,female',
            'country_code' => 'required|string|max:5|exists:countries,dial_code',
            'phone' => 'required|digits:9',
            'job' => ['required', Rule::in(PhoneNumbers::JOBS)],
            'job_other' => 'exclude_unless:job,other|required|string|max:255',
            'feedback' => ['required', Rule::in(PhoneNumbers::FEEDBACK)],
            'feedback_note' => 'exclude_unless:feedback,intermediate|required|string|max:1000',
        ], [
            'required' => __('translate.field_required'),
            'phone.digits' => __('translate.phone_invalid'),
            'dob.*' => __('translate.dob_invalid'),
        ]);

        $this->phoneNumberService->create($validated, $site);

        return redirect()->route('customer.follow', ['locale' => $locale, 'station' => $station]);
    }

    public function follow(string $locale, string $station)
    {
        return view('user.follow', ['site' => $this->findSite($station)]);
    }

    private function findSite(string $station): Site
    {
        return Site::where('customer_slug', $station)->firstOrFail();
    }
}
