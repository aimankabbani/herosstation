@extends('layouts.master')

@section('content')

<div class="d-flex justify-content-center align-items-center min-vh-100 py-3">

    <div class="card shadow p-4 text-center" style="width: 100%; max-width: 400px;">

        <div class="mb-3">
            <img src="/assets/images/logo.png" alt="Heroes Station" style="width: 200px; margin: -30px 0;">
        </div>

        <h1 class="h4 mb-2">{{ __('translate.thank_you') }}</h1>
        <p class="text-secondary mb-4">{{ __('translate.follow_intro') }}</p>

        {{-- Instagram and Facebook do not report likes back, so opening both pages unlocks the button. --}}
        <a href="{{ $site->instagram ?: 'https://www.instagram.com/heroesstation1/' }}" target="_blank" rel="noopener"
            data-social="instagram" class="btn btn-lg w-100 mb-3 text-white" style="background: #c13584;">
            <i class="bi bi-instagram"></i> {{ __('translate.like_on_instagram') }}
            <i class="bi bi-check-circle-fill" data-done hidden></i>
        </a>

        <a href="{{ $site->facebook ?: 'https://www.facebook.com/HeroesStation1' }}" target="_blank" rel="noopener"
            data-social="facebook" class="btn btn-lg w-100 mb-4 text-white" style="background: #1877f2;">
            <i class="bi bi-facebook"></i> {{ __('translate.like_on_facebook') }}
            <i class="bi bi-check-circle-fill" data-done hidden></i>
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
