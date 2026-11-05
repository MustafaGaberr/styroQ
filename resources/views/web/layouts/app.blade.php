<!doctype html>
<html class="no-js" lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="content-type" content="text/html;charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="{{asset('web_assets/images/favicon.png')}}" rel="icon">
    <!-- CSS -->
    <!-- Bootstrap -->
    <link rel="stylesheet" href="{{asset('web_assets/css/bootstrap.min.css')}}">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{asset('web_assets/css/font-awesome.min.css')}}">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="{{asset('web_assets/css/bootstrap-icons.css')}}">
    <!-- Simple Line Icons -->
    <link rel="stylesheet" href="{{asset('web_assets/css/simple-line-icons.min.css')}}">
    <!-- Themify Icons -->
    <link rel="stylesheet" href="{{asset('web_assets/css/themify-icons.css')}}">
    <!-- Revolution Slider -->
    <link rel="stylesheet" type="text/css" href="{{asset('web_assets/rs-plugin/fonts/pe-icon-7-stroke/css/pe-icon-7-stroke.css')}}">
    <!-- REVOLUTION STYLE SHEETS -->
    <link rel="stylesheet" type="text/css" href="{{asset('web_assets/rs-plugin/css/settings.css')}}">
    <link rel="stylesheet" type="text/css" href="{{asset('web_assets/rs-plugin/css/home-3/rs6.css')}}">
    <!-- Owl Slider -->
    <link rel="stylesheet" href="{{asset('web_assets/css/owl.carousel.min.css')}}">
    <link rel="stylesheet" href="{{asset('web_assets/css/owl.theme.default.min.css')}}">
    <!-- Magnific Popup -->
    <link rel="stylesheet" href="{{asset('web_assets/css/magnific-popup.css')}}">	
    <!-- Color Panel -->
    <link href="{{asset('web_assets/css/color_panel.css')}}" rel="stylesheet" type="text/css" /> 
    <!-- Color Panel -->
    <link href="{{asset('web_assets/css/color_panel.css')}}" rel="stylesheet" type="text/css" /> 
    <link rel="stylesheet" href="{{asset('web_assets/css/color-schemes/red.css')}}" id="changeable-colors"> 
    <!-- Main Style -->
    <link rel="stylesheet" href="{{asset('web_assets/css/style.css?v=02')}}" class="main-style">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200..1000&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('')}}assets/fontawesome/css/all.css">
    <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">

    <style>
        #rev_slider_2_1_wrapper .hesperiden.tparrows{
            cursor:pointer;
            background:rgba(0,0,0,0.5);
            width:40px;height:40px;
            position:absolute;
            display:block;
            z-index:1000; border-radius:50%
        }
        #rev_slider_2_1_wrapper .hesperiden.tparrows.rs-touchhover{
            background:#000000
        }
        #rev_slider_2_1_wrapper .hesperiden.tparrows:before{
            font-family:'revicons';
            font-size:20px;
            color:#ffffff;
            display:block;
            line-height:40px;
            text-align:center
        }
        #rev_slider_2_1_wrapper .hesperiden.tparrows.tp-leftarrow:before{
            content:'\e82c'; margin-left:-3px
        }
        #rev_slider_2_1_wrapper .hesperiden.tparrows.tp-rightarrow:before{
            content:'\e82d';
            margin-right:-3px
        }
        .nav-item-inner{
            font-family: "Cairo", sans-serif !important;
            font-optical-sizing: auto!important;
            /* font-weight: 200; */
            font-style: normal!important;
            font-variation-settings:"slnt" 0;
        }
    </style>
    @yield('css')
    
    @if (__('web.lang')=='ar')
    <style>
        a,p,h1,h2,h3,h4,h5,h6,u,label,input{
            font-family: "Cairo", sans-serif !important;
            font-optical-sizing: auto!important;
            /* font-weight: 200; */
            font-style: normal!important;
            font-weight: 700;
            font-variation-settings:"slnt" 0;
        }
        
    </style>
    @endif
    <style>
        .sticky-icon  {
	z-index:1;
	position:fixed;
	bottom: 5%;
	right:0%;
	width:220px;
	display:flex;
	flex-direction:column;}  
.sticky-icon a  {
	transform:translate(160px,0px);
	border-radius:50px 0px 0px 50px;
	text-align:left;
	margin:2px;
	text-decoration:none;
	text-transform:uppercase;
	padding:10px;
	font-size:22px;
	font-family:'Oswald', sans-serif;
	transition:all 0.8s;}
.sticky-icon a:hover  {
	color:#FFF;
	transform:translate(0px,0px);}	
.sticky-icon a:hover i  {
	transform:rotate(360deg);}
/*.search_icon a:hover i  {
	transform:rotate(360deg);}*/
.whatsapp  {
	background-color:#4ac95a;
	color:#FFF;
}
.gmail  {
	background-color:#f1464c;
	color:#FFF;}
.sticky-icon a i.fa-whatsapp  {
	color:#4ac95a;
	background-color:#FFF;
}
.sticky-icon a i.fa-envelope  {
	color:#f1464c;
	background-color:#FFF;
}
	
.Youtube  {
	background-color:#fa0910;
	color:#FFF;}
	

	
.Instagram  {
	background-color:#FD1D1D;
	color:#FFF;}
	
.Google  {
	background-color:#d34836;
	color:#FFF;}						
.sticky-icon a i {
	background-color:#FFF;
	height:40px;
	width:40px;
	color:#000;
	text-align:center;
	line-height:40px;
	border-radius:50%;
	margin-right:20px;
	transition:all 0.5s;}
.sticky-icon a i.fa-facebook-f  {
	background-color:#FFF;
	color:#2C80D3;}
	
.sticky-icon a i.fa-google-plus-g  {
	background-color:#FFF;
	color:#d34836;}
	
.sticky-icon a i.fa-instagram  {
	background-color:#FFF;
	color:#FD1D1D;}
	
.sticky-icon a i.fa-youtube  {
	background-color:#FFF;
	color:#fa0910;}
	
.sticky-icon a i.fa-gmail  {
	background-color:#FFF;
	color:#53c5ff;}
.fas fa-shopping-cart  {
	background-color:#FFF;}	
#myBtn {
	height:50px;
  display: none;
  position: fixed;
  bottom: 20px;
  right: 30px;
  z-index: 99;
  text-align:center;
  padding:10px;
  text-align:center;
	line-height:40px;
  border: none;
  outline: none;
  background-color: #1e88e5;
  color: white;
  cursor: pointer;
  border-radius: 50%;
}
.fa-arrow-circle-up  {
	font-size:30px;}

#myBtn:hover {
  background-color: #555;
}			
    </style>
</head>
<!--Body Start-->
<body data-res-from="1025" class="dark-type">
    <div id="page">
        <!--Page Loader-->
        <div class="page-loader"></div>
        <!--Zmm Wrapper-->
        <div class="zmm-wrapper bg-dark">
            <a href="#" class="zmm-close close"></a>
            <div class="zmm-inner bg-dark typo-dark">
                <div class="text-center mobile-logo-part margin-bottom-30">
                    <a href="{{route('web.home')}}" class="img-before"><img src="{{asset('web_assets/images/logo-light-2.png')}}" class="img-fluid changeable-dark" width="115" height="50" alt="Logo"></a>
                </div>
                <div class="zmm-main-nav">
                </div>            
            </div>
        </div>
        <!-- Main wrapper-->
        <div class="page-wrapper">
            <div class="page-wrapper-inner">
                @include('web.layouts.header')
                <!-- header -->			
                <!-- Page Content -->
                @yield('content')
            </div>
            <!-- .page-wrapper-inner -->
        </div>
        <!--page-wrapper-->
        
        <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.4.0/css/font-awesome.min.css"> 
        <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.1/css/all.css" integrity="sha384-50oBUHEmvpQ+1lW4y57PTFmhCaXp0ML5d60M1M7uH2+nqUivzIebhndOJK28anvf" crossorigin="anonymous">
        <!--Start Sticky Icon--> 
        <div class="sticky-icon">
            <a href="mailto:{{$data['email']}}" class="gmail"><i class="fa-thin fa-envelope"></i> </i> Gmail </a>   
            <a href="https://wa.me/{{$data['whatsapp']}}" class="whatsapp"><i class="fa-brands fa-whatsapp"></i> Whatsapp </a>
        </div>
        <!--End Sticky Icon-->
        
        <!-- Footer -->
        @include('web.layouts.footer')
        <!-- Footer -->
    </div>
    
    <!-- jQuery Lib -->
    <script src="{{asset('web_assets/js/jquery.min.js')}}"></script>
    <!-- Bootstrap Js -->
    <script src="{{asset('web_assets/js/bootstrap.bundle.min.js')}}"></script>
    <!-- Popper Js Support for Bootstrap -->
    <script src="{{asset('web_assets/js/popper.min.js')}}"></script>
    <!-- Easing Js -->
    <script src="{{asset('web_assets/js/jquery.easing.min.js')}}"></script>
    <!-- Carousel Js Code -->
    <script src="{{asset('web_assets/js/owl.carousel.min.js')}}"></script> 
    <!-- Paroller Js -->
    <script src="{{asset('web_assets/js/jquery.paroller.min.js')}}"></script>
    <!-- Isotope Js -->
    <script src="{{asset('web_assets/js/isotope.pkgd.min.js')}}"></script>
    <!-- Circle Progress Js -->
    <script src="{{asset('web_assets/js/jquery.circle.progress.min.js')}}"></script>
    <!-- Magnific Popup Js -->
    <script src="{{asset('web_assets/js/jquery.magnific-popup.min.js')}}"></script>
    <!-- Validator Js -->
    <script src="{{asset('web_assets/js/validator.min.js')}}"></script>
    <!-- Smart Resize Js -->
    <script src="{{asset('web_assets/js/smartresize.min.js')}}"></script>
    <!-- Appear Js -->
    <script src="{{asset('web_assets/js/jquery.appear.min.js')}}"></script>
    <!-- Twitter -->
    {{-- <script src="{{asset('web_assets/js/tweet/scripts.js')}}"></script>
    <script src="{{asset('web_assets/js/tweet/tweetie.min.js')}}"></script>	 --}}
    <!-- Theme Custom Js -->
    <script src="{{asset('web_assets/js/custom.js')}}"></script>	
    <!-- Color -->
    <script src="{{asset('web_assets/js/color-panel.js')}}"></script>
    <!-- REVOLUTION JS FILES -->
    <script src="{{asset('web_assets/rs-plugin/js/jquery.themepunch.tools.min.js')}}"></script>
    <script src="{{asset('web_assets/rs-plugin/js/jquery.themepunch.revolution.min.js')}}"></script>
    <!-- SLIDER REVOLUTION 5.0 EXTENSIONS  (Load Extensions only on Local File Systems !  The following part can be removed on Server for On Demand Loading) -->
    <script src="{{asset('web_assets/rs-plugin/js/home-3/rbtools.min.js')}}"></script>
    <script src="{{asset('web_assets/rs-plugin/js/home-3/rs6.min.js')}}"></script>
    <script src="{{asset('web_assets/rs-plugin/js/home-3/home-3.js')}}"></script>
    @yield('js')
    
</body>
<!-- Body End -->
<!-- Body End -->

</html>