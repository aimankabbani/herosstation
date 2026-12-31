<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ContactController extends Controller
{
    public function send(Request $request, string $locale)
    {
        $site = Site::findOrFail($request->integer('site_id'));
        $back = redirect()->to(route('site.page', ['locale' => $locale, 'slug' => $site->slug]) . '#contact-form');

        // People do not see this field, so only a spam script fills it in.
        if ($request->filled('leave_empty')) {
            return $back->with('contact_sent', true);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'subject' => 'nullable|string|max:255',
            'message' => 'required|string|max:5000',
        ], [
            'required' => __('translate.field_required'),
            'email' => __('translate.email_invalid'),
            'max' => __('translate.text_too_long'),
        ]);

        if ($validator->fails()) {
            return $back->withErrors($validator, 'contact')->withInput($request->only('name', 'email', 'subject', 'message'));
        }

        Contact::create($validator->validated() + ['site_id' => $site->id]);

        return $back->with('contact_sent', true);
    }
}
