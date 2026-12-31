@extends('layouts.main')

@section('hero_title', $heroTitle ?? 'Welcome to Heroes Stations')

@section('title', __('translate.seo_home_title'))
@section('meta_description', Str::limit(__('translate.seo_home_description', ['activities' => $sites->pluck('local_name')->implode(app()->getLocale() === 'ar' ? '، ' : ', ')]), 157))

@section('style')
<style>
    /* Ads banner container */
    #adsCarousel,
    #adsCarousel .carousel-inner,
    #adsCarousel .carousel-item {
        height: 140px;
        /* ⭐ fixed banner height */
        max-height: 140px;
    }

    /* Ads carousel height control */
    #adsCarousel {
        overflow: hidden;
        border-radius: 12px;
        box-shadow: 0 4px 12px rgba(0, 0, 0, .08);
    }

    #adsCarousel .ad-banner-img {
        width: 100%;
        height: 140px;
        /* crop nicely */
        display: block;
        object-fit: fill;
        /* fill without distortion */
        object-position: center;
        /* center crop */
    }

    .reveal-card {
        opacity: 0;
        transform: translateY(40px) scale(0.95);
        filter: blur(6px);
        transition:
            opacity 0.6s ease,
            transform 0.6s ease,
            filter 0.6s ease;
        will-change: transform, opacity;
    }

    .reveal-card.show {
        opacity: 1;
        transform: translateY(0) scale(1);
        filter: blur(0);
    }
</style>

@endsection

@section('content')
@section('ads')
@if(count($ads))
<section class="py-2">
    <div class="container-fluid px-3">

        <div id="adsCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel">

            <div class="carousel-inner">

                @foreach($ads as $index => $slide)
                <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                    <x-site-image :path="$slide->image_url" alt="Heroes Station" :widths="[800, 1600]"
                        sizes="(min-width: 1400px) 1290px, 100vw" :eager="$index === 0" class="ad-banner-img" />
                </div>
                @endforeach

            </div>

            {{-- Controls OUTSIDE loop --}}
            <button class="carousel-control-prev" type="button" data-bs-target="#adsCarousel" data-bs-slide="prev">
                <span class="carousel-control-prev-icon"></span>
            </button>

            <button class="carousel-control-next" type="button" data-bs-target="#adsCarousel" data-bs-slide="next">
                <span class="carousel-control-next-icon"></span>
            </button>

        </div>

    </div>
</section>

@endif
@endsection

<section class="py-5">
    <div class="container">
        <div class="row g-4">
            @foreach($sites as $site)
            <div class="col-md-4">
                <a href="{{ url(app()->getLocale() . '/' . $site->slug) }}" class="text-decoration-none">
                    <div class="card site-card shadow-sm h-100 reveal-card">
                        <x-site-image :path="$site->hero_image_url" :alt="$site->local_name" :widths="[400, 800]"
                            sizes="(min-width: 768px) 420px, 100vw" class="banner" />
                        <div class="card-body text-center">
                            <img src="{{ $site->logo_path ? \App\Support\SiteImage::url($site->logo_path, 160) : \App\Support\Asset::url('assets/images/logo.webp') }}"
                                alt="" loading="lazy" decoding="async" style="height:50px; margin-bottom:10px;">
                            <h2 class="h5 site-name">{{ $site->{'name_' . app()->getLocale()} }}</h2>
                            <p>{{ $site->{'slogan_' . app()->getLocale()} ?? 'Visit this site to learn more.' }}</p>
                            <button class="btn btn-primary btn-visit">{{__('translate.visit_site')}}</button>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endsection

@section('scripts')

<script>
    document.addEventListener("DOMContentLoaded", () => {
        const cards = document.querySelectorAll('.reveal-card');

        cards.forEach((card, index) => {
            setTimeout(() => {
                card.classList.add('show');
            }, index * 150);
        });
    });
</script>
@endsection