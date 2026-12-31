<!DOCTYPE html>
<html data-bs-theme="dark" lang="{{ app()->getLocale() }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo')

    <!-- Bootstrap 5 CSS -->
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('assets/vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/custom/custom.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('assets/css/navbar.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('assets/css/theme.css') }}">

    @yield('style')

</head>

<body>
    @include('partials.navbar')
    <div class="container">

        @yield('ads')
        @if(isset($sites) && $sites->count())
        <h1 class="visually-hidden">@yield('title')</h1>
        <section class="hero">
            <div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel">

                <div class="carousel-inner">
                    @foreach($sites as $index => $slide)
                    <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                        <x-site-image :path="$slide->hero_image_url" :alt="$slide->local_name" :widths="[800, 1200, 1600]"
                            sizes="(min-width: 1400px) 1320px, 100vw" :eager="$index === 0" class="d-block w-100 hero-image" />

                        <div class="carousel-caption d-flex align-items-center justify-content-center">
                            <p class="carousel-title">{{ $slide->name ?? 'Welcome to Heroes Stations' }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>

                <!-- Controls -->
                <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon"></span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
                    <span class="carousel-control-next-icon"></span>
                </button>

            </div>
        </section>
        @else
        <section class="hero">
            <h1>@yield('hero_title', 'Welcome to Heroes Stations')</h1>
        </section>
        @endif

        <!-- Sites Grid -->
        @yield('content')


    </div>
    <!-- Footer -->
    <footer>
        &copy; {{ date('Y') }} — Smart Impact
    </footer>

    <!-- Bootstrap JS -->
    <script src="{{ \App\Support\Asset::url('assets/vendor/bootstrap.bundle.min.js') }}" defer></script>

    @yield('scripts')
</body>

</html>