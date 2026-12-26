import i18n from "@/src/i18n" 

const Trans = {
    get defaultLocale() {
        return import.meta.env.VITE_DEFAULT_LOCALE || 'en'
    },
    isLocaleSupported(locale) { 
        return Trans.supportedLocales.includes(locale)
    },
    getUserLocale() { 
        const locale = window.navigator.language ||
        window.navigator.userLanguage ||
        Trans.defaultLocale
        return {
            locale: locale,
            localeNoRegion: locale.split('-')[0]
        }
    },
    guessDefaultLocale() {
        const userPersistedLocale = Trans.getPersistedLocale()
        if(userPersistedLocale) {
            return userPersistedLocale
        }
        const userPreferredLocale = Trans.getUserLocale()
        if (Trans.isLocaleSupported(userPreferredLocale.locale)) {
            return userPreferredLocale.locale
        }
        if (Trans.isLocaleSupported(userPreferredLocale.localeNoRegion)) {
            return userPreferredLocale.localeNoRegion
        }
        
        return Trans.defaultLocale
    },
    getPersistedLocale() { 
        const persistedLocale = localStorage.getItem("user-locale")
        if(Trans.isLocaleSupported(persistedLocale)) {
            return persistedLocale
        } else {
            return null
        }
    },
    get supportedLocales() {
        return (import.meta.env.VITE_SUPPORTED_LOCALES || 'en,ar').split(",")
    },
    get currentLocale() {
        return i18n.global.locale.value
    },
    get dir() {
        return Trans.currentLocale=='ar'?'rtl':'ltr'
    },
    set currentLocale(newLocale) { 
        i18n.global.locale.value = newLocale
    },
    async switchLanguage(newLocale) { 
        Trans.currentLocale = newLocale
        document.querySelector("html").setAttribute("lang", newLocale)
        ////////////////////////////////////
        $('.popup-background').show();
        document.querySelector("html").setAttribute("dir", (newLocale=='ar'?'rtl':'ltr'))
        document.getElementById("bootstrap-style").setAttribute("href", "/assets/css/bootstrap"+(newLocale=='ar'?'-rtl':'')+".min.css")
        document.getElementById("app-style").setAttribute("href", "/assets/css/app"+(newLocale=='ar'?'-rtl':'')+".min.css")
        setTimeout(function () {$('.popup-background').hide()}, 300);
        ////////////////////////////////////
        localStorage.setItem("user-locale", newLocale)
    },
    i18nRoute(to) {
        return {
            ...to,
            params: {
                locale: Trans.currentLocale,
                ...to.params
            }
        }
    },
    async routeMiddleware(to, _from, next) {
        const paramLocale = to.params.locale
        if(!Trans.isLocaleSupported(paramLocale)) {
            return next({
                name: 'home',
                params:{locale:Trans.guessDefaultLocale()}
            })
        }
        await Trans.switchLanguage(paramLocale)
        return next()
    },
}
Trans.switchLanguage(Trans.currentLocale);
export default Trans