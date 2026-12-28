@extends('web.layouts.app')

@section('title', config('app.name') .' | '. $product->name )
@section('meta_title', $product->name)
@section('meta_description', Str::limit(trim(strip_tags((string) $product->description)), 160) ?: __('web.default_meta_description'))
@section('use_quill', '1')

@section('meta_keywords', 'polystyrene manufacturer,expanded polystyrene / Expanded Polystyrene (EPS),extruded polystyrene / Extruded Polystyrene (XPS),polystyrene factory,polystyrene products,polystyrene insulation,Styrofoam supplier,styrofoam blocks / EPS styrofoam blocks,GCC / GCC region,Qatar,Saudi Arabia / KSA,
largest expanded polystyrene manufacturer in Qatar,leading polystyrene manufacturers in Saudi Arabia and the GCC region,Insulation EPS,Lightweight fill EPS,Packaging EPS,EPS formwork,XPS polystyrene boards,EPS foam panels for thermal insulation,expanded polystyrene blocks,external insulation system / EIFS,insulating brick filling,lightweight packaging solutions,
geofoam blocks,
EPS filling for voids,
foam floats,
raised flooring solutions,
expanded polystyrene granules,
cork ice boxes,
vegetable boxes,
polystyrene building blocks,
foam molds for complex shapes,
foam arches,
foam cornices,
foam columns,
foam domes,
thermal insulation,
building construction,
civil engineering,
floatation,
architectural design,
packaging,
void filling,
lightweight fill,
innovative polystyrene solutions,
high-quality EPS and XPS products,
class A fire‑retardant products,quality and sustainability,EPS product innovation,excellent customer service')

@section('og_image', ('https://styroq.com/storages/images/shop/'.$product->image))

@section('css')
<link rel="stylesheet" href="{{asset('web_assets/css/phase05-product-details.css?v=12')}}" />
<style>
    .lb-close {
        position: absolute !important;
        top: 10px !important;
        right: 33% !important;
        width: 35px !important;
        height: 35px !important;
        background: url('https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.4/images/close.png') no-repeat center center !important;
        background-size: contain !important;
        z-index: 9999 !important;
        opacity: 1 !important;
    }
</style>
@endsection

@section('js')
<script src="https://cdnjs.cloudflare.com/ajax/libs/axios/1.7.8/axios.min.js" integrity="sha512-v8+bPcpk4Sj7CKB11+gK/FnsbgQ15jTwZamnBf/xDmiQDcgOIYufBo6Acu1y30vrk8gg5su4x0CG3zfPaq5Fcg==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
<script>
    function addToCart(id){
        axios.post("{{route('web.cart.store')}}", {
            "_token": "{{ csrf_token() }}",
            "product_id": id
        }, {
            headers: {
                'X-CSRF-TOKEN': "{{ csrf_token() }}",
                'Accept': 'application/json'
            }
        }).then(function ({data}) {
            if(data.status == true){
                if (typeof window.updateHeaderCartCount === 'function' && typeof data.cart_count !== 'undefined') {
                    window.updateHeaderCartCount(data.cart_count);
                }
                if (window.styroqToast) {
                    window.styroqToast.success(data.message, {
                        title: "{{__('web.done')}}",
                        duration: 2800
                    });
                } else if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'success',
                        title: "{{__('web.done')}}",
                        text: data.message,
                    });
                }
            }
        }).catch(function (error) {
            if (error.response && error.response.status==401) {
                window.location.href = "{{route('web.login.show')}}";
            }
        })
    }

    (function () {
        document.addEventListener('DOMContentLoaded', function () {
            // Gallery thumbnail switcher + Magnific Popup lightbox
            var mainLink = document.getElementById('sqPdMainLink');
            var mainImg = document.getElementById('sqPdMainImg');
            var thumbs = document.querySelectorAll('.sq-pd-thumb');
            var gallerySources = [];

            if (mainLink) {
                gallerySources.push({ src: mainLink.getAttribute('href') });
            }
            thumbs.forEach(function (thumb, idx) {
                var fullSrc = thumb.getAttribute('data-full-src');
                if (idx > 0 && fullSrc) {
                    gallerySources.push({ src: fullSrc });
                }
                thumb.addEventListener('click', function () {
                    if (!mainImg || !mainLink || !fullSrc) {
                        return;
                    }
                    mainImg.setAttribute('src', fullSrc);
                    mainLink.setAttribute('href', fullSrc);
                    mainLink.setAttribute('data-gallery-index', String(idx));
                    thumbs.forEach(function (btn) {
                        var active = btn === thumb;
                        btn.classList.toggle('is-active', active);
                        btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                    });
                });
            });

            if (mainLink && window.jQuery && typeof window.jQuery.fn.magnificPopup === 'function') {
                window.jQuery(mainLink).on('click', function (e) {
                    e.preventDefault();
                    var startIndex = parseInt(mainLink.getAttribute('data-gallery-index') || '0', 10) || 0;
                    window.jQuery.magnificPopup.open({
                        items: gallerySources,
                        gallery: { enabled: gallerySources.length > 1 },
                        type: 'image',
                        mainClass: 'mfp-fade'
                    }, startIndex);
                });
            }

            // 3D Model Viewer progress, controls & error fallback
            var modelViewer = document.getElementById('myModel');
            var viewerStage = document.getElementById('sqPdViewerStage');
            var loaderContainer = document.getElementById('loader-container');
            var progressFill = document.getElementById('progress-fill');

            if (modelViewer) {
                var viewerGuard = document.getElementById('sqPdViewerGuard');
                var activateViewer = function () {
                    if (viewerStage && !viewerStage.classList.contains('is-error')) {
                        viewerStage.classList.add('is-interactive');
                    }
                };
                var deactivateViewer = function () {
                    if (viewerStage) {
                        viewerStage.classList.remove('is-interactive');
                    }
                };

                if (viewerGuard) {
                    viewerGuard.addEventListener('click', activateViewer);
                }
                if (viewerStage) {
                    viewerStage.addEventListener('mouseleave', deactivateViewer);
                }
                document.addEventListener('click', function (e) {
                    if (viewerStage && viewerStage.classList.contains('is-interactive') && !viewerStage.contains(e.target)) {
                        deactivateViewer();
                    }
                });
                document.addEventListener('keydown', function (e) {
                    if (e.key === 'Escape') {
                        deactivateViewer();
                    }
                });

                var hideLoader = function () {
                    if (loaderContainer) {
                        loaderContainer.classList.add('is-hidden');
                        setTimeout(function () {
                            if (loaderContainer.classList.contains('is-hidden')) {
                                loaderContainer.style.display = 'none';
                            }
                        }, 260);
                    }
                };

                modelViewer.addEventListener('progress', function (event) {
                    if (progressFill && event.detail && typeof event.detail.totalProgress === 'number') {
                        var percent = Math.round(event.detail.totalProgress * 100);
                        progressFill.style.width = Math.max(0, Math.min(100, percent)) + '%';
                    }
                });

                modelViewer.addEventListener('load', function () {
                    hideLoader();
                });

                modelViewer.addEventListener('error', function () {
                    hideLoader();
                    if (viewerStage) {
                        viewerStage.classList.add('is-error');
                    }
                });

                var initialOrbit = modelViewer.getAttribute('camera-orbit') || 'auto auto auto';
                var initialFov = modelViewer.getAttribute('field-of-view') || 'auto';

                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    modelViewer.removeAttribute('auto-rotate');
                }

                // Lazy-load model-viewer JS only when the 3D card nears the viewport or receives interaction
                var viewerScriptLoaded = false;
                var loadModelViewerScript = function () {
                    if (viewerScriptLoaded) {
                        return;
                    }
                    viewerScriptLoaded = true;
                    var script = document.createElement('script');
                    script.type = 'module';
                    script.src = 'https://unpkg.com/@google/model-viewer/dist/model-viewer.min.js';
                    document.head.appendChild(script);
                };
                if (viewerStage) {
                    viewerStage.addEventListener('pointerenter', loadModelViewerScript, { once: true });
                    viewerStage.addEventListener('focus', loadModelViewerScript, { once: true });
                    viewerStage.addEventListener('click', loadModelViewerScript, { once: true });
                    if ('IntersectionObserver' in window) {
                        var mvObserver = new IntersectionObserver(function (entries) {
                            entries.forEach(function (entry) {
                                if (entry.isIntersecting) {
                                    loadModelViewerScript();
                                    mvObserver.disconnect();
                                }
                            });
                        }, { rootMargin: '250px 0px' });
                        mvObserver.observe(viewerStage);
                    } else {
                        loadModelViewerScript();
                    }

                    // Keyboard controls for 3D viewer stage
                    viewerStage.addEventListener('keydown', function (e) {
                        var key = e.key;
                        if (['ArrowLeft', 'ArrowRight', 'ArrowUp', 'ArrowDown', '+', '=', '-', '0', ' '].indexOf(key) === -1) {
                            return;
                        }
                        if (e.target && e.target.tagName === 'BUTTON' && key === ' ') {
                            return;
                        }
                        e.preventDefault();
                        activateViewer();
                        loadModelViewerScript();
                        if (key === '+' || key === '=') {
                            adjustFov(-5);
                        } else if (key === '-') {
                            adjustFov(5);
                        } else if (key === '0') {
                            modelViewer.cameraOrbit = initialOrbit;
                            modelViewer.fieldOfView = initialFov;
                        } else if (key === ' ' && rotateBtn) {
                            rotateBtn.click();
                        } else if (typeof modelViewer.getCameraOrbit === 'function') {
                            var orbit = modelViewer.getCameraOrbit();
                            var dTheta = key === 'ArrowLeft' ? 0.25 : (key === 'ArrowRight' ? -0.25 : 0);
                            var dPhi = key === 'ArrowUp' ? -0.15 : (key === 'ArrowDown' ? 0.15 : 0);
                            modelViewer.cameraOrbit = (orbit.theta + dTheta) + 'rad ' + Math.max(0.2, Math.min(Math.PI - 0.2, orbit.phi + dPhi)) + 'rad ' + orbit.radius + 'm';
                        }
                    });
                }

                var resetBtn = document.getElementById('sqPdViewerReset');
                var zoomInBtn = document.getElementById('sqPdViewerZoomIn');
                var zoomOutBtn = document.getElementById('sqPdViewerZoomOut');
                var rotateBtn = document.getElementById('sqPdViewerRotate');

                if (resetBtn) {
                    resetBtn.addEventListener('click', function () {
                        activateViewer();
                        modelViewer.cameraOrbit = initialOrbit;
                        modelViewer.fieldOfView = initialFov;
                        if (typeof modelViewer.jumpCameraToGoal === 'function') {
                            modelViewer.jumpCameraToGoal();
                        }
                    });
                }

                var adjustFov = function (delta) {
                    var currentFov = 35;
                    if (typeof modelViewer.getFieldOfView === 'function') {
                        currentFov = modelViewer.getFieldOfView() || 35;
                    }
                    var nextFov = Math.max(12, Math.min(60, currentFov + delta));
                    modelViewer.fieldOfView = nextFov + 'deg';
                };

                if (zoomInBtn) {
                    zoomInBtn.addEventListener('click', function () {
                        activateViewer();
                        adjustFov(-5);
                    });
                }

                if (zoomOutBtn) {
                    zoomOutBtn.addEventListener('click', function () {
                        activateViewer();
                        adjustFov(5);
                    });
                }

                if (rotateBtn) {
                    rotateBtn.addEventListener('click', function () {
                        activateViewer();
                        var isRotating = modelViewer.hasAttribute('auto-rotate');
                        if (isRotating) {
                            modelViewer.removeAttribute('auto-rotate');
                            rotateBtn.setAttribute('aria-pressed', 'false');
                            rotateBtn.innerHTML = '<i class="bi bi-play-fill" aria-hidden="true"></i>';
                        } else {
                            modelViewer.setAttribute('auto-rotate', '');
                            rotateBtn.setAttribute('aria-pressed', 'true');
                            rotateBtn.innerHTML = '<i class="bi bi-pause-fill" aria-hidden="true"></i>';
                        }
                    });
                }
            }
        });
    })();
</script>
@php
    $seoCanonicalProduct = \App\Support\StorefrontSeo::canonicalForRequest(request());
    $seoProductImages = [\App\Support\StorefrontSeo::absoluteAssetUrl('/storages/images/shop/'.$product->image)];
    foreach ($images as $gImg) {
        $seoProductImages[] = \App\Support\StorefrontSeo::absoluteAssetUrl('/storages/images/shop_products/'.$gImg);
    }
    $productSchema = array_filter([
        "\x40context" => "https://schema.org",
        "@type" => "Product",
        "name" => $product->name,
        "image" => $seoProductImages,
        "description" => trim(strip_tags((string) $product->description)),
        "sku" => filled($product->sku ?? null) ? (string) $product->sku : null,
        "brand" => [
            "@type" => "Brand",
            "name" => filled($product->brand ?? null) ? (string) $product->brand : "StyroQ",
        ],
        "offers" => [
            "@type" => "Offer",
            "priceCurrency" => "KWD",
            "price" => number_format((float) $product->final_price, 3, '.', ''),
            "availability" => "https://schema.org/InStock",
            "url" => $seoCanonicalProduct,
        ],
    ], fn ($v) => $v !== null && $v !== '');
    $breadcrumbSchema = \App\Support\StorefrontSeo::breadcrumbSchema([
        ['name' => __('web.home'), 'url' => route('web.home')],
        ['name' => __('web.shop'), 'url' => route('web.shop')],
        ['name' => $product->name, 'url' => $seoCanonicalProduct],
    ]);
@endphp
<script type="application/ld+json">
{!! json_encode($productSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_HEX_TAG | JSON_HEX_AMP) !!}
</script>
<script type="application/ld+json">
{!! json_encode($breadcrumbSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
</script>
@endsection

@section('content')
@php
    $mainImageUrl = asset(env('STORAGE_PATH').'/images/shop/'.$product->image);
    $hasModel = $product->box_models != '' && $product->box_models != null;
    $hasGallery = count($images) > 0;
    $isRtl = __('web.dir') === 'rtl';
@endphp

<!-- page-header -->
<div class="page-title-wrap typo-white sq-product-header" dir="{{__('web.dir')}}">
    <div class="page-title-wrap-inner section-bg-img" style="background-image: url('{{asset('web_assets/images/bg/page-title-bg.jpg')}}');" data-bg="{{asset('web_assets/images/bg/page-title-bg.jpg')}}">
        <span class="black-overlay"></span>
        <div class="container">
            <div class="row text-center">
                <div class="col-md-12">
                    <div class="page-title-inner">
                        <nav id="breadcrumb" class="breadcrumb mb-2" aria-label="Breadcrumb">
                            <a href="{{route('web.home')}}" class="theme-color">{{__('web.home')}}</a>
                            <a href="{{route('web.shop')}}" class="theme-color">{{__('web.shop')}}</a>
                            <span class="current" aria-current="page">{{$product->name}}</span>
                        </nav>
                        <h1 class="page-title mb-0">{{$product->name}}</h1>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<!-- page-header -->

<!-- Page Content -->
<div class="content-wrapper pad-none sq-product-page" dir="{{__('web.dir')}}">
    <div class="content-inner">
        <section class="sq-pd-section">
            <div class="container sq-pd-container">
                <div class="sq-pd-topbar">
                    <a href="javascript:history.back()" class="sq-pd-back-btn">
                        <i class="bi {{ $isRtl ? 'bi-arrow-right' : 'bi-arrow-left' }}" aria-hidden="true"></i>
                        <span>{{__('web.back')}}</span>
                    </a>
                </div>

                <!-- Product Hero Card -->
                <div class="sq-pd-hero-card">
                    <div class="row g-4 g-lg-5 sq-pd-hero-row">
                        <!-- Media & Gallery Column -->
                        <div class="col-12 col-lg-6">
                            <div class="sq-pd-gallery">
                                <div class="sq-pd-main-stage">
                                    <a id="sqPdMainLink"
                                       href="{{$mainImageUrl}}"
                                       data-lightbox="gallery"
                                       data-title="{{$product->name}}"
                                       data-gallery-index="0"
                                       class="sq-pd-main-link"
                                       aria-label="{{$product->name}}">
                                        <img id="sqPdMainImg"
                                             src="{{$mainImageUrl}}"
                                             class="img-fluid sq-pd-main-img"
                                             width="600" height="600"
                                             fetchpriority="high" decoding="async"
                                             alt="{{$product->name}}">
                                        <span class="sq-pd-zoom-hint" aria-hidden="true">
                                            <i class="bi bi-arrows-fullscreen"></i>
                                        </span>
                                    </a>
                                </div>

                                @if ($hasGallery)
                                    <div class="sq-pd-thumbs" role="group" aria-label="{{$product->name}}">
                                        <button type="button"
                                                class="sq-pd-thumb is-active"
                                                data-full-src="{{$mainImageUrl}}"
                                                aria-pressed="true"
                                                aria-label="{{$product->name}} 1">
                                            <img src="{{$mainImageUrl}}" alt="{{$product->name}}">
                                        </button>
                                        @foreach ($images as $idx => $image)
                                            @php
                                                $galleryUrl = asset(env('STORAGE_PATH').'/images/shop_products/'.$image);
                                            @endphp
                                            <button type="button"
                                                    class="sq-pd-thumb"
                                                    data-full-src="{{$galleryUrl}}"
                                                    aria-pressed="false"
                                                    aria-label="{{$product->name}} {{$idx + 2}}">
                                                <img src="{{$galleryUrl}}" alt="{{$product->name}}">
                                            </button>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Product Details Column -->
                        <div class="col-12 col-lg-6">
                            <div class="sq-pd-info">
                                @if ($product->category)
                                    <a href="{{route('web.shop', ['cat' => $product->category->id])}}" class="sq-pd-category-chip">
                                        {{$product->category->name}}
                                    </a>
                                @endif

                                <h2 class="sq-pd-title">{{$product->name}}</h2>

                                <div class="sq-pd-price-wrap">
                                    @if ($product->discount > 0)
                                        <span class="sq-pd-price-current">{{__('web.currency')}} {{$product->final_price}}</span>
                                        <span class="sq-pd-price-original">{{__('web.currency')}} {{$product->price}}</span>
                                    @else
                                        <span class="sq-pd-price-current">{{__('web.currency')}} {{$product->price}}</span>
                                    @endif
                                </div>

                                <div class="sq-pd-actions">
                                    <a href="javascript:void(0);" onclick="addToCart({{$product->id}})" class="btn btn-info styroq-add-to-cart-btn">
                                        <svg class="styroq-cart-svg" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                            <circle cx="9" cy="21" r="1"></circle>
                                            <circle cx="20" cy="21" r="1"></circle>
                                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                        </svg>
                                        <span>{{__('web.add_to_cart')}}</span>
                                    </a>
                                </div>

                                <div class="sq-pd-description-block">
                                    <h3 class="sq-pd-section-heading">{{__('web.description')}}</h3>
                                    <div class="sq-pd-description ql-snow">{!! \App\Support\StorefrontHtml::clean($product->description) !!}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Product Hero Card End -->

                @if ($hasModel)
                    <!-- 3D Product Viewer Card (model-viewer script loaded lazily via IntersectionObserver) -->
                    <div class="sq-pd-viewer-card">
                        <div id="sqPdViewerStage" class="sq-pd-viewer-stage" tabindex="0" role="region" aria-label="{{ __('web.viewer_3d_label') }}: {{ $product->name }}">
                            <model-viewer
                                id="myModel"
                                src="{{ '/public/models/'.$product->box_models }}"
                                poster="{{$mainImageUrl}}"
                                loading="lazy"
                                alt="{{$product->name}}"
                                camera-controls
                                auto-rotate
                                disable-zoom
                                environment-image="neutral"
                                tone-mapping="aces"
                                exposure="0.95"
                                shadow-intensity="1.4"
                                shadow-softness="0.65">
                            </model-viewer>

                            <div id="sqPdViewerGuard" class="sq-pd-viewer-guard" aria-hidden="true"></div>

                            <div id="loader-container" class="sq-pd-loader" role="status" aria-live="polite">
                                <div class="sq-pd-spinner" aria-hidden="true"></div>
                                <div id="loader-text" class="sq-pd-loader-text">{{__('web.loading')}}</div>
                                <div id="progress-bar" class="sq-pd-progress-bar">
                                    <div id="progress-fill" class="sq-pd-progress-fill"></div>
                                </div>
                            </div>

                            <div class="sq-pd-viewer-controls" role="toolbar" aria-label="3D viewer controls">
                                <button type="button" id="sqPdViewerZoomIn" class="sq-pd-viewer-btn" aria-label="Zoom in">
                                    <i class="bi bi-zoom-in" aria-hidden="true"></i>
                                </button>
                                <button type="button" id="sqPdViewerZoomOut" class="sq-pd-viewer-btn" aria-label="Zoom out">
                                    <i class="bi bi-zoom-out" aria-hidden="true"></i>
                                </button>
                                <button type="button" id="sqPdViewerRotate" class="sq-pd-viewer-btn" aria-label="Toggle auto-rotate" aria-pressed="true">
                                    <i class="bi bi-pause-fill" aria-hidden="true"></i>
                                </button>
                                <button type="button" id="sqPdViewerReset" class="sq-pd-viewer-btn" aria-label="Reset view">
                                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                                </button>
                            </div>

                            <div class="sq-pd-viewer-error" role="img" aria-label="{{$product->name}}">
                                <img src="{{$mainImageUrl}}" alt="{{$product->name}}">
                                <span class="sq-pd-viewer-error-icon" aria-hidden="true">
                                    <i class="bi bi-box"></i>
                                </span>
                            </div>
                        </div>
                    </div>
                    <!-- 3D Product Viewer Card End -->
                @endif

                @if (count($next_products) > 0)
                    <!-- Related Products Grid -->
                    <div class="sq-pd-related">
                        <div class="sq-pd-related-header">
                            <h2 class="sq-pd-section-heading sq-pd-related-heading">{{__('web.related_products')}}</h2>
                        </div>
                        <div class="row g-4">
                            @foreach ($next_products as $next_product)
                                <div class="col-12 col-sm-6 col-md-4 d-flex">
                                    <div class="sq-pd-related-card">
                                        <div class="sq-pd-related-media">
                                            <img src="{{asset((env('STORAGE_PATH') ?: 'storages').'/images/shop/'.$next_product['image'])}}" class="img-fluid" width="320" height="320" loading="lazy" decoding="async" alt="{{$next_product['name']}}" />
                                        </div>
                                        <div class="sq-pd-related-body">
                                            <a href="{{route('web.shop.show', $next_product['id'])}}" class="sq-pd-related-title-link">
                                                <h3 class="sq-pd-related-title">{{$next_product['name']}}</h3>
                                            </a>
                                            <div class="sq-pd-related-price">
                                                @if ($next_product['discount'] > 0)
                                                    <span class="sq-pd-related-price-original">{{__('web.currency')}} {{$next_product['price']}}</span>
                                                    <span class="sq-pd-related-price-current">{{__('web.currency')}} {{$next_product['final_price']}}</span>
                                                @else
                                                    <span class="sq-pd-related-price-current">{{__('web.currency')}} {{$next_product['price']}}</span>
                                                @endif
                                            </div>
                                            <div class="sq-pd-related-actions">
                                                <a href="javascript:void(0);" onclick="event.stopPropagation(); addToCart({{$next_product['id']}})"
                                                    class="btn btn-default styroq-add-to-cart-btn sq-pd-related-add-btn">
                                                    <svg class="styroq-cart-svg" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
                                                        <circle cx="9" cy="21" r="1"></circle>
                                                        <circle cx="20" cy="21" r="1"></circle>
                                                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                                    </svg>
                                                    <span>{{__('web.add_to_cart')}}</span>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <!-- Related Products Grid End -->
                @endif
            </div>
        </section>

        <!-- Get a Quote Section -->
        <section id="get-quote-section" class="get-quote-section bg-theme pad-none pad-tb-md-none relative o-visible index-1">
            <div class="container">
                <div class="pad-top-35 pad-bottom-30 pe-2 pe-lg-0 ps-lg-0 ps-2">
                    <div class="row">
                        <div class="col-md-12">
                            <h3 class="get-quote text-center text-uppercase">{{__('web.get_quote')}}
                                <a class="btn-link" href="{{route('web.contact')}}">
                                    {{__('web.contact')}}
                                </a>
                            </h3>
                        </div>
                    </div>
                    <div class="move-top page-scroll">
                        <a href="#page" aria-label="{{ __('web.back_to_top') }}">
                            <i class="bi bi-arrow-up" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>
        <!-- Get a Quote Section End -->
    </div>
</div>
@endsection
