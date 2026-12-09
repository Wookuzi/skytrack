// ---------------------------------------------------------------------------
// SkyTrack Shop – JavaScript na strani odjemalca.
//
// 1. Mobilni meni
// 2. Validacija obrazcev (obrazci z atributom data-validate)
// 3. Moč gesla, prikaz gesla, preverjanje ujemanja gesel
// 4. Potrditev nevarnih dejanj (obrazci z atributom data-confirm)
// 5. Samodejna oddaja filtrov in količin (data-autosubmit)
// 6. Gumba + in − za količino
// 7. Predogled slike pred nalaganjem in števec znakov
// 8. Samodejni prenos manjkajočih fotografij z Wikimedie (api/slike.php)
//
// Pomembno: to je samo udobje za uporabnika. Vsi podatki se ponovno preverijo
// v PHP na strežniku, ker lahko kdo JavaScript izklopi ali pošlje zahtevo mimo obrazca.
// ---------------------------------------------------------------------------

document.addEventListener('DOMContentLoaded', () => {
    initMobileNav();
    initConfirm();
    initValidation();
    initPasswordTools();
    initAutosubmit();
    initQuantityButtons();
    initImagePreview();
    initCounters();
    initPhotoSync();
});

/* 1. Mobilni meni ---------------------------------------------------------- */
function initMobileNav() {
    const toggle = document.querySelector('.nav-toggle');
    const nav = document.getElementById('main-nav');
    if (!toggle || !nav) return;

    toggle.addEventListener('click', () => {
        const open = nav.classList.toggle('open');
        toggle.setAttribute('aria-expanded', String(open));
        toggle.setAttribute('aria-label', open ? 'Zapri meni' : 'Odpri meni');
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && nav.classList.contains('open')) {
            nav.classList.remove('open');
            toggle.setAttribute('aria-expanded', 'false');
            toggle.focus();
        }
    });
}

/* 2. Validacija obrazcev ---------------------------------------------------- */

/** Vrne sporočilo o napaki za eno polje ali prazen niz, če je polje v redu. */
function fieldError(input) {
    const value = input.type === 'checkbox' ? input.checked : input.value.trim();
    const custom = input.dataset.error || 'Polje ni pravilno izpolnjeno';

    if (input.required && !value) {
        return input.type === 'checkbox' ? custom : 'To polje je obvezno';
    }
    if (input.dataset.match) {
        const other = input.form.elements[input.dataset.match];
        if (other && other.value !== input.value) return custom;
    }
    // Vgrajena pravila brskalnika: type="email", minlength, pattern, min, max ...
    if (!input.checkValidity()) return custom;
    return '';
}

/** Prikaže ali skrije napako pod poljem. */
function showFieldError(input, message) {
    const field = input.closest('.field, .check');
    if (!field) return;
    field.classList.toggle('has-error', message !== '');
    const box = field.querySelector('.error');
    if (box) box.textContent = message;
    input.setAttribute('aria-invalid', message ? 'true' : 'false');
}

function initValidation() {
    document.querySelectorAll('form[data-validate]').forEach((form) => {
        const inputs = [...form.querySelectorAll('input, select, textarea')]
            .filter((el) => el.type !== 'hidden' && el.type !== 'submit');

        // Sprotno preverjanje: ob zapustitvi polja in nato ob vsakem vnosu.
        inputs.forEach((input) => {
            input.addEventListener('blur', () => showFieldError(input, fieldError(input)));
            input.addEventListener('input', () => {
                if (input.closest('.has-error')) showFieldError(input, fieldError(input));
                // Ponovno preveri polje "ponovi geslo", ko se spremeni prvo geslo.
                const twin = form.querySelector(`[data-match="${input.name}"]`);
                if (twin && twin.value) showFieldError(twin, fieldError(twin));
            });
        });

        form.addEventListener('submit', (e) => {
            let firstInvalid = null;
            inputs.forEach((input) => {
                const message = fieldError(input);
                showFieldError(input, message);
                if (message && !firstInvalid) firstInvalid = input;
            });
            if (firstInvalid) {
                e.preventDefault();
                firstInvalid.focus();
            }
        });
    });
}

/* 3. Geslo: moč, prikaz -------------------------------------------------------- */
function initPasswordTools() {
    document.querySelectorAll('.toggle-password').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = btn.parentElement.querySelector('input');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-label', show ? 'Skrij geslo' : 'Pokaži geslo');
        });
    });

    document.querySelectorAll('input[data-strength]').forEach((input) => {
        // Stopnja 0–4 gre v data-level, barvo in dolžino traku določi CSS.
        const meter = input.closest('.field').querySelector('.strength');
        input.addEventListener('input', () => {
            const v = input.value;
            let score = 0;
            if (v.length >= 8) score++;
            if (v.length >= 12) score++;
            if (/[a-z]/.test(v) && /[A-Z]/.test(v)) score++;
            if (/\d/.test(v)) score++;
            if (/[^A-Za-z0-9]/.test(v)) score++;
            meter.dataset.level = v ? String(Math.max(1, Math.min(4, score - 1))) : '0';
        });
    });
}

/* 4. Potrditev brisanja in drugih nepovratnih dejanj ------------------------------ */
function initConfirm() {
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (e) => {
            if (!window.confirm(form.dataset.confirm)) {
                e.preventDefault();
                // Če je obrazec sprožil spustni seznam, vrnemo prejšnjo izbiro.
                form.querySelectorAll('select').forEach((s) => {
                    [...s.options].forEach((o) => { o.selected = o.defaultSelected; });
                });
            }
        });
    });
}

/* 5. Samodejna oddaja ------------------------------------------------------------ */
function initAutosubmit() {
    document.querySelectorAll('[data-autosubmit]').forEach((el) => {
        el.addEventListener('change', () => el.form.requestSubmit());
    });
}

/* 6. Gumba + in − pri količini ----------------------------------------------- */
function initQuantityButtons() {
    document.querySelectorAll('[data-qty]').forEach((box) => {
        const input = box.querySelector('input');
        box.querySelectorAll('.qty-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const min = Number(input.min) || 1;
                const max = Number(input.max) || 99;
                const next = (Number(input.value) || min) + Number(btn.dataset.step);
                input.value = Math.min(max, Math.max(min, next));
            });
        });
    });
}

/* 7. Predogled slike in števec znakov --------------------------------------------- */
function initImagePreview() {
    const input = document.querySelector('[data-image-input]');
    const preview = document.querySelector('[data-preview]');
    if (!input || !preview) return;

    input.addEventListener('change', () => {
        const file = input.files[0];
        if (!file) return;
        if (file.size > 2 * 1024 * 1024) {
            showFieldError(input, 'Slika je prevelika, največ 2 MB');
            input.value = '';
            return;
        }
        showFieldError(input, '');
        preview.src = URL.createObjectURL(file);
    });
}

function initCounters() {
    document.querySelectorAll('textarea[data-counter]').forEach((ta) => {
        const counter = document.createElement('small');
        counter.className = 'muted small counter';
        ta.after(counter);
        const update = () => { counter.textContent = `${ta.value.length} znakov`; };
        ta.addEventListener('input', update);
        update();
    });
}

/* 8. Fotografije z Wikimedie ------------------------------------------------- */
// Strežnik ob vsakem klicu prenese eno manjkajočo fotografijo. Ko je slika
// prenesena, jo zamenjamo na strani, brez ponovnega nalaganja.
async function initPhotoSync() {
    const marker = document.querySelector('[data-photo-sync]');
    if (!marker) return;
    for (let i = 0; i < 40; i++) {
        let data;
        try {
            const res = await fetch(marker.dataset.photoSync, { method: 'POST' });
            data = await res.json();
        } catch {
            return;
        }
        if (data.done) {
            document.querySelectorAll(`img[data-photo-id="${data.done.id}"]`).forEach((img) => { img.src = data.done.src; });
        }
        if (!data.remaining || data.paused || data.busy) return;
    }
}
