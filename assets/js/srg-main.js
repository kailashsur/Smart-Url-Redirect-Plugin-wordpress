// ===== SRG Redirect Capture (DO NOT REMOVE) =====
(function () {
    var params = new URLSearchParams(window.location.search);
    if (params.has('redirect')) {
        // store redirect globally
        window.__SRG_REDIRECT__ = params.get('redirect');

        // remove query param from URL
        window.history.replaceState(
            {},
            document.title,
            window.location.pathname
        );
    }
})();



// srg-main.js - Smart Redirect Generator behavior
(function () {
    'use strict';

    // Safely read srgData localized from PHP
    var defaultSeconds = (window.srgData && srgData.countdown) ? parseInt(srgData.countdown, 10) : 12;
    var finalAfterFooter = (window.srgData && srgData.final_after_footer) ? !!srgData.final_after_footer : true;

    // Helper: attach the flow to a container DOM element
    function attachFlow(container, opts) {
        if (!container) return;
        if (container.getAttribute('data-srg-initialized') === '1') return;
        container.setAttribute('data-srg-initialized', '1');

        var redirect = opts.redirect || container.getAttribute('data-srg-redirect') || null;
        var seconds = opts.seconds || parseInt(container.getAttribute('data-srg-seconds'), 10) || defaultSeconds;

        // build markup
        var genBtn = document.createElement('button');
        genBtn.type = 'button';
        genBtn.className = 'srg-btn srg-generate-btn';
        genBtn.textContent = 'Generate Download Link';

        var countdownWrap = document.createElement('div');
        countdownWrap.className = 'srg-countdown-wrapper srg-fade';
        countdownWrap.style.display = 'none';
        var svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('viewBox', '0 0 120 120');
        svg.classList.add('srg-timer');
        var bgcircle = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        bgcircle.setAttribute('cx', '60');
        bgcircle.setAttribute('cy', '60');
        bgcircle.setAttribute('r', '54');
        bgcircle.setAttribute('stroke', '#e6e6e6');
        bgcircle.setAttribute('stroke-width', '8');
        bgcircle.setAttribute('fill', 'none');
        var prog = document.createElementNS('http://www.w3.org/2000/svg', 'circle');
        prog.setAttribute('cx', '60');
        prog.setAttribute('cy', '60');
        prog.setAttribute('r', '54');
        prog.setAttribute('stroke', '#2196F3');
        prog.setAttribute('stroke-width', '8');
        prog.setAttribute('fill', 'none');
        prog.setAttribute('stroke-linecap', 'round');
        prog.setAttribute('stroke-dasharray', '339.292');
        prog.setAttribute('stroke-dashoffset', '0');
        prog.setAttribute('transform', 'rotate(-90 60 60)');
        svg.appendChild(bgcircle);
        svg.appendChild(prog);
        countdownWrap.appendChild(svg);

        var timeText = document.createElement('div');
        timeText.className = 'srg-time-text';
        timeText.textContent = seconds;
        countdownWrap.appendChild(timeText);

        var bottomBtn = document.createElement('button');
        bottomBtn.type = 'button';
        bottomBtn.className = 'srg-btn srg-bottom-btn';
        bottomBtn.style.display = 'none';
        bottomBtn.style.marginTop = '14px';
        bottomBtn.textContent = 'Go to bottom';

        // Append elements to container
        container.appendChild(genBtn);
        container.appendChild(countdownWrap);
        container.appendChild(bottomBtn);

        // Behavior
        genBtn.addEventListener('click', function () {
            genBtn.style.display = 'none';
            countdownWrap.style.display = 'flex';
            // trigger fade-in
            setTimeout(function () {
                countdownWrap.classList.add('srg-visible');
            }, 30);

            var total = 339.292;
            var elapsed = 0;
            timeText.textContent = seconds;
            prog.style.strokeDashoffset = 0;

            var interval = setInterval(function () {
                elapsed++;
                var remain = seconds - elapsed;
                if (remain < 0) remain = 0;
                timeText.textContent = remain;

                var offset = (total / seconds) * elapsed;
                prog.style.strokeDashoffset = offset;

                if (elapsed >= seconds) {
                    clearInterval(interval);
                    timeText.textContent = '0';
                    bottomBtn.style.display = 'inline-block';
                    setTimeout(function () {
                        bottomBtn.classList.add('srg-visible');
                    }, 30);
                }
            }, 1000);
        });

        bottomBtn.addEventListener('click', function () {
            // smooth scroll to bottom of document (past footer)
            window.scrollTo({
                top: document.documentElement.scrollHeight,
                behavior: 'smooth'
            });

            // reveal final button after short delay; also trigger custom event
            setTimeout(function () {
                revealFinalButton(redirect);
                var evt = new CustomEvent('srg_reached_bottom', { detail: { redirect: redirect } });
                document.dispatchEvent(evt);
            }, 1200);
        });
    }

    // Reveal final button (used by both shortcode and automatic flow)
    function revealFinalButton(redirect) {
        // If final button exists in footer (rendered by PHP), set its data-link and show it
        var finalBtn = document.getElementById('srg-final-btn');
        if (finalBtn) {
            if (redirect) {
                finalBtn.setAttribute('data-link', redirect);
            } else {
                // fallback: try read redirect param from URL
                var r = window.__SRG_REDIRECT__;
if (r) finalBtn.setAttribute('data-link', r);

            }
            finalBtn.style.display = 'inline-block';
            finalBtn.classList.add('srg-visible');
            // Optionally scroll final button into view a bit
            try {
                finalBtn.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } catch (e) {
                // ignore
            }
        } else {
            // If no final button printed after footer, maybe the flow expects a final button after content.
            // Some shortcodes may append their own final button; we try to locate .srg-final (if any).
            var finals = document.querySelectorAll('.srg-final');
            if (finals.length) {
                finals.forEach(function (fb) {
                    if (redirect) fb.setAttribute('data-link', redirect);
                    fb.style.display = 'inline-block';
                    fb.classList.add('srg-visible');
                });
            }
        }
    }

    // Bind click for final button to open new tab
    document.addEventListener('click', function (e) {
        var target = e.target;
        if (target && target.id === 'srg-final-btn') {
            var link = target.getAttribute('data-link') || null;
            if (link) {
                window.open(link, '_blank', 'noopener,noreferrer');
            }
        }
        // also support other final buttons with class .srg-final-btn
        if (target && target.classList && target.classList.contains('srg-final-btn')) {
            var link2 = target.getAttribute('data-link') || null;
            if (link2) {
                window.open(link2, '_blank', 'noopener,noreferrer');
            }
        }
    });

    // Auto-initialize automatic container (injected by PHP when redirect param present)
    document.addEventListener('DOMContentLoaded', function () {
        // todo:
        // Hide redirect query parameter from browser URL (AdSense-safe)
    // ===== SRG Redirect Capture + Clean (REQUIRED) =====
(function () {
    var params = new URLSearchParams(window.location.search);
    if (params.has('redirect')) {
        // 1️⃣ store redirect safely
        window.__SRG_REDIRECT__ = params.get('redirect');

        // 2️⃣ clean URL (remove query param)
        window.history.replaceState(
            {},
            document.title,
            window.location.pathname
        );
    }
})();



        var injected = document.getElementById('srg-container');
        if (injected) {
            var redirect = injected.getAttribute('data-srg-redirect') 
    || window.__SRG_REDIRECT__ 
    || null;

            attachFlow(injected, { redirect: redirect, seconds: defaultSeconds });
        }

        // Initialize shortcode containers
        var scs = document.querySelectorAll('.srg-shortcode');
        if (scs && scs.length) {
            scs.forEach(function (node) {
                var redirect = node.getAttribute('data-srg-redirect') || null;
                var seconds = node.getAttribute('data-srg-seconds') ? parseInt(node.getAttribute('data-srg-seconds'), 10) : defaultSeconds;
                attachFlow(node, { redirect: redirect, seconds: seconds });
            });
        }
    });

})();
