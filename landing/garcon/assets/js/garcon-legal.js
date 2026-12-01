'use strict';

document.addEventListener('DOMContentLoaded', function () {
    var tocLinks = Array.prototype.slice.call(
        document.querySelectorAll('.garcon-legal__toc-list a[href^="#"]')
    );

    if (!tocLinks.length) {
        return;
    }

    var sections = tocLinks
        .map(function (link) {
            var id = link.getAttribute('href');
            if (!id || id === '#') {
                return null;
            }
            var section = document.querySelector(id);
            return section ? { id: id, link: link, section: section } : null;
        })
        .filter(Boolean);

    if (!sections.length) {
        return;
    }

    var activeId = null;

    function setActive(id) {
        if (activeId === id) {
            return;
        }
        activeId = id;
        tocLinks.forEach(function (link) {
            var isActive = link.getAttribute('href') === id;
            link.classList.toggle('is-active', isActive);
            if (isActive) {
                link.setAttribute('aria-current', 'true');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    }

    function updateActiveFromScroll() {
        var marker = window.scrollY + Math.min(160, window.innerHeight * 0.28);
        var current = sections[0].id;

        for (var i = 0; i < sections.length; i += 1) {
            var top = sections[i].section.getBoundingClientRect().top + window.scrollY;
            if (top <= marker) {
                current = sections[i].id;
            } else {
                break;
            }
        }

        setActive(current);
    }

    var ticking = false;
    window.addEventListener(
        'scroll',
        function () {
            if (ticking) {
                return;
            }
            ticking = true;
            window.requestAnimationFrame(function () {
                updateActiveFromScroll();
                ticking = false;
            });
        },
        { passive: true }
    );

    window.addEventListener('resize', updateActiveFromScroll, { passive: true });
    updateActiveFromScroll();

    tocLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            var id = link.getAttribute('href');
            if (id) {
                setActive(id);
            }
        });
    });
});
