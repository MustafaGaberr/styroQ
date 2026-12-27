@extends('web.layouts.app')
@section('meta_description', __('web.meta_description_shop'))
@section('use_revslider', '1')
@section('seo_pagination_links')
@if($products->previousPageUrl())
<link rel="prev" href="{{ \App\Support\StorefrontSeo::toProductionUrl($products->previousPageUrl()) }}">
@endif
@if($products->nextPageUrl())
<link rel="next" href="{{ \App\Support\StorefrontSeo::toProductionUrl($products->nextPageUrl()) }}">
@endif
@endsection
@section('structured_data')
<script type="application/ld+json">
{!! json_encode(\App\Support\StorefrontSeo::breadcrumbSchema([
    ['name' => __('web.home'), 'url' => route('web.home')],
    ['name' => __('web.shop'), 'url' => route('web.shop')],
]), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
</script>
@endsection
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
@section('css')
    <!--Title-->
    @section('title', config('app.name').' | '.__('web.shop').($products->currentPage() > 1 ? ' - '.$products->currentPage() : ''))
    <link rel="stylesheet" href="{{asset('web_assets/css/phase04-shop.css?v=03')}}" />

    <style>
        .slier-bg-ly {
            height: 500px;
        }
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/axios/1.7.8/axios.min.js"
        integrity="sha512-v8+bPcpk4Sj7CKB11+gK/FnsbgQ15jTwZamnBf/xDmiQDcgOIYufBo6Acu1y30vrk8gg5su4x0CG3zfPaq5Fcg=="
        crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script>
        function addToCart(id) {
            console.log(id);
            axios.post("{{route('web.cart.store')}}", {
                "_token": "{{ csrf_token() }}",
                "product_id": id
            }, {
                headers: {
                    'X-CSRF-TOKEN': "{{ csrf_token() }}",
                    'Accept': 'application/json'
                }
            }).then(function ({ data }) {
                if (data.status == true) {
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
                if (error.response && error.response.status == 401) {
                    window.location.href = "{{route('web.login.show')}}";
                }
            })
        }

        (function () {
            function initCustomSelect(wrap) {
                var select = wrap.querySelector('select');
                if (!select || wrap.dataset.enhanced === 'true') {
                    return;
                }
                wrap.dataset.enhanced = 'true';
                wrap.classList.add('sq-select-enhanced');

                var options = Array.prototype.slice.call(select.options);
                if (!options.length) {
                    return;
                }

                var labelId = select.id ? select.id + 'Label' : '';
                var menuId = (select.id || 'sqSelect') + 'Listbox';
                var trigger = document.createElement('button');
                trigger.type = 'button';
                trigger.className = 'sq-select-trigger';
                trigger.setAttribute('role', 'combobox');
                trigger.setAttribute('aria-haspopup', 'listbox');
                trigger.setAttribute('aria-expanded', 'false');
                trigger.setAttribute('aria-controls', menuId);
                if (labelId && document.getElementById(labelId)) {
                    trigger.setAttribute('aria-labelledby', labelId + ' ' + menuId + 'Value');
                } else if (select.getAttribute('aria-label')) {
                    trigger.setAttribute('aria-label', select.getAttribute('aria-label'));
                }

                var triggerText = document.createElement('span');
                triggerText.className = 'sq-select-trigger-label';
                triggerText.id = menuId + 'Value';

                var chevron = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                chevron.setAttribute('class', 'sq-select-chevron');
                chevron.setAttribute('viewBox', '0 0 24 24');
                chevron.setAttribute('fill', 'none');
                chevron.setAttribute('stroke', 'currentColor');
                chevron.setAttribute('stroke-width', '2.25');
                chevron.setAttribute('stroke-linecap', 'round');
                chevron.setAttribute('stroke-linejoin', 'round');
                chevron.setAttribute('aria-hidden', 'true');
                var poly = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
                poly.setAttribute('points', '6 9 12 15 18 9');
                chevron.appendChild(poly);

                trigger.appendChild(triggerText);
                trigger.appendChild(chevron);

                var menu = document.createElement('ul');
                menu.className = 'sq-select-menu';
                menu.id = menuId;
                menu.setAttribute('role', 'listbox');
                if (labelId && document.getElementById(labelId)) {
                    menu.setAttribute('aria-labelledby', labelId);
                } else if (select.getAttribute('aria-label')) {
                    menu.setAttribute('aria-label', select.getAttribute('aria-label'));
                }
                menu.hidden = true;

                var optionEls = options.map(function (opt, idx) {
                    var li = document.createElement('li');
                    li.className = 'sq-select-option';
                    li.id = menuId + '-opt-' + idx;
                    li.setAttribute('role', 'option');
                    li.setAttribute('data-value', opt.value);
                    li.setAttribute('aria-selected', opt.selected ? 'true' : 'false');

                    var span = document.createElement('span');
                    span.className = 'sq-select-option-label';
                    span.textContent = opt.textContent.trim();

                    var check = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    check.setAttribute('class', 'sq-select-check');
                    check.setAttribute('viewBox', '0 0 24 24');
                    check.setAttribute('fill', 'none');
                    check.setAttribute('stroke', 'currentColor');
                    check.setAttribute('stroke-width', '2.5');
                    check.setAttribute('stroke-linecap', 'round');
                    check.setAttribute('stroke-linejoin', 'round');
                    check.setAttribute('aria-hidden', 'true');
                    var checkPoly = document.createElementNS('http://www.w3.org/2000/svg', 'polyline');
                    checkPoly.setAttribute('points', '20 6 9 17 4 12');
                    check.appendChild(checkPoly);

                    li.appendChild(span);
                    li.appendChild(check);
                    menu.appendChild(li);

                    li.addEventListener('click', function () {
                        selectIndex(idx, true);
                    });
                    li.addEventListener('mouseenter', function () {
                        setActiveIndex(idx);
                    });
                    return li;
                });

                var activeIndex = Math.max(0, select.selectedIndex);
                var isOpen = false;
                var typeBuffer = '';
                var typeTimer = null;

                function syncFromSelect() {
                    var selIdx = Math.max(0, select.selectedIndex);
                    triggerText.textContent = options[selIdx] ? options[selIdx].textContent.trim() : '';
                    optionEls.forEach(function (el, i) {
                        el.setAttribute('aria-selected', i === selIdx ? 'true' : 'false');
                    });
                }

                function setActiveIndex(idx) {
                    if (idx < 0 || idx >= optionEls.length) {
                        return;
                    }
                    activeIndex = idx;
                    optionEls.forEach(function (el, i) {
                        el.classList.toggle('is-active', i === idx);
                    });
                    trigger.setAttribute('aria-activedescendant', optionEls[idx].id);
                    if (typeof optionEls[idx].scrollIntoView === 'function') {
                        optionEls[idx].scrollIntoView({ block: 'nearest' });
                    }
                }

                function openMenu() {
                    if (isOpen) {
                        return;
                    }
                    isOpen = true;
                    menu.hidden = false;
                    trigger.setAttribute('aria-expanded', 'true');
                    setActiveIndex(Math.max(0, select.selectedIndex));
                }

                function closeMenu(returnFocus) {
                    if (!isOpen) {
                        return;
                    }
                    isOpen = false;
                    menu.hidden = true;
                    trigger.setAttribute('aria-expanded', 'false');
                    trigger.removeAttribute('aria-activedescendant');
                    optionEls.forEach(function (el) {
                        el.classList.remove('is-active');
                    });
                    if (returnFocus) {
                        trigger.focus();
                    }
                }

                function selectIndex(idx, shouldClose) {
                    if (idx < 0 || idx >= options.length) {
                        return;
                    }
                    var changed = select.selectedIndex !== idx;
                    select.selectedIndex = idx;
                    syncFromSelect();
                    if (changed) {
                        select.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    if (shouldClose) {
                        closeMenu(true);
                    }
                }

                function handleTypeahead(char) {
                    clearTimeout(typeTimer);
                    typeBuffer += char.toLowerCase();
                    typeTimer = setTimeout(function () {
                        typeBuffer = '';
                    }, 500);
                    var match = options.findIndex(function (opt) {
                        return opt.textContent.trim().toLowerCase().indexOf(typeBuffer) === 0;
                    });
                    if (match >= 0) {
                        if (!isOpen) {
                            openMenu();
                        }
                        setActiveIndex(match);
                    }
                }

                trigger.addEventListener('click', function () {
                    if (isOpen) {
                        closeMenu(false);
                    } else {
                        openMenu();
                    }
                });

                trigger.addEventListener('keydown', function (e) {
                    switch (e.key) {
                        case 'ArrowDown':
                            e.preventDefault();
                            if (!isOpen) {
                                openMenu();
                            } else {
                                setActiveIndex(Math.min(optionEls.length - 1, activeIndex + 1));
                            }
                            break;
                        case 'ArrowUp':
                            e.preventDefault();
                            if (!isOpen) {
                                openMenu();
                            } else {
                                setActiveIndex(Math.max(0, activeIndex - 1));
                            }
                            break;
                        case 'Home':
                            if (isOpen) {
                                e.preventDefault();
                                setActiveIndex(0);
                            }
                            break;
                        case 'End':
                            if (isOpen) {
                                e.preventDefault();
                                setActiveIndex(optionEls.length - 1);
                            }
                            break;
                        case 'Enter':
                        case ' ':
                            e.preventDefault();
                            if (isOpen) {
                                selectIndex(activeIndex, true);
                            } else {
                                openMenu();
                            }
                            break;
                        case 'Escape':
                            if (isOpen) {
                                e.preventDefault();
                                closeMenu(true);
                            }
                            break;
                        case 'Tab':
                            if (isOpen) {
                                closeMenu(false);
                            }
                            break;
                        default:
                            if (e.key.length === 1 && !e.ctrlKey && !e.metaKey && !e.altKey) {
                                handleTypeahead(e.key);
                            }
                            break;
                    }
                });

                document.addEventListener('click', function (e) {
                    if (isOpen && !wrap.contains(e.target)) {
                        closeMenu(false);
                    }
                });

                if (select.id) {
                    var assocLabel = document.querySelector('label[for="' + select.id + '"]');
                    if (assocLabel) {
                        assocLabel.addEventListener('click', function (e) {
                            e.preventDefault();
                            trigger.focus();
                        });
                    }
                }

                select.tabIndex = -1;
                select.setAttribute('aria-hidden', 'true');
                wrap.appendChild(trigger);
                wrap.appendChild(menu);
                syncFromSelect();
            }

            document.addEventListener('DOMContentLoaded', function () {
                document.querySelectorAll('[data-sq-custom-select]').forEach(initCustomSelect);
            });
        })();
    </script>
@endsection
@section('content')
    <!-- page-header -->

    <rs-module-wrap id="rev_slider_2_1_wrapper" data-alias="home-3" data-source="gallery" style="visibility:hidden;background:transparent;padding:0;margin:0px auto;margin-top:0;margin-bottom:0;">
            <rs-module id="rev_slider_2_1" style="" data-version="6.6.7">
                <rs-slides style="overflow: hidden; position: absolute;">
                    
                    @foreach($slides as $key => $slide)
                    <rs-slide style="position: absolute;" data-key="rs-{{$key + 1}}" data-title="Slide" data-duration="8970" data-anim="ms:600;r:0;" data-in="o:0;" data-out="a:false;">
                        <img src="{{'https://styroq.com/storages/'.$slide}}" alt="{{ __('web.shop') }}" class="rev-slidebg tp-rs-img{{ $key === 0 ? '' : ' rs-lazyload' }}" @if($key === 0) fetchpriority="high" decoding="async" @else data-lazyload="{{'https://styroq.com/storages/'.$slide}}" @endif width="1920" height="740" data-no-retina>
                    </rs-slide>
                    @endforeach
                   
                  
                </rs-slides>
            </rs-module>
        </rs-module-wrap>
    
   <!-- <div class="page-title-wrap typo-white slier-bg-ly">
        <div class="page-title-wrap-inner section-bg-img" style="height: 100%;"
            data-bg="{{asset('web_assets/images/bg/page-title-bg.jpg')}}">
            <span class="black-overlay"></span>
            <div class="container" style="position: relative;top: 40%;">
                <div class="row text-center">
                    <div class="col-md-12">
                        <div class="page-title-inner">
                            <div id="breadcrumb" class="breadcrumb mb-1 mb-lg-2">
                                <a href="{{route('web.home')}}" class="theme-color">{{__('web.home')}}</a>
                                <span class="current">{{__('web.shop')}}</span>
                            </div>
                            <h1 class="page-title mb-0">{{$data['shop_title']}}</h1>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>-->
    <!-- page-header -->
    <!-- Page Content -->
    <div class="content-wrapper pad-none shop-page sq-shop-page">
        <div class="content-inner">
            <!-- Shop Section -->
            <section id="shop-section" class="shop-section pad-bottom-65">
                <div class="container shop" dir="{{__('web.dir')}}">
                    <form action="{{route('web.shop')}}" method="GET" class="row g-3 align-items-end filter-box sq-shop-filter-box"
                        dir="{{__('web.dir')}}">
                        <div class="col-12 col-md-4">
                            <label for="srtSelect" class="sq-shop-label">{{__('web.product_name')}} :</label>
                            <input type="text" id="srtSelect" name="s" value="{{request('s')}}" placeholder="{{__('web.search')}}"
                                class="form-control sq-shop-input">
                        </div>
                        <div class="col-12 col-md-4">
                            <label id="catSelectLabel" for="catSelect" class="sq-shop-label">{{__('web.category')}} :</label>
                            <div class="sq-select-wrap" data-sq-custom-select>
                                <select id="catSelect" name="cat" class="form-control sq-shop-select" aria-label="{{__('web.category')}}">
                                    <option value="" {{request('cat') ? '' : 'selected'}}>{{__('web.all_categories')}}</option>
                                    @foreach ($shop_categories as $category)
                                        <option value="{{$category->id}}" {{request('cat') == $category->id ? 'selected' : ''}}>
                                            {{$category->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="col-6 col-md-2">
                            <input type="submit" value="{{__('web.filter')}}" class="btn btn-default sq-shop-btn-filter">
                        </div>
                        <div class="col-6 col-md-2">
                            <input type="button" onclick="window.location.href='{{route('web.shop')}}'"
                                value="{{__('web.clear')}}"
                                class="btn btn-warning sq-shop-btn-clear">
                        </div>
                        <div class="col-12">
                            <div class="results sq-shop-results">{{__('web.showing_results', ['from' => $products->firstItem() ?? 0, 'to' => $products->lastItem() ?? 0, 'total' => $products->total()])}}</div>
                        </div>
                    </form>
                    <div class="row g-4 sq-shop-grid" dir="{{__('web.dir')}}">
                        <div class="col-12">
                            <h1 class="visually-hidden">{{ __('web.shop') }}</h1>
                        </div>
                        @forelse ($products as $product)
                            <div class="col-12 col-sm-6 col-md-4 col-lg-3 d-flex">
                                <div class="product-item sq-product-card">
                                    <div class="product-img sq-product-media">
                                        @if ($product->discount > 0)
                                            <span class="offer bg-danger sq-offer-badge">{{__('web.offer')}}</span>
                                        @endif
                                        <a href="{{route('web.shop.show', $product->id)}}" class="sq-product-media-link">
                                            <img src="{{asset((env('STORAGE_PATH') ?: 'storages') . '/images/shop/' . $product->image)}}" alt="{{$product->name}}" width="300" height="225" @if($loop->index < 4) decoding="async" @else loading="lazy" decoding="async" @endif />
                                        </a>
                                    </div>
                                    <div class="product-details sq-product-body">
                                        <a href="{{route('web.shop.show', $product->id)}}" class="sq-product-title-link">
                                            <h2 class="sq-product-title">{{$product->name}}</h2>
                                        </a>
                                        <h3 class="sq-product-price">
                                            @if ($product->discount > 0)
                                                <span class="text-danger text-decoration-line-through sq-price-original">{{__('web.currency')}} {{$product->price}}</span>
                                                <span class="sq-price-current">{{__('web.currency')}} {{$product->final_price}}</span>
                                            @else
                                                <span class="sq-price-current">{{__('web.currency')}} {{$product->price}}</span>
                                            @endif
                                        </h3>
                                        <div class="add-to-cart sq-product-actions">
                                            <a href="javascript:void(0);" onclick="addToCart({{$product->id}})"
                                                class="btn btn-default styroq-add-to-cart-btn">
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
                        @empty
                            <div class="col-12">
                                <div class="sq-shop-empty">
                                    <div class="sq-shop-empty-icon" aria-hidden="true">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" focusable="false">
                                            <circle cx="11" cy="11" r="8"></circle>
                                            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                                        </svg>
                                    </div>
                                    <p class="sq-shop-empty-text">{{__('web.showing_results', ['from' => 0, 'to' => 0, 'total' => 0])}}</p>
                                    <input type="button" onclick="window.location.href='{{route('web.shop')}}'"
                                        value="{{__('web.clear')}}"
                                        class="btn btn-warning sq-shop-btn-clear">
                                </div>
                            </div>
                        @endforelse
                    </div>
                    <x-pagination :paginator="$products" />

                </div>
            </section>
            <!-- Shop Section End -->
            <!-- Get a Quote Section -->
            <section id="get-quote-section"
                class="get-quote-section bg-theme pad-none pad-tb-md-none relative o-visible index-1">
                <div class="container">
                    <div class="pad-top-35 pad-bottom-30 pe-2 pe-lg-0 ps-lg-0 ps-2">
                        <!-- Row -->
                        <div class="row">
                            <!-- Col -->
                            <div class="col-md-12">
                                <h3 class="get-quote text-center text-uppercase">{{__('web.get_quote')}}
                                    <a class="btn-link" href="{{route('web.contact')}}">
                                        {{__('web.contact')}}
                                    </a>
                                </h3>
                            </div>
                            <!-- Col -->
                        </div>
                        <!-- Row -->
                        <div class="move-top page-scroll">
                            <a href="#page" aria-label="{{ __('web.back_to_top') }}">
                                <i class="bi bi-arrow-up" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <!-- Container -->
            </section>
            <!-- Get a Quote Section End -->
        </div>
    </div>
@endsection