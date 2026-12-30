<!DOCTYPE html>
<html dir="rtl" lang="fa">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1" name="viewport"/>
@php
    $settings = app(\App\Services\SettingService::class);
    $siteTitle = $settings->get('site.site_title', 'اتاق اصناف مرکز استان گلستان');
    $iconSource = (string) $settings->get('site.site_favicon', '');
    $favicon = $iconSource !== '' ? image_url($iconSource, '') : null;
    if ($favicon) {
        // A newly selected icon must never be shadowed by a previous optimized copy.
        $iconPath = \App\Support\PublicFileUrl::normalizeStoragePath($iconSource);
        $iconAsset = 'assets/brand/site-'.substr(hash('sha256', $iconPath), 0, 20).'.png';
        if ($iconPath !== '' && is_file(public_path($iconAsset))) {
            $favicon = asset($iconAsset);
        }
    }
    $needsSwiper = request()->routeIs('home', 'guilds.show');
@endphp
<title>@yield('title', $siteTitle)</title>
<meta content="@yield('meta_description', 'اتاق اصناف مرکز استان گلستان')" name="description"/>
@hasSection('meta_keywords')
<meta name="keywords" content="{{ trim($__env->yieldContent('meta_keywords')) }}"/>
@endif
@if($favicon)<link rel="icon" href="{{ $favicon }}">@endif
@hasSection('canonical')<link rel="canonical" href="@yield('canonical')"/>@endif
@include('frontend.partials.styles')
@stack('styles')
</head>
<body>
@include('frontend.partials.header')
{{-- Market ticker is temporarily hidden until a reliable pricing API is connected.
@include('frontend.partials.market-ticker')
--}}
@yield('content')
@include('frontend.partials.footer')
@yield('after_footer')
@include('frontend.partials.scripts')
@stack('scripts')
</body>
</html>
