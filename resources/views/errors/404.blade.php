@extends('web.layouts.app')

@section('css')
@endsection
@section('js')
@endsection

@section('content')
<div class="no-bottom no-top" id="icons-etline.html">
    <section id="section-hero" class="v-center" aria-label="section" data-bgimage='url({{asset('web_assets/images/background/dark-1.jpg')}}) top #101224'>
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-10 offset-lg-1 text-center">
                    <div class="spacer-single"></div>
                    <h1 class="very-big wow fadeInUp"><span class="id-color">Sorry!</span> This  <span class="id-color"> Bage</span> Not <span class="id-color">Found</span> 
                        <span class="clearfix d-lg-none d-block"></span>
                        <span class="typed-strings">
                            <p>404</p>
                            <p>Not Found</p>
                            <p>Sorry!</p>
                        </span>
                        <span class="typed"></span>
                    </h1>
                </div>
                <div class="col-lg-6 offset-lg-3 text-center">
                    <p class="wow fadeInUp" data-wow-delay=".2s">High performance secured hosting for your website. Don't lose anymore clients for the slowest speed of your hosting service. Get hosting package now!</p>
                </div>
                <div class="col-lg-8 offset-lg-2 text-center">
                    <form action='#' class="row wow fadeInUp" data-wow-delay=".4s" id='form_sb' method="post" name="form_sb">
                        <div class="col">
                            <div class="spacer-10"></div>
                            <input class="form-control" id='domain_name' name='domain_name' placeholder="enter domain name" type='text'> <a id="btn-submit" href="javascript:;" onclick="document.getElementById('form_sb').submit();"><i class="arrow_right"></i></a>
                            <div class="clearfix"></div>
                            <div class="spacer-10"></div>
                            <div class="domain-ext pos-left">
                                <div class="ext wow flipInY" data-wow-delay="1.1s">
                                    <h4 class="id-color">.com</h4>
                                    $4.99/year
                                </div>
                                <div class="ext wow flipInY" data-wow-delay="1.2s">
                                    <h4 class="id-color">.net</h4>
                                    $3.99/year
                                </div>
                                <div class="ext wow flipInY" data-wow-delay="1.3s">
                                    <h4 class="id-color">.co</h4>
                                    $2.99/year
                                </div>
                                <div class="ext wow flipInY" data-wow-delay="1.4s">
                                    <h4 class="id-color">.info</h4>
                                    $3.90/year
                                </div>
                                <div class="ext wow flipInY" data-wow-delay="1.5s">
                                    <h4 class="id-color">.biz</h4>
                                    $5.99/year
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                
            </div>
        </div>
    </section>
</div>
{{-- <div class="page-content bg-white">
    <div class="content-inner overflow-hidden pt-4 error-page" id="app-banner" style="background-image:url('{{asset('assets')}}/images/background/bg1.jpg'); background-repeat:no-repeat;    background-size: cover;">
        <div class="container">
            <div class="inner-content text-center">
                <h1 class="error-head">404</h1>
                <h3 class="error-para">Opps! Page not Found</h3>
                <p>Sorry. The page you are looking for is not  found</p>
                <a href="{{ route('home')}}" class="btn btn-md btn-primary btn-hover-1"><span>Back to Home</span></a>
            </div>
        </div>
    </div>
</div> --}}
@endsection