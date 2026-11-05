import { createApp,h } from 'vue'
import { createWebHistory } from 'vue-router'
import { createPinia } from 'pinia'

import createRouter from './pages/routes.js'
import App from './App.vue'
import axios from "axios";
import vSelect from "vue-select";
import moment from 'moment-timezone'

import Swal from 'sweetalert2'
import DisableAutocomplete from '@aacassandra/vue-disable-autocomplete';
import "vue-select/dist/vue-select.css";
import BeatLoader from 'vue-spinner/src/BeatLoader.vue'
import i18n from "@/src/i18n"

const store = createPinia()
const router = createRouter(createWebHistory())
const app = createApp(App)

/////////////////////////////////////////////i18n
app.use(i18n);
moment.updateLocale('en', {
  week : {
      dow : 3
   }
});
/////////////////////////////////////////////i18n
import VueHtmlToPaper from 'vue-html-to-paper';

const options = {
  name: '_blank',
  specs: [
    'fullscreen=yes',
    'titlebar=yes',
    'scrollbars=yes'
  ],
  styles: [
    '/assets/css/bootstrap.min.css',
    'https://fonts.googleapis.com',
    'https://fonts.gstatic.com',
    'https://fonts.googleapis.com/css2?family=Alexandria&family=IBM+Plex+Sans+Arabic:wght@300&family=Rubik+Spray+Paint&display=swap" rel="stylesheet',
    '/assets/css/order-print.css',
  ],
  timeout: 1000, // default timeout before the print window appears
  autoClose: true, // if false, the window will not close after printing
  windowTitle: window.document.title, // override the window title
}
app.use(VueHtmlToPaper, options);

vSelect.props.components.default = () => ({
    Deselect: {
        render: () => h('i', { class: 'fa-solid fa-xmark m-1 text-danger' }),
    },
    OpenIndicator: {
        render: () => h('i', { class: 'fa-solid fa-chevron-down' }),
    },
});
app.component('vSelect', vSelect);
/////////////////////////////////////////////vSelect
app.use(DisableAutocomplete);
app.component('BeatLoader', BeatLoader);

app.use(router).use(store).mount('#app')

app.config.globalProperties.$swal = Swal
app.config.globalProperties.$axios = axios
app.config.globalProperties.moment = moment

app.config.globalProperties.moneyFormat = function (num,fixed=2) { 
    num=num/1;
    fixed=((num%1)>0)?fixed:0;
    let val = (num).toFixed(fixed).replace('.', '.')
    return val.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",")
}
app.config.globalProperties.$mode = localStorage.getItem("user-mode")?localStorage.getItem("user-mode"):'dark'

app.config.globalProperties.$routeQuery = function (q) { 
    let query = q
    if (query.page==1) { delete query.page; }
    return Object.fromEntries(Object.entries(query).filter(([_, v]) => (v != null&&v != '')));
}

