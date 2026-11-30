import Alpine from 'alpinejs';
import cart from './cart';
import initMidtrans from './midtrans';
import initOrderTracking from './motion/order-tracking';

const themeMedia = window.matchMedia('(prefers-color-scheme: dark)');

const getStoredTheme = () => {
    try {
        const theme = localStorage.getItem('theme');

        return ['light', 'dark', 'system'].includes(theme) ? theme : 'system';
    } catch (error) {
        return 'system';
    }
};

const storeTheme = (theme) => {
    try {
        localStorage.setItem('theme', theme);
    } catch (error) {
        // Preferensi tetap berlaku pada sesi ini walau storage diblokir.
    }
};

const applyTheme = (theme) => {
    const dark = theme === 'dark' || (theme === 'system' && themeMedia.matches);

    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.dataset.theme = theme;
};

applyTheme(getStoredTheme());

themeMedia.addEventListener('change', () => {
    if (getStoredTheme() === 'system') {
        applyTheme('system');
    }
});

Alpine.store('theme', {
    value: getStoredTheme(),

    set(value) {
        this.value = value;
        storeTheme(value);
        applyTheme(value);
    },
});

window.Alpine = Alpine;

Alpine.data('cart', cart);

Alpine.start();

initMidtrans();
initOrderTracking();
