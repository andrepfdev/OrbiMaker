import { onMounted, ref, type Ref } from 'vue';

export type UseAccessibilityReturn = {
    textLevel: Ref<number>;
    highContrast: Ref<boolean>;
    increaseTextSize: () => void;
    decreaseTextSize: () => void;
    resetTextSize: () => void;
    toggleHighContrast: () => void;
};

const setCookie = (name: string, value: string, days = 365) => {
    if (typeof document === 'undefined') return;
    const maxAge = days * 24 * 60 * 60;
    document.cookie = `${name}=${value};path=/;max-age=${maxAge};SameSite=Lax`;
};

const BASE_FONT = 16;    // px no tamanho padrão
const STEP = 2;          // px por nível
const MIN_LEVEL = -3;    // 3 cliques para diminuir (10px)
const MAX_LEVEL = 3;     // 3 cliques para aumentar (22px)

export function applyAccessibilityChanges(level: number, contrast: boolean): void {
    if (typeof document === 'undefined') return;
    const clamped = Math.max(MIN_LEVEL, Math.min(MAX_LEVEL, level));
    const fontSize = `${BASE_FONT + clamped * STEP}px`;
    document.documentElement.style.fontSize = fontSize;
    document.documentElement.classList.toggle('high-contrast', contrast);
}

// Refs globais compartilhadas entre componentes
const textLevel = ref<number>(0);
const highContrast = ref<boolean>(false);

export function useAccessibility(): UseAccessibilityReturn {
    onMounted(() => {
        const savedLevel = localStorage.getItem('acc_text_level');
        if (savedLevel !== null) {
            const parsed = parseInt(savedLevel, 10);
            if (!isNaN(parsed) && parsed >= MIN_LEVEL && parsed <= MAX_LEVEL) {
                textLevel.value = parsed;
            }
        }

        const savedContrast = localStorage.getItem('acc_high_contrast');
        if (savedContrast !== null) {
            highContrast.value = savedContrast === 'true';
        }

        applyAccessibilityChanges(textLevel.value, highContrast.value);
    });

    const updateLevel = (newLevel: number) => {
        const clamped = Math.max(MIN_LEVEL, Math.min(MAX_LEVEL, newLevel));
        textLevel.value = clamped;
        localStorage.setItem('acc_text_level', String(clamped));
        setCookie('acc_text_level', String(clamped));
        applyAccessibilityChanges(clamped, highContrast.value);
    };

    const increaseTextSize = () => {
        if (textLevel.value < MAX_LEVEL) updateLevel(textLevel.value + 1);
    };

    const decreaseTextSize = () => {
        if (textLevel.value > MIN_LEVEL) updateLevel(textLevel.value - 1);
    };

    const resetTextSize = () => {
        updateLevel(0);
    };

    const toggleHighContrast = () => {
        highContrast.value = !highContrast.value;
        const strVal = highContrast.value ? 'true' : 'false';
        localStorage.setItem('acc_high_contrast', strVal);
        setCookie('acc_high_contrast', strVal);
        applyAccessibilityChanges(textLevel.value, highContrast.value);
    };

    return {
        textLevel,
        highContrast,
        increaseTextSize,
        decreaseTextSize,
        resetTextSize,
        toggleHighContrast,
    };
}
