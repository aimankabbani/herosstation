<!DOCTYPE html>
<html data-bs-theme="dark" lang="{{ app()->getLocale() }}"
      dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    @section('noindex', '1')
    @include('partials.seo')

    <link rel="stylesheet" href="{{ \App\Support\Asset::url('assets/vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('assets/css/theme.css') }}">
</head>

<body class="font-sans antialiased">

    <!-- Page container -->
    <div class="flex pt-16 min-h-screen">

        <!-- MAIN CONTENT (full width, mobile friendly) -->

        <div class="flex-1 p-6 flex items-center justify-center min-h-[calc(100vh-4rem)]">
            <main>
                <div class="container">
                    @yield('content')
                </div>
            </main>
        </div>

    </div>

    @yield('scripts')

</body>

</html>