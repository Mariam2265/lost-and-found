(function () {
    'use strict';

    var root = document.documentElement;
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // 1. Dark mode toggle
    var themeBtn = document.getElementById('themeToggle');
    function paintIcon() {
        if (!themeBtn) { return; }
        var dark = root.getAttribute('data-bs-theme') === 'dark';
        themeBtn.innerHTML = dark ? '<i class="bi bi-sun"></i>' : '<i class="bi bi-moon-stars"></i>';
    }
    paintIcon();
    if (themeBtn) {
        themeBtn.addEventListener('click', function () {
            var next = root.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            root.setAttribute('data-bs-theme', next);
            try { localStorage.setItem('theme', next); } catch (e) {}
            paintIcon();
        });
    }

    // 2. Navbar shadow and back-to-top button
    var nav = document.querySelector('.navbar-glass');
    var toTop = document.getElementById('toTop');
    function onScroll() {
        var y = window.scrollY;
        if (nav) { nav.classList.toggle('scrolled', y > 10); }
        if (toTop) { toTop.classList.toggle('show', y > 400); }
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
    if (toTop) {
        toTop.addEventListener('click', function () {
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });
    }

    // 3. Animated counters
    function animateCount(el) {
        var target = parseInt(el.getAttribute('data-count'), 10) || 0;
        if (reduceMotion) { el.textContent = target; return; }
        var start = null;
        var duration = 1200;
        function step(ts) {
            if (start === null) { start = ts; }
            var p = Math.min((ts - start) / duration, 1);
            el.textContent = Math.floor(target * (1 - Math.pow(1 - p, 3)));
            if (p < 1) { requestAnimationFrame(step); } else { el.textContent = target; }
        }
        requestAnimationFrame(step);
    }

    // 4. Reveal on scroll
    var items = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) { return; }
                entry.target.classList.add('visible');
                entry.target.querySelectorAll('.counter').forEach(animateCount);
                io.unobserve(entry.target);
            });
        }, { threshold: 0.15 });
        items.forEach(function (el) { io.observe(el); });
    } else {
        items.forEach(function (el) { el.classList.add('visible'); });
    }

    // 5. Rotating word in the hero title
    var rot = document.querySelector('.rotator');
    if (rot && !reduceMotion) {
        var words = (rot.getAttribute('data-words') || '').split(',').filter(Boolean);
        var i = 0;
        if (words.length > 1) {
            setInterval(function () {
                rot.classList.add('out');
                setTimeout(function () {
                    i = (i + 1) % words.length;
                    rot.textContent = words[i];
                    rot.classList.remove('out');
                }, 300);
            }, 2400);
        }
    }
})();