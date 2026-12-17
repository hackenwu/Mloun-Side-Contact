/**
 * Mloun Side Contact - Frontend JavaScript
 *
 * @package Mloun_Side_Contact
 * @version 1.4.51
 */

(function () {
    'use strict';

    var SCROLL_SHOW_PX = 150;   // Back to Top appears once the page is scrolled 150 px
    var SCROLL_HIDE_PX = 120;   // ... and hides again below 120 px (30 px dead band: no flutter)
    var MOBILE_QUERY = '(max-width: 768px)';

    function isMobile() {
        return !!(window.matchMedia && window.matchMedia(MOBILE_QUERY).matches);
    }

    /**
     * True when `bar` is the phone bottom-bar layout: no `.mlsc-mobile-side`
     * class while the viewport is phone-width.
     *
     * That layout is a flat full-width row pinned to the bottom edge, so its
     * rules are the flat ones: the Fold / Unfold setting does not apply, and
     * Back to Top stays put instead of following the desktop scroll threshold.
     * The side rail keeps the desktop behaviour. Both places share this test so
     * the two layouts cannot drift apart again.
     */
    function isPhoneBottomBar(bar) {
        return !!bar && isMobile() && !bar.classList.contains('mlsc-mobile-side');
    }

    function currentY() {
        return window.pageYOffset || document.documentElement.scrollTop || 0;
    }

    function each(list, fn) {
        Array.prototype.forEach.call(list, fn);
    }

    /**
     * Swap the background colour on hover (per-button override).
     */
    function initHoverColors() {
        each(document.querySelectorAll('.mlsc .item-inner'), function (el) {
            if ('1' === el.getAttribute('data-mlsc-hover-bound')) {
                return;
            }
            el.setAttribute('data-mlsc-hover-bound', '1');

            var normal = el.style.background;
            var hover = el.getAttribute('data-hover');

            if (!hover || hover === normal) {
                return;
            }

            el.addEventListener('mouseenter', function () {
                el.style.background = hover;
            });

            el.addEventListener('mouseleave', function () {
                el.style.background = normal;
            });
        });
    }

    /**
     * Phone bottom bar: the bar is pinned to the bottom edge, so the end of the page
     * would sit underneath it. The cookie banner is fixed to the bottom edge as well.
     *
     * The reserved height goes on the FOOTER, not on <body>: padding on <body> shows
     * up as a blank band under the footer (a strip in the page background below the
     * footer's own background), while padding inside the footer keeps the footer's
     * background running all the way to the bottom edge. Themes without a footer
     * element fall back to <body>. The site's own padding is remembered and restored
     * when nothing needs the space any more.
     */
    var bodyPaddingBefore = null;
    var footerPaddingBefore = null;
    var footerInlineBefore = null;
    var footerTarget = null;

    /**
     * The footer element closest to the bottom of the document. Chosen by document
     * position (not by order in the selector list), so a blog post's
     * <footer class="entry-footer"> never wins over the real site footer.
     */
    function bottomFooter() {
        var list = document.querySelectorAll(
            'footer, #colophon, #footer, .site-footer, .footer-container, .elementor-location-footer, .wd-footer'
        );
        var best = null;
        var max = -1;

        each(list, function (el) {
            var rect = el.getBoundingClientRect();
            var bottom = rect.bottom + currentY();
            if (bottom > max) {
                max = bottom;
                best = el;
            }
        });

        return best;
    }

    /**
     * The box that actually paints the footer's bottom edge. Page-builder footers
     * (Woodmart + Elementor and friends) often keep the <footer> element itself
     * white and paint the visible background on an inner container, so padding on
     * the <footer> still showed a white band underneath — the padding has to go on
     * the painted container instead. Candidates: the footer itself plus every
     * descendant with a background colour or image. The one that reaches lowest
     * wins; ties go to the widest box, then the deepest one.
     */
    function footerPaintTarget(footer) {
        if (!footer) {
            return null;
        }

        var list = [footer].concat(Array.prototype.slice.call(footer.querySelectorAll('*')));
        var best = footer;
        var bestBottom = -Infinity;
        var bestWidth = -1;
        var bestDepth = -1;

        each(list, function (el) {
            var cs = window.getComputedStyle(el);
            var bg = cs.backgroundColor;
            var img = cs.backgroundImage;
            var painted = (bg && 'rgba(0, 0, 0, 0)' !== bg && 'transparent' !== bg) || (img && 'none' !== img);

            if (!painted) {
                return;
            }

            var rect = el.getBoundingClientRect();

            if (rect.height < 1 || rect.width < 1) {
                return;
            }

            var bottom = rect.bottom + currentY();
            var depth = 0;
            var p = el;

            while (p && p !== footer) {
                depth++;
                p = p.parentElement;
            }

            var better = false;

            if (bottom > bestBottom + 2) {
                better = true;
            } else if (Math.abs(bottom - bestBottom) <= 2) {
                better = rect.width > bestWidth + 2
                    || (Math.abs(rect.width - bestWidth) <= 2 && depth > bestDepth);
            }

            if (better) {
                best = el;
                bestBottom = bottom;
                bestWidth = rect.width;
                bestDepth = depth;
            }
        });

        return best;
    }

    function reserveBottomSpace() {
        var body = document.body;

        if (!body) {
            return;
        }

        if (null === bodyPaddingBefore) {
            bodyPaddingBefore = body.style.paddingBottom || '';
        }

        var bar = document.querySelector('.mlsc');
        var height = 0;

        // Only the full-width BOTTOM BAR needs the page padded underneath it.
        // A side rail — including "Same as desktop side rail" on a phone — hugs a
        // screen edge and must not add empty space at the end of the page.
        if (isPhoneBottomBar(bar) && 'none' !== window.getComputedStyle(bar).display) {
            height = bar.getBoundingClientRect().height;
        }

        // The cookie banner is deliberately NOT reserved here: it is a first-visit
        // overlay the visitor dismisses. Padding the page/footer for it only showed
        // a blank band under the footer (or stretched the footer with empty space),
        // so it simply floats over the page like any cookie notice.
        // Only the permanent phone bottom bar above gets the reserved space.

        var extra = height > 0 ? Math.round(height) + 8 : 0;

        if (null === footerTarget) {
            var footerEl = bottomFooter();

            // Pad the box that paints the footer background (it may be an inner
            // container); fall back to the <footer> element itself.
            footerTarget = footerEl ? (footerPaintTarget(footerEl) || footerEl) : false;
        }

        if (footerTarget) {
            if (null === footerPaddingBefore) {
                footerPaddingBefore = parseFloat(window.getComputedStyle(footerTarget).paddingBottom) || 0;
                footerInlineBefore = footerTarget.style.paddingBottom || '';
            }

            // Keep <body> clean: padding there is what showed as a blank band.
            body.style.paddingBottom = bodyPaddingBefore;
            footerTarget.style.paddingBottom = extra > 0
                ? (footerPaddingBefore + extra) + 'px'
                : footerInlineBefore;
            return;
        }

        body.style.paddingBottom = extra > 0
            ? extra + 'px'
            : bodyPaddingBefore;
    }

    /**
     * Height of the cookie banner when it is currently on screen, else 0.
     */
    function cookieVisibleHeight() {
        var banner = document.querySelector('.mlsc-cookie');

        if (!banner || !document.documentElement.classList.contains('mlsc-cookie-open')) {
            return 0;
        }

        if ('none' === window.getComputedStyle(banner).display) {
            return 0;
        }

        return Math.ceil(banner.getBoundingClientRect().height);
    }

    /**
     * Fold / unfold: one button that reveals or hides the whole channel list.
     */
    function initFold() {
        each(document.querySelectorAll('.mlsc [data-mlsc-toggle]'), function (btn) {
            if ('1' === btn.getAttribute('data-mlsc-fold-bound')) {
                return;
            }
            btn.setAttribute('data-mlsc-fold-bound', '1');

            btn.addEventListener('click', function (event) {
                event.preventDefault();

                var bar = btn.closest('.mlsc');
                if (!bar) {
                    return;
                }

                var isOpen = bar.classList.contains('mlsc-open');
                bar.classList.toggle('mlsc-open', !isOpen);
                bar.classList.toggle('mlsc-collapsed', isOpen);
                btn.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            });
        });
    }

    /**
     * Back to Top. On click it locks itself out of the DOM flow until the page is
     * back at the top, so no scroll event, resize or second initialisation can
     * flash it on again.
     */
    function initBackToTop() {
        var bars = [];

        each(document.querySelectorAll('.mlsc'), function (bar) {
            if (!bar.querySelector('li.mlsc-totop-item')) {
                return;
            }
            if ('1' === bar.getAttribute('data-mlsc-totop-init')) {
                return;
            }
            bar.setAttribute('data-mlsc-totop-init', '1');
            bars.push(bar);
        });

        if (!bars.length) {
            return;
        }

        var items = [];
        each(bars, function (bar) {
            each(bar.querySelectorAll('li.mlsc-totop-item'), function (li) {
                items.push(li);
            });
        });

        var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var hiding = false;
        var shown = false;
        var lastY = currentY();

        // Every bar renders one layout, so "any bar is the phone bottom bar" is
        // the answer for the whole instance.
        function phoneBottomBar() {
            var pinned = false;
            each(bars, function (bar) {
                if (isPhoneBottomBar(bar)) {
                    pinned = true;
                }
            });
            return pinned;
        }

        function setLocked(locked) {
            each(bars, function (bar) {
                if (locked) {
                    bar.classList.add('mlsc-totop-locked');
                } else {
                    bar.classList.remove('mlsc-totop-locked');
                }
            });
        }

        // Never write the class twice in a row: a redundant add restarts the
        // fade-in animation and reads as a flicker.
        function setVisible(want) {
            if (want === shown) {
                return;
            }
            shown = want;
            each(items, function (li) {
                if (want) {
                    li.classList.add('is-visible');
                } else {
                    li.classList.remove('is-visible');
                }
            });
        }

        function update() {
            var y = currentY();

            // Phone bottom bar: Back to Top belongs to the flat row and is always
            // shown, so it never follows the scroll threshold. Any lock a previous
            // tap left behind is cleared here too, otherwise the button could stay
            // hidden for good on a control that is meant to be permanent.
            if (phoneBottomBar()) {
                hiding = false;
                setLocked(false);
                setVisible(true);
                lastY = y;
                return;
            }

            // The side rail - on phones and on desktop alike - runs the shared
            // threshold calculation below.

            if (hiding) {
                var movedDown = y > lastY + 8;

                if (y <= 2 || movedDown) {
                    hiding = false;
                    setLocked(false);
                } else {
                    // Locked: touch nothing at all.
                    lastY = y;
                    return;
                }
            }

            // Fixed pixel threshold (no longer a share of the page height): the arrow
            // shows at 150 px of scroll and only hides again below 120 px, so the
            // 30 px dead band keeps it from fluttering around the line.
            var want = shown
                ? (y > SCROLL_HIDE_PX)
                : (y >= SCROLL_SHOW_PX);

            setVisible(want);
            lastY = y;
        }

        function scrollToTop() {
            if (reduced || !('scrollBehavior' in document.documentElement.style)) {
                window.scrollTo(0, 0);
                return;
            }
            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        each(items, function (li) {
            var trigger = li.querySelector('[data-mlsc-totop]');
            if (!trigger || '1' === trigger.getAttribute('data-mlsc-top-bound')) {
                return;
            }
            trigger.setAttribute('data-mlsc-top-bound', '1');

            trigger.addEventListener('click', function (event) {
                event.preventDefault();

                // The phone bottom bar keeps Back to Top visible, so hiding it for
                // the duration of the scroll would only read as a flicker on a
                // control that is meant to be permanent.
                if (phoneBottomBar()) {
                    scrollToTop();
                    return;
                }

                // Side rail: lock the button out until the page is back at the top,
                // so no scroll race can flash it on again.
                hiding = true;
                lastY = currentY();
                setLocked(true);
                setVisible(false);

                scrollToTop();
            });

            trigger.addEventListener('keydown', function (event) {
                if ('Enter' === event.key || ' ' === event.key) {
                    event.preventDefault();
                    trigger.click();
                }
            });
        });

        var passive = false;
        try {
            window.addEventListener('test-passive', null, Object.defineProperty({}, 'passive', {
                get: function () {
                    passive = true;
                    return true;
                }
            }));
        } catch (err) {
            passive = false;
        }

        window.addEventListener('scroll', update, passive ? { passive: true } : false);
        window.addEventListener('resize', update);
        update();
    }

    /* ------------------------------------------------------------------
     * Cookie consent banner (Step 3 in the settings screen).
     *
     * The markup is printed for every visit; this controller decides whether the
     * visitor still has to choose (no stored consent, old consent version, or
     * expired) and remembers the choice in a cookie + localStorage.
     * ------------------------------------------------------------------ */

    var COOKIE_CONSENT_NAME = 'mlsc_consent';

    function consentRead() {
        var raw = '';
        var parts = (document.cookie || '').split(';');
        var i;

        for (i = 0; i < parts.length; i++) {
            var part = parts[i].replace(/^\s+/, '');
            if (0 === part.indexOf(COOKIE_CONSENT_NAME + '=')) {
                raw = part.substring(COOKIE_CONSENT_NAME.length + 1);
            }
        }

        if (raw) {
            try {
                var decoded = JSON.parse(window.atob(decodeURIComponent(raw)));
                if (decoded && 'object' === typeof decoded) {
                    return decoded;
                }
            } catch (e) { /* fall through to localStorage */ }
        }

        try {
            var local = window.localStorage ? window.localStorage.getItem(COOKIE_CONSENT_NAME) : '';
            if (local) {
                var parsed = JSON.parse(local);
                if (parsed && 'object' === typeof parsed) {
                    return parsed;
                }
            }
        } catch (e) { /* nothing stored or blocked */ }

        return null;
    }

    function consentWrite(version, analytics, marketing, days) {
        var payload = {
            v: version,
            a: analytics ? 1 : 0,
            m: marketing ? 1 : 0,
            ts: Math.round(Date.now() / 1000)
        };
        var json = JSON.stringify(payload);

        try {
            var encoded = encodeURIComponent(window.btoa(json));
            var age = Math.max(1, days) * 86400;
            document.cookie = COOKIE_CONSENT_NAME + '=' + encoded
                + '; max-age=' + age + '; path=/; SameSite=Lax'
                + (0 === window.location.protocol.indexOf('https') ? '; Secure' : '');
        } catch (e) { /* cookie blocked: localStorage still remembers */ }

        try {
            if (window.localStorage) {
                window.localStorage.setItem(COOKIE_CONSENT_NAME, json);
            }
        } catch (e) { /* private mode */ }
    }

    /**
     * Tells the page (and Google Consent Mode) what the visitor picked.
     */
    function consentSignal(consent) {
        var detail = {
            necessary: 1,
            analytics: consent && (consent.a || consent.analytics) ? 1 : 0,
            marketing: consent && (consent.m || consent.marketing) ? 1 : 0
        };
        var event;

        try {
            event = new CustomEvent('mlsc:consent', { detail: detail });
        } catch (e) {
            event = document.createEvent('CustomEvent');
            event.initCustomEvent('mlsc:consent', false, false, detail);
        }

        document.dispatchEvent(event);

        if ('function' === typeof window.gtag) {
            window.gtag('consent', 'update', {
                analytics_storage: detail.analytics ? 'granted' : 'denied',
                ad_storage: detail.marketing ? 'granted' : 'denied',
                ad_user_data: detail.marketing ? 'granted' : 'denied',
                ad_personalization: detail.marketing ? 'granted' : 'denied'
            });
        }
    }

    function initCookieBanner() {
        var banner = document.querySelector('.mlsc-cookie');

        if (!banner || '1' === banner.getAttribute('data-mlsc-cookie-init')) {
            return;
        }
        banner.setAttribute('data-mlsc-cookie-init', '1');

        var root = document.documentElement;
        var version = parseInt(banner.getAttribute('data-version'), 10) || 1;
        var expire = parseInt(banner.getAttribute('data-expire'), 10) || 180;
        var hideMobile = '1' === banner.getAttribute('data-hide-mobile');
        var position = banner.getAttribute('data-position') || 'bottom-bar';
        var topAnchored = 0 === position.indexOf('top');
        var reopen = document.querySelector('.mlsc-cookie-reopen');

        /**
         * Phone bottom-bar layout: the contact bar is pinned to the bottom edge and
         * the notice sits directly above it, instead of pushing the bar up.
         */
        function isAboveBar() {
            var bar = document.querySelector('.mlsc');

            return !topAnchored
                && isPhoneBottomBar(bar)
                && 'none' !== window.getComputedStyle(bar).display;
        }

        function updateOffset() {
            if (!root.classList.contains('mlsc-cookie-open')) {
                return;
            }

            if (topAnchored) {
                // A bar at the top never pushes the contact bar (which hangs from
                // the bottom edge), so there is nothing to reserve.
                root.classList.remove('mlsc-cookie-abovebar');
                root.style.removeProperty('--mlsc-cookie-bar-h');
                root.style.setProperty('--mlsc-cookie-h', '0px');
            } else if (isAboveBar()) {
                root.classList.add('mlsc-cookie-abovebar');
                root.style.removeProperty('--mlsc-cookie-h');
                root.style.removeProperty('--mlsc-cookie-bar-bottom');
                root.style.setProperty('--mlsc-cookie-bar-h', Math.ceil(document.querySelector('.mlsc').getBoundingClientRect().height) + 'px');
            } else {
                root.classList.remove('mlsc-cookie-abovebar');
                root.style.removeProperty('--mlsc-cookie-bar-h');

                var h = Math.ceil(banner.getBoundingClientRect().height);
                var bar = document.querySelector('.mlsc');

                if (bar && !bar.classList.contains('mlsc-centered')) {
                    // Read the bar bottom with the open class off: with it on and both
                    // variables unset the calc() rule already resolves to 0.
                    root.classList.remove('mlsc-cookie-open');
                    var base = parseFloat(window.getComputedStyle(bar).bottom);
                    root.classList.add('mlsc-cookie-open');
                    if (!isNaN(base)) {
                        root.style.setProperty('--mlsc-cookie-bar-bottom', Math.max(0, Math.round(base)) + 'px');
                    }
                }

                root.style.setProperty('--mlsc-cookie-h', h + 'px');
            }

            reserveBottomSpace();
        }

        function showBanner() {
            banner.classList.add('mlsc-cookie-visible');
            root.classList.add('mlsc-cookie-open');
            if (reopen) {
                reopen.hidden = true;
            }
            updateOffset();
        }

        function hideBanner() {
            banner.classList.remove('mlsc-cookie-visible');
            root.classList.remove('mlsc-cookie-open');
            root.classList.remove('mlsc-cookie-abovebar');
            root.style.removeProperty('--mlsc-cookie-h');
            root.style.removeProperty('--mlsc-cookie-bar-bottom');
            root.style.removeProperty('--mlsc-cookie-bar-h');
            if (reopen) {
                reopen.hidden = false;
            }
            reserveBottomSpace();
        }

        function saveChoice(analytics, marketing) {
            consentWrite(version, analytics, marketing, expire);
            consentSignal({ a: analytics, m: marketing });
            hideBanner();
        }

        var stored = consentRead();
        var fresh = !!stored
            && (parseInt(stored.v, 10) === version)
            && (!stored.ts || ((Date.now() / 1000) - stored.ts) < (expire * 86400));

        if (fresh) {
            consentSignal(stored);
            if (reopen) {
                reopen.hidden = false;
            }
        } else if (!(hideMobile && isMobile())) {
            showBanner();
        }

        banner.addEventListener('click', function (event) {
            var target = event.target;
            var btn = target && target.closest ? target.closest('[data-mlsc-cookie]') : null;

            if (!btn || !banner.contains(btn)) {
                return;
            }

            var action = btn.getAttribute('data-mlsc-cookie');

            if ('accept' === action) {
                saveChoice(1, 1);
            } else if ('reject' === action) {
                saveChoice(0, 0);
            } else if ('customize' === action) {
                var prefs = banner.querySelector('.mlsc-cookie-prefs');
                if (prefs) {
                    if (prefs.hasAttribute('hidden')) {
                        prefs.removeAttribute('hidden');
                    } else {
                        prefs.setAttribute('hidden', '');
                    }
                    btn.setAttribute('aria-expanded', prefs.hasAttribute('hidden') ? 'false' : 'true');
                    updateOffset();
                }
            } else if ('save' === action) {
                var analytics = banner.querySelector('[data-mlsc-pref="analytics"]');
                var marketing = banner.querySelector('[data-mlsc-pref="marketing"]');
                saveChoice(analytics && analytics.checked ? 1 : 0, marketing && marketing.checked ? 1 : 0);
            }
        });

        if (reopen) {
            reopen.addEventListener('click', function (event) {
                // The reopen control is an <a href="#">: keep the page from jumping up.
                event.preventDefault();
                showBanner();
            });
        }

        window.addEventListener('resize', updateOffset);
    }

    function boot() {
        initHoverColors();
        initFold();
        initBackToTop();
        initCookieBanner();
        reserveBottomSpace();

        window.addEventListener('resize', reserveBottomSpace);

        // Fonts and images settle after load and can change the bar height.
        window.setTimeout(reserveBottomSpace, 300);
    }

    if ('loading' === document.readyState) {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }

    // A second copy of this file (or a theme re-running scripts) must not create a
    // second controller for the same elements — re-run harmlessly, guards decide.
    document.addEventListener('mlsc-boot', boot);
})();
