<!doctype html>
<html lang="en" dir="rtl">
<head>
    
    <meta charset="utf-8" />
    <title>Zbesteat | Dashboard</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="Premium Multipurpose Admin & Dashboard Template" name="description" />
    <meta content="Themesbrand" name="author" />
    <!-- App favicon -->
    <link rel="shortcut icon" href="{{ asset('')}}assets/images/favicon.ico">
    <!-- Bootstrap Css -->
    <link href="{{ asset('')}}assets/css/bootstrap{{explode('/',request()->path())[0]=='ar'?'-rtl':''}}.min.css" id="bootstrap-style" rel="stylesheet" type="text/css" />
    <!-- Icons Css -->
    <link href="{{ asset('')}}assets/css/icons.min.css" rel="stylesheet" type="text/css" />
    <!-- App Css-->
    <link href="{{ asset('')}}assets/css/app{{explode('/',request()->path())[0]=='ar'?'-rtl':''}}.min.css" id="app-style" rel="stylesheet" type="text/css" />
    <!-- Font Awesome V6 Pro-->
    <link rel="stylesheet" href="{{ asset('')}}assets/fontawesome/css/all.css">
    
    @vite('resources/css/app.css')
    <style>
        /* dark mode */
        [data-bs-theme="dark"] .dt__table__thead{
            --bs-bg-opacity: 1;
            background-color: rgba(var(--bs-secondary-bg-rgb),var(--bs-bg-opacity))!important;
        }
        [data-bs-theme="dark"] .dt__table td,
        [data-bs-theme="dark"] .dt__table th,
        [data-bs-theme="dark"] .dt__filter__search,
        [data-bs-theme="dark"] .dt__pagination__info p{
            color: #ffffffed !important;
        }
        [data-bs-theme="light"] .text-body{
            opacity: 0.5;
        }


        [data-bs-theme="dark"] .dt__table_wrapper,
        [data-bs-theme="dark"] .dt__pagination_wrapper--bottom,
        [data-bs-theme="dark"] .dt__pagination__nav{
            border: solid 2px #4b4e63 !important;
        }
        [data-bs-theme="dark"] .dt__table tr,
        [data-bs-theme="dark"] .dt__pagination,
        [data-bs-theme="dark"] .dt__filter__search,
        [data-bs-theme="dark"] .dt__pagination_wrapper--bottom{
            background-color: rgba(var(--bs-secondary-bg-rgb),var(--bs-bg-opacity))!important;
        }

        /* Popup Background */
        .datepicker-w-100 .vuejs3-datepicker__value{
            width: 100%;
        }
        
        /* Popup Background */
        .popup-background {
            position: fixed;
            left: 0;
            top: 0;
            right: 0;
            bottom: 0;
            background: #2b2e3b;
            overflow: hidden;
            z-index: 5000;
        }
        .popup-background img {
            position:absolute;
            top:0;
            left:0;
            right:0;
            bottom:0;
            margin:auto;
        }
        
        /* Data Table Vue3 */
        .dt__table_wrapper{
            border-radius:10px 10px 0px 0px  !important;
        }
        .dt__pagination_wrapper--bottom{
            border-radius: 0px 0px 10px 10px !important;
        }
        .dt__pagination > div{
            display: contents;
        }
        .dt__pagination p{
            text-align: left;
        }
        [data-bs-theme=light] .dt__table_wrapper{
            border: solid 1px #dbdee4;
            border-bottom: solid 0px #dbdee4;
        }
        [data-bs-theme=light] .dt__pagination_wrapper--bottom{
            border: solid 1px #dbdee4;
            border-top: solid 0px #dbdee4;
        }
        .dt-overflow-auto{
            min-height:500px!important;
        }
        .dt__loading>div {
            height: 180px!important;
        }
        .dt__pagination_size{
            display: none !important;
        }
        .dt__pagination__info{
            width: 100%;
            text-align: end;
        }
        [dir=rtl] .dt__table__thead__tr th ,.v-select ul li{
            text-align: right;
        }
        
        
        /* Data Table Vue3 */
        .vs__search{
            font-size: 20px !important;
        }
        .vuejs3-datepicker__value{
            padding: 8px 10px 8px 10px!important;
        }
        /* vuejs3-datepicker */
        .vuejs3-datepicker__value{
            width: 100%;
        }
        
        /* RTL Style */
        [dir=rtl] input{
            text-align: start;
        }
    </style>
</head>


<body data-sidebar-size="lg" >
    <div class="popup-background">
        <img src="{{ asset('')}}assets/images/Gear-0.6s-200px2.svg" alt="">
    </div>
    <div id="app"></div>
    
    
    <!-- Right Sidebar -->
    <div class="right-bar">
        <div data-simplebar class="h-100">
            <div class="rightbar-title d-flex align-items-center p-3">
                
                <h5 class="m-0 me-2">Settings</h5>
                
                <a href="javascript:void(0);" class="right-bar-toggle ms-auto">
                    <i class="mdi mdi-close noti-icon"></i>
                </a>
            </div>
            
            <!-- Settings -->
            <hr class="m-0" />
            
            <div class="p-4">
                <h6 class="mb-3">Layout</h6>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="layout"
                    id="layout-vertical" value="vertical">
                    <label class="form-check-label" for="layout-vertical">Vertical</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="layout"
                    id="layout-horizontal" value="horizontal">
                    <label class="form-check-label" for="layout-horizontal">Horizontal</label>
                </div>
                
                <h6 class="mt-4 mb-3 pt-2">Layout Mode</h6>
                
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="layout-mode"
                    id="layout-mode-light" value="light">
                    <label class="form-check-label" for="layout-mode-light">Light</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="layout-mode"
                    id="layout-mode-dark" value="dark">
                    <label class="form-check-label" for="layout-mode-dark">Dark</label>
                </div>
                
                <h6 class="mt-4 mb-3 pt-2">Layout Width</h6>
                
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="layout-width"
                    id="layout-width-fuild" value="fuild" onchange="document.body.setAttribute('data-layout-size', 'fluid')">
                    <label class="form-check-label" for="layout-width-fuild">Fluid</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="layout-width"
                    id="layout-width-boxed" value="boxed" onchange="document.body.setAttribute('data-layout-size', 'boxed')">
                    <label class="form-check-label" for="layout-width-boxed">Boxed</label>
                </div>
                
                <h6 class="mt-4 mb-3 pt-2">Layout Position</h6>
                
                <h6 class="mt-4 mb-3 pt-2">Topbar Color</h6>
                
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="topbar-color"
                    id="topbar-color-light" value="light" onchange="document.body.setAttribute('data-topbar', 'light')">
                    <label class="form-check-label" for="topbar-color-light">Light</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="topbar-color"
                    id="topbar-color-dark" value="dark" onchange="document.body.setAttribute('data-topbar', 'dark')">
                    <label class="form-check-label" for="topbar-color-dark">Dark</label>
                </div>
                
                <h6 class="mt-4 mb-3 pt-2 sidebar-setting">Sidebar Size</h6>
                
                <div class="form-check sidebar-setting">
                    <input class="form-check-input" type="radio" name="sidebar-size"
                    id="sidebar-size-default" value="default" onchange="document.body.setAttribute('data-sidebar-size', 'lg')">
                    <label class="form-check-label" for="sidebar-size-default">Default</label>
                </div>
                <div class="form-check sidebar-setting">
                    <input class="form-check-input" type="radio" name="sidebar-size"
                    id="sidebar-size-compact" value="compact" onchange="document.body.setAttribute('data-sidebar-size', 'small')">
                    <label class="form-check-label" for="sidebar-size-compact">Compact</label>
                </div>
                <div class="form-check sidebar-setting">
                    <input class="form-check-input" type="radio" name="sidebar-size"
                    id="sidebar-size-small" value="small" onchange="document.body.setAttribute('data-sidebar-size', 'sm')">
                    <label class="form-check-label" for="sidebar-size-small">Small (Icon View)</label>
                </div>
                
                <h6 class="mt-4 mb-3 pt-2 sidebar-setting">Sidebar Color</h6>
                
                <div class="form-check sidebar-setting">
                    <input class="form-check-input" type="radio" name="sidebar-color"
                    id="sidebar-color-light" value="light" onchange="document.body.setAttribute('data-sidebar', 'light')">
                    <label class="form-check-label" for="sidebar-color-light">Light</label>
                </div>
                <div class="form-check sidebar-setting">
                    <input class="form-check-input" type="radio" name="sidebar-color"
                    id="sidebar-color-dark" value="dark" onchange="document.body.setAttribute('data-sidebar', 'dark')">
                    <label class="form-check-label" for="sidebar-color-dark">Dark</label>
                </div>
                <div class="form-check sidebar-setting">
                    <input class="form-check-input" type="radio" name="sidebar-color"
                    id="sidebar-color-colored" value="colored" onchange="document.body.setAttribute('data-sidebar', 'colored')">
                    <label class="form-check-label" for="sidebar-color-colored">Colored</label>
                </div>
                
                <h6 class="mt-4 mb-3 pt-2">Direction</h6>
                
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="layout-direction"
                    id="layout-direction-ltr" value="ltr">
                    <label class="form-check-label" for="layout-direction-ltr">LTR</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" name="layout-direction"
                    id="layout-direction-rtl" value="rtl">
                    <label class="form-check-label" for="layout-direction-rtl">RTL</label>
                </div>
                
            </div>
            
        </div> <!-- end slimscroll-menu-->
    </div>
    <!-- /Right-bar -->
    <!-- Right bar overlay-->
    <div class="rightbar-overlay"></div>
    
    <!-- JAVASCRIPT -->
    <script src="{{ asset('')}}assets/libs/jquery/jquery.min.js"></script>
    <script src="{{ asset('')}}assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('')}}assets/libs/metismenu/metisMenu.min.js"></script>
    <script src="{{ asset('')}}assets/libs/simplebar/simplebar.min.js"></script>
    <script src="{{ asset('')}}assets/libs/node-waves/waves.min.js"></script>
    <script src="{{ asset('')}}assets/libs/waypoints/lib/jquery.waypoints.min.js"></script>
    <script src="{{ asset('')}}assets/libs/jquery.counterup/jquery.counterup.min.js"></script>
    
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bluebird/3.3.5/bluebird.min.js"></script>
    
    {{-- <script src="https://cdn.jsdelivr.net/npm/spectrum-colorpicker2/dist/spectrum.min.js"></script> --}}
    <script src="{{ asset('')}}assets/libs/jquery-steps/build/jquery.steps.min.js"></script>
    <script src="{{ asset('')}}assets/js/pages/form-wizard.init.js"></script>
    <script src="https://html2canvas.hertzen.com/dist/html2canvas.min.js"></script> 
    
    @vite('resources/js/client_app.js')        
    <script>
        $(document).on('click','.link-page', function () { $("body").removeClass("sidebar-enable") });
    </script>
    
</body>

</html>
