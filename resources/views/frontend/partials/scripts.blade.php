@php
    $mainJsPath = public_path('assets/js/main.js');
    $ajaxCoreJsPath = public_path('assets/js/ajax-core.js');
    $mainJsVersion = is_file($mainJsPath) ? filemtime($mainJsPath) : '1';
    $ajaxCoreJsVersion = is_file($ajaxCoreJsPath) ? filemtime($ajaxCoreJsPath) : '1';
@endphp

<script src="{{ asset('assets/vendor/bootstrap-5.3.3/bootstrap.bundle.min.js') }}"></script>
@if($needsSwiper)
<script src="{{ asset('assets/vendor/swiper-11.2.10/swiper-bundle.min.js') }}"></script>
@endif
<script src="{{ asset('assets/js/main.js') }}?v={{ $mainJsVersion }}"></script>
<script src="{{ asset('assets/js/ajax-core.js') }}?v={{ $ajaxCoreJsVersion }}"></script>
