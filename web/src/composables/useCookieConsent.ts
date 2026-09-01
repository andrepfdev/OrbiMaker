import { onMounted, ref } from 'vue'

const CONSENT_KEY = 'cookie_consent'

// Ref global compartilhada — um único estado para toda a aplicação
const consentGiven = ref(false)

export function useCookieConsent() {
    onMounted(() => {
        consentGiven.value = localStorage.getItem(CONSENT_KEY) === 'true'
    })

    const acceptConsent = () => {
        localStorage.setItem(CONSENT_KEY, 'true')
        consentGiven.value = true
    }

    return { consentGiven, acceptConsent }
}
