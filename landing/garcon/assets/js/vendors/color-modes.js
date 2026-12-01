'use strict';

document.addEventListener('DOMContentLoaded', function () {
    var switchers = document.querySelectorAll('.dark-light-switcher');
    var themeColorMetas = document.querySelectorAll('meta[name="theme-color"]');

    function syncThemeColor(isDarkMode) {
        if (!themeColorMetas.length) {
            return;
        }

        themeColorMetas.forEach(function (meta) {
            var media = meta.getAttribute('media') || '';
            if (!media) {
                meta.setAttribute('content', isDarkMode ? '#0b0b0c' : '#fefefe');
                return;
            }

            if (media.indexOf('dark') !== -1) {
                meta.setAttribute('content', '#0b0b0c');
            } else if (media.indexOf('light') !== -1) {
                meta.setAttribute('content', '#fefefe');
            }
        });
    }

    function updateTheme(isDarkMode) {
        switchers.forEach(function (switcher) {
            var checkbox = switcher.querySelector('#switch') || switcher.querySelector('input[type="checkbox"]');

            if (checkbox) {
                checkbox.checked = isDarkMode;
            }
        });

        document.documentElement.setAttribute('data-bs-theme', isDarkMode ? 'dark' : 'light');
        syncThemeColor(isDarkMode);
    }

    // Priority: localStorage > HTML attribute > optional JS config > light
    var savedTheme = null;
    try {
        savedTheme = localStorage.getItem('theme');
    } catch (e) {}

    var htmlTheme = document.documentElement.getAttribute('data-bs-theme');
    var defaultTheme = 'light';

    var siteColorConfig = window.idekoTemplateConfig || window.idekoThemeConfig;
    if (siteColorConfig && siteColorConfig.defaultDarkMode) {
        defaultTheme = 'dark';
    }

    var currentTheme;
    if (savedTheme === 'dark' || savedTheme === 'light') {
        currentTheme = savedTheme;
    } else if (htmlTheme === 'dark' || htmlTheme === 'light') {
        currentTheme = htmlTheme;
    } else {
        currentTheme = defaultTheme;
    }

    var isDarkMode = currentTheme === 'dark';

    if (document.documentElement.getAttribute('data-bs-theme') !== currentTheme) {
        document.documentElement.setAttribute('data-bs-theme', currentTheme);
    }

    updateTheme(isDarkMode);

    switchers.forEach(function (switcher) {
        switcher.addEventListener('click', function () {
            var checkbox = switcher.querySelector('#switch') || switcher.querySelector('input[type="checkbox"]');

            if (checkbox) {
                var nextIsDark = checkbox.checked;
                var newTheme = nextIsDark ? 'dark' : 'light';

                try {
                    localStorage.setItem('theme', newTheme);
                } catch (e) {}

                document.documentElement.setAttribute('data-bs-theme', newTheme);
                syncThemeColor(nextIsDark);
            }
        });
    });
});
