import Alpine from 'alpinejs';

window.Alpine = Alpine;

window.nexoraTheme = function () {
    return {
        dark: document.documentElement.classList.contains('dark'),
        toggle() {
            this.dark = !this.dark;
            document.documentElement.classList.toggle('dark', this.dark);
            localStorage.setItem('nexora-theme', this.dark ? 'dark' : 'light');
        },
    };
};

Alpine.start();
