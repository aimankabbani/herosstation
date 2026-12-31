@extends('layouts.master')

@section('content')

<div class="d-flex justify-content-center align-items-center min-vh-100 py-3">

    <div class="card shadow p-4 text-center" style="width: 100%; max-width: 400px;">

        <div class="mb-3">
            <img src="{{ \App\Support\Asset::url('assets/images/logo.webp') }}" width="200" height="141" alt="Heroes Station" style="width: 200px; height: auto; margin: -30px 0;">
        </div>

        <h1 class="h4 mb-2">{{ __('translate.thank_you') }}</h1>
        <p class="text-secondary mb-4">{{ __('translate.follow_intro') }}</p>

        {{-- Instagram and Facebook do not report likes back, so opening both pages unlocks the button. --}}
        <a href="{{ $site->instagram ?: 'https://www.instagram.com/heroesstation1/' }}" target="_blank" rel="noopener"
            data-social="instagram" class="btn btn-lg w-100 mb-3 text-white" style="background: #c13584;">
            <svg width="1em" height="1em" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true" style="vertical-align: -.125em;"><path d="M8 0C5.829 0 5.556.01 4.703.048 3.85.088 3.269.222 2.76.42a3.9 3.9 0 0 0-1.417.923A3.9 3.9 0 0 0 .42 2.76C.222 3.268.087 3.85.048 4.7.01 5.555 0 5.827 0 8.001c0 2.172.01 2.444.048 3.297.04.852.174 1.433.372 1.942.205.526.478.972.923 1.417.444.445.89.719 1.416.923.51.198 1.09.333 1.942.372C5.555 15.99 5.827 16 8 16s2.444-.01 3.298-.048c.851-.04 1.434-.174 1.943-.372a3.9 3.9 0 0 0 1.416-.923c.445-.445.718-.891.923-1.417.197-.509.332-1.09.372-1.942C15.99 10.445 16 10.173 16 8s-.01-2.445-.048-3.299c-.04-.851-.175-1.433-.372-1.941a3.9 3.9 0 0 0-.923-1.417A3.9 3.9 0 0 0 13.24.42c-.51-.198-1.092-.333-1.943-.372C10.443.01 10.172 0 7.998 0zm-.717 1.442h.718c2.136 0 2.389.007 3.232.046.78.035 1.204.166 1.486.275.373.145.64.319.92.599s.453.546.598.92c.11.281.24.705.275 1.485.039.843.047 1.096.047 3.231s-.008 2.389-.047 3.232c-.035.78-.166 1.203-.275 1.485a2.5 2.5 0 0 1-.599.919c-.28.28-.546.453-.92.598-.28.11-.704.24-1.485.276-.843.038-1.096.047-3.232.047s-2.39-.009-3.233-.047c-.78-.036-1.203-.166-1.485-.276a2.5 2.5 0 0 1-.92-.598 2.5 2.5 0 0 1-.6-.92c-.109-.281-.24-.705-.275-1.485-.038-.843-.046-1.096-.046-3.233s.008-2.388.046-3.231c.036-.78.166-1.204.276-1.486.145-.373.319-.64.599-.92s.546-.453.92-.598c.282-.11.705-.24 1.485-.276.738-.034 1.024-.044 2.515-.045zm4.988 1.328a.96.96 0 1 0 0 1.92.96.96 0 0 0 0-1.92m-4.27 1.122a4.109 4.109 0 1 0 0 8.217 4.109 4.109 0 0 0 0-8.217m0 1.441a2.667 2.667 0 1 1 0 5.334 2.667 2.667 0 0 1 0-5.334"/></svg> {{ __('translate.like_on_instagram') }}
            <span data-done hidden><svg width="1em" height="1em" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true" style="vertical-align: -.125em;"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/></svg></span>
        </a>

        <a href="{{ $site->facebook ?: 'https://www.facebook.com/HeroesStation1' }}" target="_blank" rel="noopener"
            data-social="facebook" class="btn btn-lg w-100 mb-4 text-white" style="background: #1877f2;">
            <svg width="1em" height="1em" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true" style="vertical-align: -.125em;"><path d="M16 8.049c0-4.446-3.582-8.05-8-8.05C3.58 0-.002 3.603-.002 8.05c0 4.017 2.926 7.347 6.75 7.951v-5.625h-2.03V8.05H6.75V6.275c0-2.017 1.195-3.131 3.022-3.131.876 0 1.791.157 1.791.157v1.98h-1.009c-.993 0-1.303.621-1.303 1.258v1.51h2.218l-.354 2.326H9.25V16c3.824-.604 6.75-3.934 6.75-7.951"/></svg> {{ __('translate.like_on_facebook') }}
            <span data-done hidden><svg width="1em" height="1em" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true" style="vertical-align: -.125em;"><path d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0m-3.97-3.03a.75.75 0 0 0-1.08.022L7.477 9.417 5.384 7.323a.75.75 0 0 0-1.06 1.06L6.97 11.03a.75.75 0 0 0 1.079-.02l3.992-4.99a.75.75 0 0 0-.01-1.05z"/></svg></span>
        </a>

        <button type="button" id="continue" class="btn btn-warning btn-lg w-100" disabled
            data-url="{{ route('site.page', ['locale' => app()->getLocale(), 'slug' => $site->slug]) }}">
            {{ __('translate.continue') }}
        </button>
    </div>

</div>
@endsection

@section('scripts')
<script>
    const links = [...document.querySelectorAll('[data-social]')];
    const button = document.getElementById('continue');
    const opened = {};

    // Kept for the visit, because a phone may reload this page after the app was open.
    function remember(name) {
        opened[name] = true;
        try { sessionStorage.setItem('opened-' + name, '1'); } catch (e) {}
    }

    function wasOpened(name) {
        try { return opened[name] || sessionStorage.getItem('opened-' + name) === '1'; } catch (e) { return !!opened[name]; }
    }

    function update() {
        links.forEach(link => link.querySelector('[data-done]').hidden = !wasOpened(link.dataset.social));
        button.disabled = !links.every(link => wasOpened(link.dataset.social));
    }

    links.forEach(link => link.addEventListener('click', function () {
        remember(link.dataset.social);
        update();
    }));

    button.addEventListener('click', () => window.location.href = button.dataset.url);
    update();
</script>
@endsection
