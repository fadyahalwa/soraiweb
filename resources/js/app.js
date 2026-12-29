import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.soraiTheme = {
    isDark() {
        return document.documentElement.classList.contains('dark');
    },
    toggle() {
        const nextDark = !this.isDark();
        document.documentElement.classList.toggle('dark', nextDark);
        try {
            localStorage.setItem('sorai_theme', nextDark ? 'dark' : 'light');
        } catch (e) {
            // Abaikan jika penyimpanan lokal dibatasi browser.
        }
        return nextDark;
    },
};

Alpine.start();
