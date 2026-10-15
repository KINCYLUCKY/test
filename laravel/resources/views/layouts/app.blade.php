<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="TechStore - Quality technology products at affordable prices in Kenya.">
    <title>@yield('title') | TechStore</title>
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>

@include('partials.navbar')

<main class="site-main">
    @yield('content')
</main><!-- /.site-main -->

@include('partials.footer')

<script src="{{ asset('js/script.js') }}"></script>
</body>
</html>