/* =========================================================
   Mama Njeri Kitchen - Main JavaScript
   Navigation, menu tabs, gallery lightbox, testimonials
   slider, opening-hours status and form validation.
   ========================================================= */

'use strict';

/* Opening hours in minutes from midnight. Key = JS day (0 = Sunday). */
const OPENING_HOURS = {
    0: { open: 12 * 60, close: 21 * 60 },
    1: { open: 10 * 60, close: 22 * 60 },
    2: { open: 10 * 60, close: 22 * 60 },
    3: { open: 10 * 60, close: 22 * 60 },
    4: { open: 10 * 60, close: 22 * 60 },
    5: { open: 10 * 60, close: 23 * 60 },
    6: { open: 10 * 60, close: 23 * 60 }
};
const LAST_BOOKING_BEFORE_CLOSE = 60; // minutes

const $ = (sel, ctx = document) => ctx.querySelector(sel);
const $$ = (sel, ctx = document) => [...ctx.querySelectorAll(sel)];

document.addEventListener('DOMContentLoaded', () => {
    initNavigation();
    initMenuTabs();
    initOpeningHours();
    initGallery();
    initSlider();
    initReveal();
    initReservationForm();
    initContactForm();
    $('#year').textContent = new Date().getFullYear();
});

/* ---------------- Navigation ---------------- */
function initNavigation() {
    const header = $('#siteHeader');
    const toggle = $('#navToggle');
    const menu = $('#navMenu');
    const backToTop = $('#backToTop');
    const links = $$('.nav-link');
    const sections = links.map(l => $(l.getAttribute('href'))).filter(Boolean);

    toggle.addEventListener('click', () => {
        const open = menu.classList.toggle('open');
        toggle.classList.toggle('open', open);
        toggle.setAttribute('aria-expanded', open);
    });

    // Close mobile menu when a link is clicked
    $$('a', menu).forEach(a => a.addEventListener('click', () => {
        menu.classList.remove('open');
        toggle.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
    }));

    const onScroll = () => {
        const y = window.scrollY;
        header.classList.toggle('scrolled', y > 50);
        backToTop.classList.toggle('show', y > 600);

        // Highlight current section in the nav
        let current = sections[0];
        sections.forEach(sec => { if (y >= sec.offsetTop - 120) current = sec; });
        links.forEach(l => l.classList.toggle('active', l.getAttribute('href') === '#' + current.id));
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();
}

/* ---------------- Menu tabs ---------------- */
function initMenuTabs() {
    const tabs = $$('.tab-btn');
    tabs.forEach(tab => tab.addEventListener('click', () => {
        tabs.forEach(t => {
            const active = t === tab;
            t.classList.toggle('active', active);
            t.setAttribute('aria-selected', active);
            const panel = $('#' + t.dataset.target);
            panel.hidden = !active;
            panel.classList.toggle('active', active);
        });
    }));
}

/* ---------------- Opening hours ---------------- */
function initOpeningHours() {
    const now = new Date();
    const day = now.getDay();
    const mins = now.getHours() * 60 + now.getMinutes();
    const today = OPENING_HOURS[day];
    const status = $('#openStatus');

    const row = $(`#hoursTable tr[data-day="${day}"]`);
    if (row) row.classList.add('today');

    if (mins >= today.open && mins < today.close) {
        status.textContent = `We're open now · closes at ${formatTime(today.close)}`;
        status.classList.add('is-open');
    } else {
        const opensToday = mins < today.open;
        const next = opensToday ? today : OPENING_HOURS[(day + 1) % 7];
        status.textContent = `Closed now · opens ${opensToday ? 'today' : 'tomorrow'} at ${formatTime(next.open)}`;
        status.classList.add('is-closed');
    }
}

function formatTime(totalMins) {
    let h = Math.floor(totalMins / 60);
    const m = String(totalMins % 60).padStart(2, '0');
    const suffix = h >= 12 ? 'PM' : 'AM';
    h = h % 12 || 12;
    return `${h}:${m} ${suffix}`;
}

/* ---------------- Gallery lightbox ---------------- */
function initGallery() {
    const items = $$('.gallery-item');
    const lb = $('#lightbox');
    const img = $('#lbImage');
    const caption = $('#lbCaption');
    let index = 0;
    let lastFocus = null;

    const show = i => {
        index = (i + items.length) % items.length;
        const src = $('img', items[index]);
        img.src = src.src;
        img.alt = src.alt;
        caption.textContent = src.alt;
    };
    const open = i => { lastFocus = document.activeElement; show(i); lb.hidden = false; document.body.style.overflow = 'hidden'; $('#lbClose').focus(); };
    const close = () => { lb.hidden = true; document.body.style.overflow = ''; if (lastFocus) lastFocus.focus(); };

    items.forEach((item, i) => item.addEventListener('click', () => open(i)));
    $('#lbClose').addEventListener('click', close);
    $('#lbPrev').addEventListener('click', () => show(index - 1));
    $('#lbNext').addEventListener('click', () => show(index + 1));
    lb.addEventListener('click', e => { if (e.target === lb) close(); });
    document.addEventListener('keydown', e => {
        if (lb.hidden) return;
        if (e.key === 'Escape') close();
        if (e.key === 'ArrowLeft') show(index - 1);
        if (e.key === 'ArrowRight') show(index + 1);
    });
}

/* ---------------- Testimonials slider ---------------- */
function initSlider() {
    const slides = $$('.testimonial');
    const dotsWrap = $('#sliderDots');
    let current = 0;
    let timer;

    slides.forEach((_, i) => {
        const dot = document.createElement('button');
        dot.setAttribute('aria-label', `Show testimonial ${i + 1}`);
        dot.addEventListener('click', () => { go(i); restart(); });
        dotsWrap.appendChild(dot);
    });
    const dots = $$('button', dotsWrap);

    function go(i) {
        current = (i + slides.length) % slides.length;
        slides.forEach((s, n) => s.classList.toggle('active', n === current));
        dots.forEach((d, n) => d.classList.toggle('active', n === current));
    }
    function restart() { clearInterval(timer); timer = setInterval(() => go(current + 1), 6000); }

    $('#prevSlide').addEventListener('click', () => { go(current - 1); restart(); });
    $('#nextSlide').addEventListener('click', () => { go(current + 1); restart(); });
    const slider = $('#testimonialSlider');
    slider.addEventListener('mouseenter', () => clearInterval(timer));
    slider.addEventListener('mouseleave', restart);

    go(0);
    restart();
}

/* ---------------- Scroll reveal ---------------- */
function initReveal() {
    const els = $$('.section-header, .service-card, .menu-item, .offer-card, .about-grid > *, .contact-grid > *');
    if (!('IntersectionObserver' in window)) return;
    els.forEach(el => el.classList.add('reveal'));
    const io = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) { entry.target.classList.add('visible'); io.unobserve(entry.target); }
        });
    }, { threshold: 0.15 });
    els.forEach(el => io.observe(el));
}

/* =========================================================
   FORM VALIDATION HELPERS
   ========================================================= */
const PATTERNS = {
    name: /^[A-Za-z][A-Za-z\s'.-]{1,59}$/,
    email: /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/,
    // Kenyan mobile numbers: 07xx / 01xx or +2547xx / +2541xx
    phone: /^(?:\+254|254|0)(7|1)\d{8}$/
};

function setError(input, message) {
    const group = input.closest('.form-group');
    group.classList.add('invalid');
    group.classList.remove('valid');
    $('.error-msg', group).textContent = message;
    input.setAttribute('aria-invalid', 'true');
    return false;
}

function setValid(input) {
    const group = input.closest('.form-group');
    group.classList.remove('invalid');
    group.classList.add('valid');
    $('.error-msg', group).textContent = '';
    input.removeAttribute('aria-invalid');
    return true;
}

function toISODate(d) {
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
}

function showAlert(el, type, message) {
    el.className = 'form-alert ' + type;
    el.innerHTML = message;
    el.hidden = false;
}

/**
 * Sends a form to its PHP handler with fetch and expects a JSON reply.
 * Falls back to a clear message when the page is opened without a PHP server.
 */
async function submitForm(form, alertEl, button, successBuilder) {
    if (location.protocol === 'file:') {
        showAlert(alertEl, 'error',
            'The form is valid, but saving needs PHP and MySQL. Start Apache and MySQL in XAMPP and open the site at <strong>http://localhost/restaurant/</strong>.');
        return;
    }
    const original = button.textContent;
    button.disabled = true;
    button.textContent = 'Sending...';
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
        });
        const data = await response.json();
        if (data.success) {
            showAlert(alertEl, 'success', successBuilder(data));
            form.reset();
            $$('.form-group', form).forEach(g => g.classList.remove('valid', 'invalid'));
        } else {
            const details = data.errors ? '<br>' + Object.values(data.errors).join('<br>') : '';
            showAlert(alertEl, 'error', (data.message || 'Something went wrong.') + details);
        }
    } catch (err) {
        showAlert(alertEl, 'error', 'Could not reach the server. Please check that Apache and MySQL are running in XAMPP, then try again.');
    } finally {
        button.disabled = false;
        button.textContent = original;
    }
}

/* ---------------- Reservation form ---------------- */
function initReservationForm() {
    const form = $('#reservationForm');
    const f = {
        name: $('#fullName'), email: $('#email'), phone: $('#phone'),
        guests: $('#guests'), date: $('#resDate'), time: $('#resTime'),
        requests: $('#requests')
    };

    // No past dates; bookings up to 90 days ahead
    const today = new Date();
    const maxDate = new Date();
    maxDate.setDate(today.getDate() + 90);
    f.date.min = toISODate(today);
    f.date.max = toISODate(maxDate);

    // "Book This Offer" buttons pre-select the occasion
    $$('[data-occasion]').forEach(btn => btn.addEventListener('click', () => {
        $('#occasion').value = btn.dataset.occasion;
    }));

    const validators = {
        name: () => {
            const v = f.name.value.trim();
            if (!v) return setError(f.name, 'Please enter your full name.');
            if (!PATTERNS.name.test(v)) return setError(f.name, 'Use letters only (2–60 characters).');
            return setValid(f.name);
        },
        email: () => {
            const v = f.email.value.trim();
            if (!v) return setError(f.email, 'Please enter your email address.');
            if (!PATTERNS.email.test(v)) return setError(f.email, 'Enter a valid email, e.g. name@example.com.');
            return setValid(f.email);
        },
        phone: () => {
            const v = f.phone.value.replace(/[\s-]/g, '');
            if (!v) return setError(f.phone, 'Please enter your phone number.');
            if (!PATTERNS.phone.test(v)) return setError(f.phone, 'Enter a valid Kenyan number, e.g. 0712345678 or +254712345678.');
            return setValid(f.phone);
        },
        guests: () => {
            const n = Number(f.guests.value);
            if (!Number.isInteger(n) || n < 1 || n > 20) return setError(f.guests, 'Guests must be between 1 and 20.');
            return setValid(f.guests);
        },
        date: () => {
            const v = f.date.value;
            if (!v) return setError(f.date, 'Please choose a date.');
            if (v < f.date.min) return setError(f.date, 'The date cannot be in the past.');
            if (v > f.date.max) return setError(f.date, 'Bookings are open up to 90 days ahead.');
            return setValid(f.date);
        },
        time: () => {
            const v = f.time.value;
            if (!v) return setError(f.time, 'Please choose a time.');
            if (!f.date.value) return setError(f.time, 'Choose a date first.');
            const [h, m] = v.split(':').map(Number);
            const mins = h * 60 + m;
            const day = new Date(f.date.value + 'T00:00').getDay();
            const hours = OPENING_HOURS[day];
            const last = hours.close - LAST_BOOKING_BEFORE_CLOSE;
            if (mins < hours.open || mins > last) {
                return setError(f.time, `On this day we take bookings from ${formatTime(hours.open)} to ${formatTime(last)}.`);
            }
            if (f.date.value === toISODate(new Date())) {
                const now = new Date();
                if (mins <= now.getHours() * 60 + now.getMinutes()) return setError(f.time, 'That time has already passed today.');
            }
            return setValid(f.time);
        },
        requests: () => {
            if (f.requests.value.length > 500) return setError(f.requests, 'Maximum 500 characters.');
            return setValid(f.requests);
        }
    };

    // Live validation as the user leaves each field
    Object.entries(f).forEach(([key, input]) => {
        input.addEventListener('blur', validators[key]);
        input.addEventListener('input', () => {
            if (input.closest('.form-group').classList.contains('invalid')) validators[key]();
        });
    });
    f.date.addEventListener('change', () => { if (f.time.value) validators.time(); });

    form.addEventListener('submit', e => {
        e.preventDefault();
        const results = Object.values(validators).map(fn => fn());
        const alertEl = $('#resAlert');
        if (results.includes(false)) {
            showAlert(alertEl, 'error', 'Please correct the highlighted fields.');
            $('.form-group.invalid input, .form-group.invalid textarea', form)?.focus();
            return;
        }
        submitForm(form, alertEl, $('#resSubmit'), data =>
            `<strong>Asante!</strong> ${data.message}<br>Your reference: <strong>${data.reference}</strong>`);
    });
}

/* ---------------- Contact form ---------------- */
function initContactForm() {
    const form = $('#contactForm');
    const f = { name: $('#cName'), email: $('#cEmail'), subject: $('#cSubject'), message: $('#cMessage') };

    const validators = {
        name: () => PATTERNS.name.test(f.name.value.trim()) ? setValid(f.name) : setError(f.name, 'Please enter your name (letters only).'),
        email: () => PATTERNS.email.test(f.email.value.trim()) ? setValid(f.email) : setError(f.email, 'Please enter a valid email address.'),
        subject: () => f.subject.value.trim().length >= 3 ? setValid(f.subject) : setError(f.subject, 'Subject must be at least 3 characters.'),
        message: () => {
            const len = f.message.value.trim().length;
            if (len < 10) return setError(f.message, 'Message must be at least 10 characters.');
            if (len > 1000) return setError(f.message, 'Maximum 1000 characters.');
            return setValid(f.message);
        }
    };
    Object.entries(f).forEach(([key, input]) => input.addEventListener('blur', validators[key]));

    form.addEventListener('submit', e => {
        e.preventDefault();
        const results = Object.values(validators).map(fn => fn());
        const alertEl = $('#contactAlert');
        if (results.includes(false)) {
            showAlert(alertEl, 'error', 'Please correct the highlighted fields.');
            return;
        }
        submitForm(form, alertEl, $('button[type="submit"]', form), data => data.message);
    });
}
