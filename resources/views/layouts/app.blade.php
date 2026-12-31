<!DOCTYPE html>
<html data-bs-theme="dark" lang="{{ app()->getLocale() }}" class="@yield('htmlClass')">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.seo')

    {{-- Main CSS --}}
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('assets/css/style.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('assets/css/navbar.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('assets/vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('assets/css/theme.css') }}">


    @stack('styles')
</head>

<body class="dark">
    {{-- Navbar --}}
    @include('partials.navbar')

    {{-- Page Content --}}
    <main dir="{{ in_array(app()->getLocale(), ['ar','he','fa']) ? 'rtl' : 'ltr' }}">
        @yield('content')
    </main>

    {{-- Footer --}}
    @include('partials.footer')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const elements = document.querySelectorAll('.scroll-up');
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('show');
                    }
                });
            }, {
                threshold: 0.1
            }); // 10% visible to trigger

            elements.forEach(el => observer.observe(el));
        });
    </script>


    @yield('scripts')
    <!-- Bootstrap JS -->
    <script src="{{ \App\Support\Asset::url('assets/vendor/bootstrap.bundle.min.js') }}" defer></script>
</body>

</html>