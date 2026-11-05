
import { UseAuthStore } from '../stores/auth';
import Tr from "@/src/i18n/translation"

export default async function auth({to, from, next}) {
    const store = UseAuthStore()
    if (!store.check&&store.token) {
        await store.fetchUser();
        if(store.check){
            return next();
        }else{
            return next({name: 'login',params:{locale:Tr.guessDefaultLocale()}});
        }
    }else if (store.check && store.token) {
        return next();
    } else {
        return next({name: 'login',params:{locale:Tr.guessDefaultLocale()}});
    }
}
