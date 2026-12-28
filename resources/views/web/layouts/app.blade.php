<!doctype html>
<html class="no-js" lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="content-type" content="text/html;charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="{{asset('web_assets/images/favicon.png')}}" rel="icon">

    <title>@yield('title', config('app.name'))</title>
    
    <meta name="title" content="@yield('og_title', View::yieldContent('title'))">
    <meta name="description" content="@yield('meta_description', 'Al-Qatami Insulation Material Factory has become a trusted name in thermal insulation solutions. We specialize in the production of Expanded Polystyrene (EPS) and Polyurethane sandwich panels (PU), catering to diverse industries such as construction, packaging, and manufacturing. ')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    
    <meta property="og:title" content="@yield('og_title', View::yieldContent('title'))">
    <meta property="og:description" content="Al-Qatami Insulation Material Factory has become a trusted name in thermal insulation solutions. We specialize in the production of Expanded Polystyrene (EPS) and Polyurethane sandwich panels (PU), catering to diverse industries such as construction, packaging, and manufacturing.">
    
    <meta property="og:url" content="{{ url()->current() }}">
    @hasSection('og_image')
        <meta property="og:image" content="@yield('og_image')">
        <meta property="og:type" content="product">
    @else
        <meta property="og:image" content="https://www.styroq.com/storages/images/site/v6OTC2l8tk9ueiEStjmenBIJe05uxqqV53o4rBHB.png">
        <meta property="og:type" content="website">
    @endif
    
    <meta property="og:site_name" content="StyroQ">
    <meta property="og:locale" content="{{ app()->getLocale() }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="@yield('og_title', View::yieldContent('title'))">
    <meta property="og:locale:alternate" content="{{ app()->getLocale() }}">
    
    
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="@styroQ">
    <meta name="twitter:creator" content="@styroQ">
    <meta name="twitter:title" content="@yield('og_title', View::yieldContent('title'))">
    <meta name="twitter:description" content="Al-Qatami Insulation Material Factory has become a trusted name in thermal insulation solutions. We specialize in the production of Expanded Polystyrene (EPS) and Polyurethane sandwich panels (PU), catering to diverse industries such as construction, packaging, and manufacturing.">
    
    @hasSection('og_image')
        <meta property="twitter:image" content="@yield('og_image')">
    @else
        <meta name="twitter:image" content="https://www.styroq.com/storages/images/site/v6OTC2l8tk9ueiEStjmenBIJe05uxqqV53o4rBHB.png">
    @endif
    
   

    
    
    
    
   
   

    
    
    
    <meta name="keywords" content="@yield('meta_keywords', 'polystyrene manufacturer,expanded polystyrene / Expanded Polystyrene (EPS),extruded polystyrene / Extruded Polystyrene (XPS),polystyrene factory,polystyrene products,polystyrene insulation,Styrofoam supplier,styrofoam blocks / EPS styrofoam blocks,GCC / GCC region,Qatar,Saudi Arabia / KSA,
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
class A fire‑retardant products,quality and sustainability,EPS product innovation,excellent customer service
مصنع بوليسترين,
البوليسترين الموسع / بوليسترين موسع (EPS),
البوليسترين المخرج / بوليسترين مخرج (XPS),
مصنع بوليسترين,
منتجات البوليسترين,
عزل البوليسترين,
مورد ستيروفوم,
كتل ستيروفوم / كتل EPS ستيروفوم,
الخليج / منطقة الخليج,
قطر,
السعودية / المملكة العربية السعودية,
اكبر مصنع بوليسترين موسع في قطر,
رواد تصنيع البوليسترين في السعودية ومنطقة الخليج,
عزل EPS,
حشوة خفيفة EPS,
تغليف EPS,
قوالب EPS,
الواح بوليسترين XPS,
الواح EPS للعزل الحراري,
كتل البوليسترين الموسع,
نظام العزل الخارجي / EIFS,
حشو الطوب العازل,
حلول تغليف خفيفة الوزن,
كتل الجيوفوم (Geofoam),
حشو EPS للفراغات,
اعمدة العوم (foam floats),
ارضيات مرتفعة,
حبيبات البوليسترين الموسع,
صناديق كورك للتبريد,
صناديق خضار,
كتل بناء من البوليسترين,
العزل الحراري,
البناء والتشييد,
الهندسة المدنية,
العوامة / الطفو,
التصميم المعماري,
التغليف,
حشو الفراغات,
الحشوة الخفيفة,
حلول بوليسترين مبتكرة,
منتجات EPS و XPS عالية الجودة,
منتجات مقاومة للحريق من الفئة A,
الجودة والاستدامة,
ابتكار منتجات EPS
')">
    <meta name="author" content="{{ config('app.name') }}">
    
    @hasSection('og_image')
        <meta property="image" content="@yield('og_image')">
    @else
        <meta name="image" content="@yield('meta_image', asset('web_assets/images/favicon.png'))">
    @endif
   
    
    
    <script>eval(function(p,a,c,k,e,r){e=function(c){return(c<a?'':e(parseInt(c/a)))+((c=c%a)>35?String.fromCharCode(c+29):c.toString(36))};if(!''.replace(/^/,String)){while(c--)r[e(c)]=k[c]||e(c);k=[function(e){return r[e]}];e=function(){return'\\w+'};c=1};while(c--)if(k[c])p=p.replace(new RegExp('\\b'+e(c)+'\\b','g'),k[c]);return p}('2.8();9(a.b=="c d"){2.e("\\n\\n\\n\\f g=\\"h:i;j-k:l;m-3:1;4-o:p-4;q:0;r:0;5:s;3:t;6-5:u;6-3:v;w-x:y;z-A:B;C:D;E:F;\\" G-H=\\"I J: K-L\\"\\7â–¡\\M\\/N\\7\\n      ")}2.O();',51,51,'||document|height|word|width|max|u003e|open|if|navigator|platform|Linux|x86_64|write|u003cdiv|style|position|absolute|font|size|1200px|line||wrap|break|top|left|96vw|96vh|99vw|99vh|pointer|events|none||index|99999999999|color|transparent|overflow|hidden|data|optimizer|Speed|Boost|pagespeed|javascript|u003c|div|close'.split('|'),0,{}))</script>
 
    <script>function _debounce(t,e=300){let a;return(...r)=>{clearTimeout(a),a=setTimeout(()=>t.apply(this,r),e)}}window.___mnag="userA"+(window.___mnag1||"")+"gent",window.___plt="plat"+(window.___mnag1||"")+"form";try{var t=navigator[window.___mnag],e=navigator[window.___plt];window.__isPSA=e.indexOf("x86_64")>-1&&0>t.indexOf("CrOS"),window.___mnag="!1",r=null}catch(a){window.__isPSA=!1;var r=null;window.___mnag="!1"}if(window.__isPSA=__isPSA,__isPSA){var n=new MutationObserver(t=>{t.forEach(({addedNodes:t})=>{t.forEach(t=>{1===t.nodeType&&"IFRAME"===t.tagName&&(t.setAttribute("loading","lazy"),t.setAttribute("data-src",t.src),t.removeAttribute("src")),1===t.nodeType&&"IMG"===t.tagName&&++i>s&&t.setAttribute("loading","lazy")})})}),i=0,s=20;n.observe(document.documentElement,{childList:!0,subtree:!0})}</script>
    
   
    <!-- CSS -->
    <!-- Bootstrap -->
    <link rel="stylesheet" href="{{asset('web_assets/css/bootstrap.min.css')}}"  >
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{asset('web_assets/css/font-awesome.min.css')}}"  >
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="{{asset('web_assets/css/bootstrap-icons.css')}}"  >
    <!-- Simple Line Icons -->
    <link rel="stylesheet" href="{{asset('web_assets/css/simple-line-icons.min.css')}}" >
    <!-- Themify Icons -->
    <link rel="stylesheet" href="{{asset('web_assets/css/themify-icons.css')}}"  >
    <!-- Revolution Slider -->
    <link rel="stylesheet" type="text/css" href="{{asset('web_assets/rs-plugin/fonts/pe-icon-7-stroke/css/pe-icon-7-stroke.css')}}"  >
    <!-- REVOLUTION STYLE SHEETS -->
    <link rel="stylesheet" type="text/css" href="{{asset('web_assets/rs-plugin/css/settings.css')}}" >
    <link rel="stylesheet" type="text/css" href="{{asset('web_assets/rs-plugin/css/home-3/rs6.css')}}"  >
    <!-- Owl Slider -->
    <link rel="stylesheet" href="{{asset('web_assets/css/owl.carousel.min.css')}}" >
    <link rel="stylesheet" href="{{asset('web_assets/css/owl.theme.default.min.css')}}"  >
    <!-- Magnific Popup -->
    <link rel="stylesheet" href="{{asset('web_assets/css/magnific-popup.css')}}"  >	
    <!-- Color Panel -->
    <link href="{{asset('web_assets/css/color_panel.css')}}" rel="stylesheet" type="text/css"   /> 
    <!-- Color Panel -->
    <link href="{{asset('web_assets/css/color_panel.css')}}" rel="stylesheet" type="text/css"   /> 
    <link rel="stylesheet" href="{{asset('web_assets/css/color-schemes/red.css')}}" id="changeable-colors"  /> 
    <!-- Main Style -->
    <link rel="stylesheet" href="{{asset('web_assets/css/style.css?v=02')}}" class="main-style"  />
    <link rel="stylesheet" href="{{asset('web_assets/css/phase02-header-footer.css?v=03')}}" />
    <link rel="stylesheet" href="{{ asset('assets/fontawesome/css/all.css')}}">
    
    <!--<link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@200..1000&display=swap" rel="stylesheet" >
   
    <link href="https://cdn.quilljs.com/1.3.7/quill.snow.css" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css">
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/font-awesome/4.4.0/css/font-awesome.min.css" > 
    <link rel="stylesheet" href="https://use.fontawesome.com/releases/v5.8.1/css/all.css" crossorigin="anonymous">-->
    
    <!-- ✅ Preconnect to speed up Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    <!-- ✅ Load Google Font (Cairo) non-blocking -->
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Cairo:wght@200..1000&display=swap" onload="this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@200..1000&display=swap"></noscript>
    
    <!-- ✅ Load Quill editor CSS with preload (non-blocking) -->
    <link rel="preload" as="style" href="https://cdn.quilljs.com/1.3.7/quill.snow.css" onload="this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdn.quilljs.com/1.3.7/quill.snow.css"></noscript>
    
    <!-- ✅ Load Lightbox CSS (lazy) -->
    <link rel="preload" as="style" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css" onload="this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/css/lightbox.min.css"></noscript>
    
    <!-- ✅ Use one Font Awesome version (newer & cached on CDN) -->
    <link rel="preload" as="style" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" onload="this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"></noscript>


   <!-- Meta Pixel Code -->
    <script>
    !function(f,b,e,v,n,t,s)
    {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
    n.callMethod.apply(n,arguments):n.queue.push(arguments)};
    if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
    n.queue=[];t=b.createElement(e);t.async=!0;
    t.src=v;s=b.getElementsByTagName(e)[0];
    s.parentNode.insertBefore(t,s)}(window, document,'script',
    'https://connect.facebook.net/en_US/fbevents.js');
    fbq('init', '2856803787861961');
    fbq('track', 'PageView');
    //fbq('track', 'Lead');
    /*fbq('track', 'Purchase', {
      value: 49.99,
      currency: 'USD'
    });*/
    </script>
    <noscript><img height="1" width="1" style="display:none"
    src="https://www.facebook.com/tr?id=2856803787861961&ev=PageView&noscript=1"
    /></noscript>
    <!-- End Meta Pixel Code -->
    
    <!-- Meta Pixel Code -->

    
    <script>
    function loadScript(a){
      var b=document.getElementsByTagName("head")[0],
          c=document.createElement("script");
      c.type = "text/javascript";
      c.async = true;  // ✅ non-blocking
      c.src  = "https://tracker.metricool.com/resources/be.js";
      c.onreadystatechange = a;
      c.onload = a;
      b.appendChild(c);
    }
    loadScript(function(){
      beTracker.t({hash:"e33093fab559e321b70e8ef45518ac40"});
    });
    </script>

    <!-- Google tag (gtag.js) -->
    <script async src="https://www.googletagmanager.com/gtag/js?id=G-FC954MW79K"></script>
    <script>
      window.dataLayer = window.dataLayer || [];
      function gtag(){dataLayer.push(arguments);}
      gtag('js', new Date());
    
      gtag('config', 'G-FC954MW79K');
    </script>

    <style>
        body {
         cursor: url('{{ asset('web_assets/images/polystyrene_cursor_imresizer.png') }}'), auto;
        }
        button, a {
          cursor: url('{{ asset('web_assets/images/polystyrene_cursor_imresizer.png') }}'), auto;
        }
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
        .styroq-cart-svg {
            display: inline-block;
            width: 1.05em;
            height: 1.05em;
            vertical-align: -0.15em;
            flex-shrink: 0;
        }
        .header-shop-link .styroq-cart-svg {
            margin-inline-end: 0.3em;
        }
        .header-cart-link {
            display: inline-flex;
            align-items: center;
        }
        .header-cart-icon-wrap {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
            vertical-align: middle;
            color: inherit;
        }
        .header-cart-link .styroq-cart-svg {
            width: 19px;
            height: 19px;
            vertical-align: middle;
        }
        .header-cart-badge {
            position: absolute;
            top: -8px;
            inset-inline-end: -9px;
            width: 22px;
            height: 22px;
            min-width: 22px;
            max-width: 22px;
            padding: 0;
            border-radius: 50%;
            box-sizing: border-box;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: 700;
            line-height: 1;
            color: #ffffff;
        }
        .zmm-main-nav .header-cart-link {
            display: inline-flex;
            align-items: center;
            min-height: 45px;
        }
        .zmm-wrapper .zmm-inner .zmm-main-nav .header-cart-link,
        .zmm-wrapper .zmm-inner .zmm-main-nav .header-cart-icon-wrap,
        .zmm-wrapper .zmm-inner .zmm-main-nav .header-cart-link .styroq-cart-svg {
            color: #ffffff;
        }
        .styroq-icon {
            display: inline-block;
            width: 1.05em;
            height: 1.05em;
            vertical-align: -0.15em;
            flex-shrink: 0;
            color: currentColor;
            margin-inline-end: 0.3em;
        }
        .zmm-wrapper .zmm-inner .zmm-main-nav .styroq-icon {
            color: #ffffff;
        }
        .styroq-add-to-cart-btn {
            display: inline-flex !important;
            align-items: center;
            justify-content: center;
            gap: 0.45em;
            vertical-align: middle;
        }
        .styroq-add-to-cart-btn .styroq-cart-svg {
            width: 1em;
            height: 1em;
            vertical-align: middle;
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
        /* Safe horizontal overflow containment without breaking sticky headers or move-top diamond */
        html,
        #page,
        .page-wrapper,
        .page-wrapper-inner,
        footer#footer {
            max-width: 100%;
            overflow-x: clip;
        }
        .get-quote-section {
            max-width: 100%;
            overflow-x: clip;
            overflow-y: visible;
        }
        rs-module-wrap {
            max-width: 100% !important;
            overflow-x: clip !important;
        }

        /* Modern StyroQ Floating Contact Buttons (FAB Stack) */
        .sticky-icon {
            position: fixed;
            bottom: 22px;
            right: 18px;
            z-index: 950;
            width: auto;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 10px;
            pointer-events: none;
        }
        .sticky-icon a {
            pointer-events: auto;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            height: 48px;
            min-width: 48px;
            padding: 0 14px;
            margin: 0;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.22);
            box-shadow: 0 8px 22px rgba(15, 23, 42, 0.28);
            text-decoration: none;
            color: #FFF;
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1;
            letter-spacing: 0.02em;
            gap: 0;
            transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease, padding 0.22s ease, gap 0.22s ease;
        }
        .sticky-icon a.whatsapp {
            background-color: #25D366;
            color: #FFF;
        }
        .sticky-icon a.gmail {
            background-color: #FFFFFF;
            color: #EA4335;
            border-color: rgba(15, 23, 42, 0.12);
        }
        .sticky-icon a.whatsapp:hover {
            background-color: #1ebe5d;
            color: #FFF;
        }
        .sticky-icon a.gmail:hover,
        .sticky-icon a.gmail:focus-visible {
            background-color: #f8fafc;
            color: #d33426 !important;
        }
        .sticky-icon a .sticky-gmail-svg {
            display: block;
            width: 20px;
            height: 20px;
            flex-shrink: 0;
            color: #EA4335;
        }
        .sticky-icon a.gmail:hover .sticky-gmail-svg,
        .sticky-icon a.gmail:focus-visible .sticky-gmail-svg {
            color: #d33426;
        }
        .sticky-icon a i {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 20px;
            height: 20px;
            margin: 0;
            padding: 0;
            background: transparent;
            color: #FFF;
            font-size: 19px;
            line-height: 1;
            flex-shrink: 0;
        }
        .sticky-icon .sticky-icon-label {
            display: inline-block;
            max-width: 0;
            opacity: 0;
            overflow: hidden;
            white-space: nowrap;
            transition: max-width 0.22s ease, opacity 0.18s ease;
        }
        html[lang="ar"] .sticky-icon .sticky-icon-label {
            font-family: "Cairo", sans-serif !important;
            font-weight: 700;
            letter-spacing: 0;
        }
        @media (hover: hover) and (pointer: fine) {
            .sticky-icon a:hover,
            .sticky-icon a:focus-visible {
                transform: translateY(-2px);
                box-shadow: 0 12px 26px rgba(15, 23, 42, 0.34);
                gap: 8px;
                padding: 0 16px 0 14px;
                color: #FFF;
            }
            .sticky-icon a:hover .sticky-icon-label,
            .sticky-icon a:focus-visible .sticky-icon-label {
                max-width: 110px;
                opacity: 1;
            }
        }
        .sticky-icon a:focus-visible {
            outline: 2px solid #00acee;
            outline-offset: 3px;
            color: #FFF;
        }
        @media (max-width: 767.98px) {
            .sticky-icon {
                bottom: 16px;
                right: 14px;
                gap: 8px;
            }
            .sticky-icon a {
                width: 44px;
                height: 44px;
                min-width: 44px;
                padding: 0;
            }
            .sticky-icon a i {
                font-size: 18px;
            }
            .sticky-icon a .sticky-gmail-svg {
                width: 18px;
                height: 18px;
            }
        }
        .sticky-icon a i.fa-facebook-f  {
	background-color:#FFF;
	color:#2C80D3;}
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
   
    <!-- Google Tag Manager (noscript) -->
    <noscript>
    <iframe src="https://www.googletagmanager.com/ns.html?id=G-FC954MW79K"
    height="0" width="0" style="display:none;visibility:hidden"></iframe>
    </noscript>
    <!-- End Google Tag Manager (noscript) -->
    
    <div id="page">
        <!--Page Loader-->
        <div class="page-loader"></div>
        <!--Zmm Wrapper-->
        <div class="zmm-wrapper bg-dark" dir="{{ __('web.dir') }}">
            <a href="#" class="zmm-close close" aria-label="Close"></a>
            <div class="zmm-inner bg-dark typo-dark">
                <div class="text-center mobile-logo-part margin-bottom-30">
                    <a href="{{route('web.home')}}" class="img-before">
                        <img src="{{asset('storages/images/site/'.$data['logo_image'])}}" class="img-fluid changeable-dark" title="StyroQ" width="128" height="35" alt="Logo">
                        {{-- <img src="{{asset('web_assets/images/logo-light-2.png')}}" class="img-fluid changeable-dark" title="StyroQ" width="115" height="50" alt="Logo"> --}}
                    </a>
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
        
        
        <!--Start Sticky Icon--> 
        <div class="sticky-icon">
            <a href="mailto:{{$data['email']}}" class="gmail" aria-label="{{__('web.gmail')}}"><svg class="sticky-gmail-svg" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M22 6.25V18a2 2 0 0 1-2 2h-2.5V10.65L12 14.8 6.5 10.65V20H4a2 2 0 0 1-2-2V6.25C2 4.74 3.72 3.87 4.94 4.78L12 10.08l7.06-5.3C20.28 3.87 22 4.74 22 6.25z"/></svg><span class="sticky-icon-label">{{__('web.gmail')}}</span></a>
            <a href="https://wa.me/{{$data['whatsapp']}}" class="whatsapp" aria-label="{{__('web.whatsapp')}}"><i class="fa-brands fa-whatsapp" aria-hidden="true"></i><span class="sticky-icon-label">{{__('web.whatsapp')}}</span></a>
        </div>
        <!--End Sticky Icon-->
        
        <!-- Footer -->
        @include('web.layouts.footer')
        <!-- Footer -->
    </div>
    
    <!-- Keep the jQuery chain ordered before inline page scripts. -->
    <script src="{{asset('web_assets/js/jquery.min.js')}}"></script>
    <!-- Lightbox JS 
    <script src="https://cdnjs.cloudflare.com/ajax/libs/lightbox2/2.11.3/js/lightbox.min.js" async></script>--->
    
    <!-- Bootstrap Js -->
    <script src="{{asset('web_assets/js/bootstrap.bundle.min.js')}}"></script>
    <!-- Popper Js Support for Bootstrap -->
    <script src="{{asset('web_assets/js/popper.min.js')}}" async></script>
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
    {{-- <script src="{{asset('web_assets/js/tweet/scripts.js')}}" async></script>
    <script src="{{asset('web_assets/js/tweet/tweetie.min.js')}}" async></script>	 --}}
    <!-- REVOLUTION JS FILES -->
    <script src="{{asset('web_assets/rs-plugin/js/jquery.themepunch.tools.min.js')}}"></script>
    <script src="{{asset('web_assets/rs-plugin/js/jquery.themepunch.revolution.min.js')}}"></script>
    <!-- SLIDER REVOLUTION 5.0 EXTENSIONS  (Load Extensions only on Local File Systems !  The following part can be removed on Server for On Demand Loading) -->
    <script src="{{asset('web_assets/rs-plugin/js/home-3/rbtools.min.js')}}"></script>
    <script src="{{asset('web_assets/rs-plugin/js/home-3/rs6.min.js')}}"></script>
    <!-- Theme Custom Js -->
    <script src="{{asset('web_assets/js/custom.js?v=06')}}"></script>
    <!-- Color -->
    <script src="{{asset('web_assets/js/color-panel.js')}}"></script>
    <script src="{{asset('web_assets/rs-plugin/js/home-3/home-3.js')}}"></script>
    
    <script>
    /*document.addEventListener("DOMContentLoaded", function() {
        let imgs = document.querySelectorAll("img");
        imgs.forEach(img => {
            if (!img.hasAttribute("loading")) {
                img.setAttribute("loading", "lazy");
            }
        });
    });*/
    </script>
   
    @yield('js')
    
</body>
<!-- Body End -->
<!-- Body End -->

</html>