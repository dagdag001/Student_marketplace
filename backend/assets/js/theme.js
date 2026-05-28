(function () {
    'use strict';

    var STORAGE_KEY = 'campus-market-theme';
    var THEMES = {
        light: 'light',
        dark: 'dark'
    };

    function getStoredTheme() {
        try {
            var stored = localStorage.getItem(STORAGE_KEY);
            if (stored === THEMES.dark || stored === THEMES.light) {
                return stored;
            }
        } catch (error) {
        }

        return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches
            ? THEMES.dark
            : THEMES.light;
    }

    function applyTheme(theme) {
        var nextTheme = theme === THEMES.dark ? THEMES.dark : THEMES.light;

        document.documentElement.setAttribute('data-theme', nextTheme);

        try {
            localStorage.setItem(STORAGE_KEY, nextTheme);
        } catch (error) {
        }

        syncButtons(nextTheme);
    }

    function syncButtons(theme) {
        var isDark = theme === THEMES.dark;

        document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
            button.setAttribute('aria-pressed', String(isDark));
            button.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
            button.textContent = isDark ? '☀' : '☾';
        });
    }

    function toggleTheme() {
        var currentTheme = document.documentElement.getAttribute('data-theme') || getStoredTheme();
        applyTheme(currentTheme === THEMES.dark ? THEMES.light : THEMES.dark);
    }

    function init() {
        applyTheme(document.documentElement.getAttribute('data-theme') || getStoredTheme());
    }

    window.syncThemeToggleButtons = function () {
        syncButtons(document.documentElement.getAttribute('data-theme') || getStoredTheme());
    };

    window.toggleCampusMarketTheme = toggleTheme;
    window.applyCampusMarketTheme = applyTheme;

    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-theme-toggle]');

        if (!button) {
            return;
        }

        event.preventDefault();
        toggleTheme();
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
