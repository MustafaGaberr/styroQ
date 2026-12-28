<footer id="footer" class="footer footer-1 footer-bg-img" dir="{{ __('web.dir') }}">
    <!--Footer Widgets Columns Posibilities 4-->
    <div class="footer-widgets">
        <div class="footer-middle-wrap full-dark">				
            <div class="container">
                <div class="row">
                    <div class="col-lg-3 col-md-6 widget text-widget">
                        <div class="widget-title">
                            <!-- Title -->
                            <h3 class="title typo-white">@lang('web.contact')</h3>
                        </div>						
                        <!-- Text -->
                       
                        <nav>
                            <ul class="contact-info">
                                <!-- List Items -->
                                <li>
                                    <i aria-hidden="true" class="ti-location-pin theme-color"></i> 
                                    <span> {{$data['address']}}</span>
                                </li>
                                <li>
                                    <i aria-hidden="true" class="ti-location-pin theme-color"></i> 
                                    <span> {{$data['address2']}}</span>
                                </li>
                                <li>
                                    <i aria-hidden="true" class="ti-email theme-color"></i> <a href="mailto:{{$data['email']}}">{{$data['email']}}</a>
                                </li>
                                <li>
                                    <i aria-hidden="true" class="ti-headphone theme-color"></i> <a href="tel:{{$data['hotline']}}" dir="ltr">{{$data['hotline']}}</a>
                                </li>									
                            </ul>
                        </nav>
                    </div>
                    <!-- Col -->
                    <div class="col-lg-3 col-md-6 widget text-widget">
                        <div class="widget-title">
                            <!-- Title -->
                            <h3 class="title typo-white">@lang('web.categories')</h3>
                        </div>
                        <!-- Text -->
                        <div class="menu-quick-links">
                            <ul class="menu">
                                @foreach ($categories as $category)
                                <li class="menu-item"><a href="{{route('web.category', $category->slug)}}">{{app()->getLocale()=='ar'?$category->name_ar:$category->name_en}}</a></li>
                                @endforeach
                                									
                            </ul>
                        </div>                           
                    </div>
                    <!-- Col -->
                    <div class="col-lg-3 col-md-6 widget recent-posts">
                        <div class="widget-title">
                            <!-- Title -->
                            <h3 class="title typo-white">@lang('web.opening_hours')</h3>
                        </div>
                        <nav>
                            <ul class="contact-info">
                                <!-- List Items --> 
                                <li class="mb-0">
                                   <span class="footer-hours-branch">@lang('web.Sabhan_Factory')</span>
                                </li>
                                <li class="mb-0">
                                    <i aria-hidden="true" class="ti-time theme-color"></i> <span> @lang('web.Saturday_to_Wednesday_8_AM__5_PM') </span>
                                </li>
                                <li class="mb-0">
                                    <i aria-hidden="true" class="ti-time theme-color"></i> <span> @lang('web.Thursday_8_AM__3_PM') </span>
                                </li>
                                <li class="mb-0">
                                   <span class="footer-hours-branch">@lang('web.Shuwaikh_Factory')</span>
                                </li>
                                <li class="mb-0">
                                    <i aria-hidden="true" class="ti-time theme-color"></i> <span> @lang('web.Saturday_to_Thursday_8_AM__5_PM') </span>
                                </li>
                                
                            </ul>
                        </nav>							
                        
                    </div>
                    <!-- Col -->
                    <div class="col-lg-3 col-md-6 widget contact-info-widget">
                        <div class="widget-title">
                            <!-- Title -->
                            <h3 class="title typo-white">@lang('web.social_media')</h3>
                        </div>
                        <h4 class="margin-bottom-10 typo-white">@lang('web.follow_us')</h4>
                        <div class="social-icons mb-3">
                            <a href="{{$data['facebook']}}" class="social-fb" aria-label="Facebook"><span class="ti-facebook" aria-hidden="true"></span></a>
                            <a href="{{$data['instagram']}}" class="social-instagram" aria-label="Instagram"><span class="ti-instagram" aria-hidden="true"></span></a>
                            <a href="{{$data['youtube']}}" class="social-youtube" aria-label="YouTube"><span class="ti-youtube" aria-hidden="true"></span></a>
                            <a href="{{$data['linkedin']}}" class="social-fb" aria-label="LinkedIn"><span class="ti-linkedin" aria-hidden="true"></span></a>
                        </div> 
                        
                    </div>
                    <!-- Col -->
                </div>
            </div>
        </div>
    </div>
    <!--Footer Copyright Columns Posibilities 4-->
    <div class="footer-copyright">
        <div class="footer-bottom-wrap pad-tb-20 typo-white">
            <div class="container">
                <div class="row">
                    <div class="col-md-12">
                        <ul class="footer-bottom-items text-center">
                            <li class="nav-item">
                                <div class="nav-item-inner">
                                    @php
                                        $currentYear = (string) now()->year;
                                        $rawCopyright = trim((string) ($data['copyright'] ?? ''));
                                        if ($rawCopyright === '') {
                                            $footerCopyright = __('web.copyright', ['year' => $currentYear]);
                                        } elseif (preg_match('/\b20\d{2}\b/', $rawCopyright)) {
                                            $footerCopyright = preg_replace('/\b20\d{2}\b/', $currentYear, $rawCopyright, 1);
                                        } else {
                                            $footerCopyright = $rawCopyright;
                                        }
                                    @endphp
                                    {{ $footerCopyright }}
                                </div>
                            </li>
                        </ul>
                        {{-- <ul class="footer-bottom-items footer-menu pull-right">
                            <li class="nav-item">               
                                <a href="#">Terms of Use</a>
                            </li>
                            <li class="nav-item">               
                                <a href="#">Privacy Policy</a>
                            </li>
                        </ul> --}}
                    </div>
                </div>
            </div>
        </div>
    </div>
</footer>