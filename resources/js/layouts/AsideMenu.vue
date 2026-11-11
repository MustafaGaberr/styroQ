<template>
    <div class="vertical-menu">
        <!-- LOGO -->
        <div class="navbar-brand-box ps-2">
            
            <router-link v-if="mode=='dark'" :to="Tr.i18nRoute({name:'home'})" tag="a" class="logo">
                <span class="logo-sm">
                    <img :src="'/assets/images/logo.png'" alt="" height="50">
                </span>
                <span class="logo-lg">
                    <img :src="'/assets/images/logo.png'" style="max-width: 80%;">
                </span>
            </router-link>
            <router-link v-else :to="Tr.i18nRoute({name:'home'})" tag="a" class="logo">
                <span class="logo-sm">
                    <img :src="'/assets/images/logo.png'" alt="" height="50">
                </span>
                <span class="logo-lg">
                    <img :src="'/assets/images/logo.png'" style="max-width: 80%;">
                </span>
            </router-link>
            
        </div>
        
        <button type="button" class="btn btn-sm px-3 font-size-16 header-item waves-effect vertical-menu-btn">
            <i class="fa fa-fw fa-bars"></i>
        </button>
        <div data-simplebar class="sidebar-menu-scroll">
            <!--- Sidemenu -->
            <div id="sidebar-menu">
                <!-- Left Menu Start -->
                <ul class="metismenu list-unstyled" id="side-menu">
                    <li class="menu-title"> {{$t('nav.title')}}</li>
                    <li>
                        <router-link :to="Tr.i18nRoute({ name: 'home' })" tag="a" class="link-page">
                            <i class="fad fa-home"></i> <span>  {{$t('nav.home')}}</span>
                        </router-link>
                    </li>
                    <li>
                        <router-link :to="Tr.i18nRoute({ name: 'product_categories' })" tag="a" class="link-page">
                            <i class="fad fa-store"></i> <span>  {{$t('nav.product_categories')}}</span>
                        </router-link>
                    </li>
                    <li>
                        <router-link :to="Tr.i18nRoute({ name: 'products' })" tag="a" class="link-page">
                            <i class="fad fa-store"></i> <span>  {{$t('nav.products')}}</span>
                        </router-link>
                    </li>
                    <li>
                        <router-link :to="Tr.i18nRoute({ name: 'categories' })" tag="a" class="link-page">
                            <i class="fa-light fa-file-lines"></i> <span>  {{$t('nav.categories')}}</span>
                        </router-link>
                    </li>
                    <li>
                        <router-link :to="Tr.i18nRoute({ name: 'resources' })" tag="a" class="link-page">
                            <i class="fa-light fa-file-lines"></i> <span>  {{$t('nav.resources')}}</span>
                        </router-link>
                    </li>
                    <li>
                        <router-link :to="Tr.i18nRoute({ name: 'messages' })" tag="a" class="link-page">
                            <i class="fad fa-message"></i> <span>  {{$t('nav.messages')}}</span>
                        </router-link>
                    </li>
                    <li>
                        <router-link :to="Tr.i18nRoute({ name: 'logos' })" tag="a" class="link-page">
                            <i class="fa-regular fa-images"></i> <span>  {{$t('nav.logos')}}</span>
                        </router-link>
                    </li>
                    <li>
                        <router-link :to="Tr.i18nRoute({ name: 'sliders' })" tag="a" class="link-page">
                            <i class="fa-regular fa-images"></i> <span>  {{$t('nav.sliders')}}</span>
                        </router-link>
                    </li>
                    <li >
                        <a href="javascript: void(0);" class="has-arrow waves-effect">
                            <i class="fa-regular fa-cart-shopping"></i><span>{{$t('nav.shop')}}</span>
                        </a>
                        <ul class="sub-menu" aria-expanded="false">
                            <li>
                                <router-link :to="Tr.i18nRoute({name:'shop_categories'})" tag="a">{{$t('nav.categories')}}</router-link>
                            </li>
                            <li>
                                <router-link :to="Tr.i18nRoute({name:'shop_products'})" tag="a">{{$t('nav.products')}}</router-link>
                            </li>
                            <li>
                                <router-link :to="Tr.i18nRoute({name:'orders'})" tag="a">{{$t('nav.orders')}}</router-link>
                            </li>
                            
                        </ul>
                    </li>
                    <li >
                        <a href="javascript: void(0);" class="has-arrow waves-effect">
                            <i class="fa-regular fa-cart-blog"></i><span>{{$t('Blogs')}}</span>
                        </a>
                        <ul class="sub-menu" aria-expanded="false">
                            <li>
                                <router-link :to="Tr.i18nRoute({name:'blogs_categories'})" tag="a">{{$t('nav.categories')}}</router-link>
                            </li>
                            <li>
                                <router-link :to="Tr.i18nRoute({name:'blogs'})" tag="a">{{$t('nav.blogs')}}</router-link>
                            </li>
                            <li>
                                <router-link :to="Tr.i18nRoute({name:'blogs_tags'})" tag="a">{{$t('nav.tags')}}</router-link>
                            </li>
                            
                        </ul>
                    </li>
                    <li v-if="false">
                        <a href="javascript: void(0);" class="has-arrow waves-effect">
                            <i class="fa-duotone fa-gear"></i><span>{{$t('public.settings')}}</span>
                        </a>
                        <ul class="sub-menu" aria-expanded="false">
                            <li>
                                <router-link :to="Tr.i18nRoute({name:'settings'})" tag="a">{{$t('public.settings_list')}}</router-link>
                            </li>
                            <li>
                                <router-link :to="Tr.i18nRoute({name:'locations'})" tag="a">{{$t('public.locations_list')}}</router-link>
                            </li>
                            <li>
                                <router-link :to="Tr.i18nRoute({name:'coupons'})" tag="a">{{$t('public.coupons_list')}}</router-link>
                            </li>
                            <li>
                                <router-link :to="Tr.i18nRoute({name:'contacts'})" tag="a">{{$t('public.contacts_list')}}</router-link>
                            </li>
                            <li>
                                <router-link :to="Tr.i18nRoute({name:'services'})" tag="a">{{$t('public.services_list')}}</router-link>
                            </li>
                            <li>
                                <router-link :to="Tr.i18nRoute({name:'message_types'})" tag="a">{{$t('public.complaint_types')}}</router-link>
                            </li>
                            <li>
                                <router-link :to="Tr.i18nRoute({name:'slider_banners'})" tag="a">{{$t('public.slider_banners')}}</router-link>
                            </li>
                        </ul>
                    </li>
                    <li v-if="user&&user.email!='ayat@jameia.com'&&user.id!=223">
                        <router-link :to="Tr.i18nRoute({name:'settings'})" tag="a" class="link-page">
                            <i class="fa-duotone fa-gear"></i>  <span>  {{$t('nav.settings')}} </span>
                        </router-link>
                    </li>
                </ul>
            </div>
            <!-- Sidebar -->
        </div>
    </div>
</template>
<script>
import Tr from "@/src/i18n/translation"

import { UseAuthStore } from '../stores/auth';
import { mapState, mapActions } from 'pinia'

export default {
    setup() {   return { Tr }  },
    computed: {
        ...mapState(UseAuthStore, {mode:'mode',user:'user'})
    },
    mounted() {
        let externalScript = document.createElement('script')
        externalScript.setAttribute('src', '/assets/js/app.js')
        document.head.appendChild(externalScript)
    },
    methods: {
        ...mapActions(UseAuthStore, ['userCan','userCanAny']), 
        // routeExists(name){
        //     return this.$router.resolve(name).name!='404';
        // }
    }
}
</script>
<style scoped>
/* img{
max-height: 60px;
} */
/* li i{
font-size: smaller!important;;
} */
</style>