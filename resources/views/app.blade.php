<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        {{-- $preview (App\Support\LinkPreview) is set by pages that have their own;
             the rest describe the site. In the browser, Vue's <Head> takes over the title. --}}
        @php
            $siteName = config('app.name', 'Laravel');
            $title = $preview->title ?? $siteName;
            $description = $preview->description ?? 'ProperLy: find, list and manage property for sale and rent in Malaysia. Property, managed properly.';
        @endphp
        <title inertia>{{ isset($preview) ? "{$title} - {$siteName}" : $title }}</title>
        <meta name="description" content="{{ $description }}">

        <!-- Link previews in WhatsApp, Facebook, Telegram, X... -->
        <meta property="og:site_name" content="{{ $siteName }}">
        <meta property="og:type" content="website">
        <meta property="og:locale" content="en_MY">
        <meta property="og:title" content="{{ $title }}">
        <meta property="og:description" content="{{ $description }}">
        @if ($preview->url ?? null)
            <meta property="og:url" content="{{ $preview->url }}">
            <link rel="canonical" href="{{ $preview->url }}">
        @endif
        @if ($preview->image ?? null)
            <meta property="og:image" content="{{ $preview->image }}">
            <meta property="og:image:type" content="image/jpeg">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta property="og:image:alt" content="{{ $preview->imageAlt }}">
            <meta name="twitter:card" content="summary_large_image">
        @else
            <meta property="og:image" content="{{ asset('images/brand/icon-512.png') }}">
            <meta property="og:image:width" content="512">
            <meta property="og:image:height" content="512">
            <meta name="twitter:card" content="summary">
        @endif

        <!-- Favicons: browsers that support SVG use it, others the 32px PNG;
             iPhones and iPads use the apple-touch-icon for home screen shortcuts. -->
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="icon" href="/favicon-32.png" type="image/png" sizes="32x32">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png" sizes="180x180">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased bg-gray-50 dark:bg-gray-900 text-gray-800 dark:text-gray-300">
        @inertia
    </body>
</html>
