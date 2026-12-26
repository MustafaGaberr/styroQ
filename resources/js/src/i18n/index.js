import { createI18n } from "vue-i18n";
import pluralRules from "./rules/pluralization" 
import en from "./locales/en.json"
import ar from "./locales/ar.json"

export default createI18n({
  locale: import.meta.env.VITE_DEFAULT_LOCALE || 'en', 
  fallbackLocale: import.meta.env.VITE_FALLBACK_LOCALE || 'en', 
  legacy: false, 
  globalInjection: true,
  messages: {en,ar},
  pluralRules,
})