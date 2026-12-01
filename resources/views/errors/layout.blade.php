{{-- Stand-alone error page: makes no SOAP calls, so it works even when the SOAP server is down. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') · {{ config('app.name') }}</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/site.css') }}">
</head>
<body class="d-grid min-vh-100" style="place-items: center">
    <div class="text-center p-4" style="max-width: 560px">
        <div style="font-size: 4.5rem">@yield('emoji', '🍽️')</div>
        <div class="eyebrow mb-2">Error @yield('code')</div>
        <h1 class="h2 mb-3">@yield('title')</h1>
        <p class="text-muted mb-4">@yield('message')</p>
        @yield('extra')
        <div class="d-flex flex-wrap gap-2 justify-content-center">
            <a href="{{ url('/') }}" class="btn btn-brand px-4"><i class="bi bi-house me-1"></i>Back to home</a>
            <a href="javascript:history.back()" class="btn btn-light px-4">Go back</a>
        </div>
    </div>
</body>
</html>
