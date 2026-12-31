@extends('layouts.master')

@section('content')

<div class="d-flex justify-content-center align-items-center min-vh-100 py-3">

    <div class="card shadow p-4" style="width: 100%; max-width: 400px;">

        <div class="text-center mb-3">
            <img src="{{ \App\Support\Asset::url('assets/images/logo.webp') }}" width="200" height="141" alt="Heroes Station" style="width: 200px; height: auto; margin: -30px 0;">
        </div>

        <h1 class="h4 text-center mb-1">{{ $site->local_name }}</h1>
        <p class="text-center text-secondary mb-4">{{ __('translate.customer_form_title') }}</p>

        <form action="{{ route('customer.store', ['locale' => app()->getLocale(), 'station' => $site->customer_slug]) }}" method="POST">
            @csrf

            <div class="mb-3">
                <label for="name" class="form-label fw-semibold">{{ __('translate.full_name') }}</label>
                <input type="text" name="name" id="name" maxlength="255" autocomplete="name"
                    class="form-control @error('name') is-invalid @enderror"
                    value="{{ old('name') }}" required>
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label for="dob" class="form-label fw-semibold">{{ __('translate.date_of_birth') }}</label>
                <input type="date" name="dob" id="dob" autocomplete="bday"
                    min="1900-01-02" max="{{ now()->subDay()->toDateString() }}"
                    class="form-control @error('dob') is-invalid @enderror"
                    value="{{ old('dob') }}" required>
                @error('dob') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text" id="age" data-text="{{ __('translate.age_years') }}" hidden></div>
            </div>

            <div class="mb-3">
                <span class="form-label fw-semibold d-block">{{ __('translate.gender') }}</span>
                @foreach (['male', 'female'] as $gender)
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="gender" id="{{ $gender }}" value="{{ $gender }}"
                        @checked(old('gender') === $gender) required>
                    <label class="form-check-label" for="{{ $gender }}">{{ __("translate.$gender") }}</label>
                </div>
                @endforeach
                @error('gender') <div class="text-danger small">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label for="phone" class="form-label fw-semibold">{{ __('translate.phone_number') }}</label>
                <div class="input-group" dir="ltr">
                    <select name="country_code" class="form-select" style="flex: 0 0 120px;" aria-label="Country code">
                        @foreach ($countries as $country)
                        <option value="{{ $country->dial_code }}" @selected($country->dial_code === old('country_code', '+963'))>
                            {{ $country->flag }} {{ $country->dial_code }}
                        </option>
                        @endforeach
                    </select>
                    <input type="tel" name="phone" id="phone" inputmode="numeric" autocomplete="tel-national"
                        pattern="[0-9]{9}" maxlength="9" placeholder="9XXXXXXXX"
                        title="{{ __('translate.phone_invalid') }}"
                        class="form-control @error('phone') is-invalid @enderror"
                        value="{{ old('phone') }}" required>
                </div>
                @error('phone') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                @error('country_code') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label for="job" class="form-label fw-semibold">{{ __('translate.job') }}</label>
                <select name="job" id="job" class="form-select @error('job') is-invalid @enderror"
                    data-extra="job_other" data-extra-on="other" required>
                    <option value="">{{ __('translate.choose') }}</option>
                    @foreach (\App\Models\PhoneNumbers::JOBS as $job)
                    <option value="{{ $job }}" @selected(old('job') === $job)>{{ __("translate.jobs.$job") }}</option>
                    @endforeach
                </select>
                @error('job') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3" data-extra-field="job_other">
                <label for="job_other" class="form-label fw-semibold">{{ __('translate.job_other') }}</label>
                <input type="text" name="job_other" id="job_other" maxlength="255"
                    class="form-control @error('job_other') is-invalid @enderror" value="{{ old('job_other') }}">
                @error('job_other') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3">
                <label for="feedback" class="form-label fw-semibold">{{ __('translate.feedback') }}</label>
                <select name="feedback" id="feedback" class="form-select @error('feedback') is-invalid @enderror"
                    data-extra="feedback_note" data-extra-on="intermediate" required>
                    <option value="">{{ __('translate.choose') }}</option>
                    @foreach (\App\Models\PhoneNumbers::FEEDBACK as $feedback)
                    <option value="{{ $feedback }}" @selected(old('feedback') === $feedback)>{{ __("translate.feedback_options.$feedback") }}</option>
                    @endforeach
                </select>
                @error('feedback') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="mb-3" data-extra-field="feedback_note">
                <label for="feedback_note" class="form-label fw-semibold">{{ __('translate.feedback_note') }}</label>
                <textarea name="feedback_note" id="feedback_note" rows="3" maxlength="1000"
                    class="form-control @error('feedback_note') is-invalid @enderror">{{ old('feedback_note') }}</textarea>
                @error('feedback_note') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <button type="submit" class="btn btn-warning w-100">{{ __('translate.send') }}</button>
        </form>
    </div>

</div>
@endsection

@section('scripts')
<script>
    // Text fields that belong to one option only, such as the job when "other" is chosen.
    document.querySelectorAll('[data-extra]').forEach(function (select) {
        const field = document.getElementById(select.dataset.extra);
        const wrapper = document.querySelector('[data-extra-field="' + select.dataset.extra + '"]');

        function update() {
            const show = select.value === select.dataset.extraOn;
            wrapper.hidden = !show;
            field.required = show;
            field.disabled = !show;
        }

        select.addEventListener('change', update);
        update();
    });

    const dob = document.getElementById('dob');
    const ageText = document.getElementById('age');

    function showAge() {
        const birth = dob.value ? new Date(dob.value + 'T00:00:00') : null;
        const now = new Date();
        let age = birth ? now.getFullYear() - birth.getFullYear() : -1;

        if (birth && (now.getMonth() < birth.getMonth()
            || (now.getMonth() === birth.getMonth() && now.getDate() < birth.getDate()))) {
            age--;
        }

        ageText.hidden = age < 0 || age > 126;
        ageText.textContent = ageText.dataset.text.replace(':age', age);
    }

    dob.addEventListener('input', showAge);
    showAge();
</script>
@endsection
