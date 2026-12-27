{{-- Local inline SVG icons (no external icon font/CDN). Usage: @include('web.partials.icon', ['name' => 'logout']) --}}
@php
    $svgAttrs = 'class="styroq-icon styroq-icon-'.$name.'" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"';
@endphp
@switch($name)
    @case('logout')
<svg {!! $svgAttrs !!}><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
        @break
    @case('user')
<svg {!! $svgAttrs !!}><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
        @break
    @case('cart')
<svg {!! $svgAttrs !!}><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
        @break
@endswitch
