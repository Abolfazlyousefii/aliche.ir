@php
    $mainStylesPath = public_path('assets/css/styles.css');
    $layoutLockPath = public_path('assets/css/home-layout-lock.css');
    $mainStylesVersion = is_file($mainStylesPath) ? filemtime($mainStylesPath) : '1';
    $layoutLockVersion = is_file($layoutLockPath) ? filemtime($layoutLockPath) : '1';
@endphp
<link href="{{ asset('assets/vendor/vazirmatn-v16/vazirmatn-arabic.woff2') }}" rel="preload" as="font" type="font/woff2" crossorigin/>
<link href="{{ asset('assets/vendor/bootstrap-5.3.3/bootstrap.rtl.min.css') }}" rel="stylesheet"/>
@if($needsSwiper)
<link href="{{ asset('assets/vendor/swiper-11.2.10/swiper-bundle.min.css') }}" rel="stylesheet"/>
@endif
<link href="{{ asset('assets/css/styles.css') }}?v={{ $mainStylesVersion }}" rel="stylesheet"/>
<link href="{{ asset('assets/css/home-layout-lock.css') }}?v={{ $layoutLockVersion }}" rel="stylesheet"/>

@if(request()->routeIs('guilds.show'))
    @php
        // The canonical guild-profile stylesheet lives under the repository's
        // public/ tree, while public_path() may target the separate public_html/.
        // Use its source mtime for cache-busting when the web root is synced.
        $guildProfileStylesPath = base_path('public/assets/css/guild-profile.css');
        $guildProfileStylesVersion = is_file($guildProfileStylesPath) ? filemtime($guildProfileStylesPath) : '1';
        $guildMemberImagesPath = public_path('assets/css/guild-member-images.css');
        $guildMemberImagesVersion = is_file($guildMemberImagesPath) ? filemtime($guildMemberImagesPath) : '1';
    @endphp
    <link href="{{ asset('assets/css/guild-profile.css') }}?v={{ $guildProfileStylesVersion }}" rel="stylesheet"/>
    <link href="{{ asset('assets/css/guild-member-images.css') }}?v={{ $guildMemberImagesVersion }}" rel="stylesheet"/>
    @php
        $guildMinimalStylesPath = base_path('public/assets/css/guild-minimal.css');
        $guildMinimalStylesVersion = is_file($guildMinimalStylesPath)
            ? substr(md5_file($guildMinimalStylesPath), 0, 12)
            : '1';
    @endphp
    <link href="{{ asset('assets/css/guild-minimal.css') }}?v={{ $guildMinimalStylesVersion }}" rel="stylesheet"/>
@endif

@if(request()->routeIs('posts.index'))
    @php
        $newsArchivePaginationStylesPath = public_path('assets/css/news-archive-pagination.css');
        $newsArchivePaginationStylesVersion = is_file($newsArchivePaginationStylesPath)
            ? filemtime($newsArchivePaginationStylesPath)
            : '1';
    @endphp
    <link href="/assets/css/news-archive-pagination.css?v={{ $newsArchivePaginationStylesVersion }}" rel="stylesheet"/>
@endif

@php
    $footerRefinementPath = public_path('assets/css/footer-refinement.css');
    $footerRefinementVersion = is_file($footerRefinementPath) ? filemtime($footerRefinementPath) : '1';
@endphp
<link href="{{ asset('assets/css/footer-refinement.css') }}?v={{ $footerRefinementVersion }}" rel="stylesheet"/>
