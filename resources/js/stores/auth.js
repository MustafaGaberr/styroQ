import { defineStore } from 'pinia'
import Cookies from "js-cookie";
import axios from "axios";
export const UseAuthStore = defineStore('auth', {
    state: () => {
        return { 
            userData: null,
            userPermissions: (Cookies.get("permissions")&&Cookies.get("permissions")!='undefined')?JSON.parse(Cookies.get("permissions")):[],
            userMode: localStorage.getItem("user-mode"),
            token: Cookies.get("token"),
            isLogged: false
        }
    },
    getters: {
        check(state) {
            return state.isLogged;
        },
        user(state) {
            return state.userData;
        },
        permissions(state) {
            return state.userPermissions;
        },
        mode(state) {
            return state.userMode?state.userMode:'light';
        },
    },
    actions: {
        userCan(permissions) {
            // return true;

            let can=true;
            let that=this;
            permissions.forEach(function (value) {
                if (!that.userPermissions.includes(value)) {
                    can = false;
                }
            });
            return can;
        },
        userCanAny(permissions) {
            // return true;
            // console.log(this.userPermissions);
            let can=false;
            let that=this;
            permissions.forEach(function (value) {
                if (that.userPermissions.includes(value)) {
                    can = true;
                }
            });
            return can;
        },
        userLogin(data) {
            this.userData=data.success.user
            this.token=data.success.token
            this.userPermissions=data.success.permissions?data.success.permissions:[]
            this.isLogged=true
            Cookies.set("token", this.token, { expires:365 });
            Cookies.set("permissions", JSON.stringify(this.userPermissions), { expires:365 });
            axios.defaults.headers.common['Authorization'] = 'Bearer '+this.token
        },
        userLogout() {
            this.userData= null,
            this.userPermissions= [],
            this.token= null,
            this.isLogged=false
            Cookies.remove("token");
            Cookies.remove("permissions");
            this.setMode('light')
        },
        setMode(mode) {
            this.userMode= mode
            document.body.setAttribute("data-bs-theme", mode)
            document.body.setAttribute("data-topbar", mode)
            document.body.setAttribute("data-sidebar", mode)
            localStorage.setItem("user-mode", mode)
        },
        async fetchUser() {
            axios.defaults.baseURL = '/api/'; 
            axios.defaults.headers.common['Authorization'] = 'Bearer '+this.token
            await axios.get('user').then(({data}) => {
                Cookies.set("permissions", JSON.stringify(data.success.permissions), { expires:365 });
                this.userData=data.success.user
                this.userPermissions=data.success.permissions
                this.isLogged=true
            })
            .catch((error) => {
                this.userLogout()
            });
        },
    },
})