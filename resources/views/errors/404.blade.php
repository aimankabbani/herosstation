{{-- The address may match no route, so the language comes from the address itself. Arabic is the default. --}}
@php(app()->setLocale(request()->segment(1) === 'en' ? 'en' : 'ar'))
@extends('layouts.app')

@section('title', __('translate.not_found_title') . ' | Heroes Station')
@section('noindex', '1')

@push('styles')
<style>
    .not-found {
        min-height: calc(100vh - 70px);
    }

    .not-found svg {
        width: min(440px, 80vw);
        height: auto;
    }
</style>
@endpush

@section('content')
<section class="not-found d-flex align-items-center py-5">
    <div class="container text-center">

        {{-- 404 drawn like the logo: slanted yellow letters, the grey S shield as the zero, the splashed wedge below --}}
        <svg viewBox="30 10 590 465" role="img" aria-label="404" class="mb-4">
            <defs>
                <filter id="splash" x="0" y="0" width="100%" height="100%">
                    <feTurbulence type="fractalNoise" baseFrequency="0.035 0.05" numOctaves="4" seed="8" />
                    <feColorMatrix values="0 0 0 0 0  0 0 0 0 0  0 0 0 0 0  22 0 0 0 -11.5" />
                    <feComposite in="SourceGraphic" operator="in" />
                </filter>
            </defs>
            <g fill="var(--hs-yellow)">
                <path id="four" transform="matrix(1 -.225 0 1 40 151)" d="M0 0h62v125h66V0h62v290h-62V185H16L0 169z" />
                <use href="#four" transform="translate(380 -85.5)" />
                <path fill="#000" d="M30 474 620 341V474z" />
                <path filter="url(#splash)" d="M30 474 620 341V474z" />
            </g>
            <path fill="var(--hs-grey)" transform="translate(172 23) scale(.41)"
                d="M217 187 528 117V405L443 323V232L305 265V310L528 515V700L370 893 217 768V477L305 557V690L370 762 443 680V573L217 367z" />
        </svg>

        <h1 class="fw-bold text-white mb-3">{{ __('translate.not_found_title') }}</h1>
        <p class="fs-5 text-secondary mb-4">{{ __('translate.not_found_text') }}</p>

        <div class="d-flex flex-wrap justify-content-center gap-3">
            <a href="{{ url(app()->getLocale()) }}" class="btn btn-warning btn-lg px-4">{{ __('translate.back_home') }}</a>
            <a href="{{ url(app()->getLocale() . '/reserve-now') }}" class="btn btn-outline-light btn-lg px-4">{{ __('translate.reserve_now') }}</a>
        </div>
    </div>
</section>
@endsection
