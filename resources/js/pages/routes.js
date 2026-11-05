import {createRouter,createWebHistory, RouterView} from 'vue-router'
import middleware from "vue-router-middleware-system"
import Tr from "@/src/i18n/translation"
import { nextTick } from 'vue';
//////////////
import auth from '../middlewares/auth';
import guest from '../middlewares/guest';
//////////////
const myRouter = function (history) { 
  
  const router = createRouter({
    history: createWebHistory(),
    routes: [
      {
        path: '/:locale?/admin',
        component: RouterView, 
        beforeEnter: Tr.routeMiddleware,
        children: [
          {path: 'login',name: 'login',component: () => import('./login/SignIn.vue'),meta: {title: 'Login Page',middleware: [guest]}},
          
          {path: '',name:'home',component: () => import('./Home/Home.vue'),meta: {title: 'Home Page',middleware: [auth]}},
          {path: 'settings',name:'settings',component: () => import('./Settings/Index.vue'),meta: {title: 'Settings Page',middleware: [auth]}},
          {path: 'products',name:'products',component: () => import('./Products/Index.vue'),meta: {title: 'Products Page',middleware: [auth]}},
          {path: 'product_categories',name:'product_categories',component: () => import('./ProductCategories/Index.vue'),meta: {title: 'ProductCategories Page',middleware: [auth]}},
          {path: 'product_show/:product_id',name:'product_show',component: () => import('./Products/Add.vue'),meta: {title: 'Product Page',middleware: [auth]}},
          {path: 'messages',name:'messages',component: () => import('./Messages/Index.vue'),meta: {title: 'Messages',middleware: [auth]}},
          {path: 'resources',name:'resources',component: () => import('./Resources/Index.vue'),meta: {title: 'Resources',middleware: [auth]}},
          {path: 'categories',name:'categories',component: () => import('./Categories/Index.vue'),meta: {title: 'Categories',middleware: [auth]}},
          {path: 'logos',name:'logos',component: () => import('./Logos/Index.vue'),meta: {title: 'Logos Images',middleware: [auth]}},
          
          {path: 'shop_products',name:'shop_products',component: () => import('./Shop/Products.vue'),meta: {title: 'Shop Products',middleware: [auth]}},
          {path: 'shop_categories',name:'shop_categories',component: () => import('./Shop/Categories.vue'),meta: {title: 'Shop Categories',middleware: [auth]}},
          //404          
          
          { path:'/:pathMatch(.*)*/:locale?', name: '404', component: () => import('./Home/Home.vue'), meta: { title: '404' } },
        ],
      },
    ],
    strict: true, 
  })
  router.afterEach((to, from) => {
    nextTick(() => {
      document.title = import.meta.env.VITE_APP_NAME +' | '+ to.meta.title || DEFAULT_TITLE;
    });
  });
  
  router.beforeEach(middleware())
  
  return router;
}
export default myRouter