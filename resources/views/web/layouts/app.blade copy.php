<!DOCTYPE html>
<html lang="en">

<head>
    <title>Hostco - Modern Web Hosting & WHMCS Template</title>
    <link rel="icon" href="{{asset('web_assets/images/icon.png')}}" type="image/gif" sizes="16x16">
    <meta content="text/html;charset=utf-8" http-equiv="Content-Type">
    <meta content="width=device-width, initial-scale=1.0" name="viewport" >
    <meta content="Hostco - Modern Web Hosting & WHMCS Template" name="description" >
    <meta content="" name="keywords" >
    <meta content="" name="author" >
    <!-- CSS Files ================================================== -->
    <link href="{{asset('web_assets/css/bootstrap-rtl.min.css')}}" rel="stylesheet" type="text/css" id="bootstrap">
    <link href="{{asset('web_assets/css/mdb.min.css')}}" rel="stylesheet" type="text/css" id="mdb" >
    <link href="{{asset('web_assets/css/plugins.css')}}" rel="stylesheet" type="text/css" >
    <link href="{{asset('web_assets/css/style.css')}}" rel="stylesheet" type="text/css" >
    <link href="{{asset('web_assets/css/coloring.css')}}" rel="stylesheet" type="text/css" >
    <!-- color scheme -->
    <link id="colors" href="{{asset('web_assets/css/colors/scheme-07.css')}}" rel="stylesheet" type="text/css" >
    
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @yield('css')
</head>

<body class="dark-scheme">
    <div id="wrapper">
        
        <!-- page preloader begin -->
        <div id="de-loader"></div>
        <!-- page preloader close -->
        
        <!-- header begin -->
        @include('web.layouts.header')
        <!-- header close -->
        
        <!-- content begin -->
        @yield('content')
        <!-- content close -->
        
        <a href="#" id="back-to-top"></a>
        
        <!-- footer begin -->
        @include('web.layouts.footer')
        <!-- footer close -->
        
    </div>
    
    <!-- Javascript Files ================================================== -->
    <script src="{{asset('web_assets/js/plugins.js')}}"></script>
    <script src="{{asset('web_assets/js/designesia.js')}}"></script>
    @yield('js')
    <script>
        jQuery(document).ready(function() {
            $(function() {
                // jquery typed plugin
                $(".typed").typed({
                    stringsElement: $('.typed-strings'),
                    typeSpeed: 100,
                    backDelay: 500,
                    loop: true,
                    contentType: 'html', // or text
                    // defaults to false for infinite loop
                    loopCount: false,
                    callback: function() { null; },
                    resetCallback: function() { newTyped(); }
                });
            });
        });
    </script>
    
</body>
</html>