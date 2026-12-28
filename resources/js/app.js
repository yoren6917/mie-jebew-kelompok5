import Chart from 'chart.js/auto';

window.Chart = Chart;

function getOrCreateErrorEl(input) {
    const wrapper = input.closest('[data-field-group]') || input.parentElement;
    if (!wrapper) return null;

    let errEl = wrapper.querySelector('.live-field-error');
    if (!errEl) {
        errEl = document.createElement('p');
        errEl.className = 'live-field-error text-xs font-semibold text-rose-600 mt-1 hidden';
        wrapper.appendChild(errEl);
    }
    return errEl;
}

function setFieldError(input, message) {
    const errEl = getOrCreateErrorEl(input);
    if (message) {
        input.classList.add('border-rose-500', 'ring-1', 'ring-rose-300');
        input.setAttribute('aria-invalid', 'true');
        if (errEl) {
            errEl.textContent = message;
            errEl.classList.remove('hidden');
        }
        return false;
    }

    input.classList.remove('border-rose-500', 'ring-1', 'ring-rose-300');
    input.removeAttribute('aria-invalid');
    if (errEl) {
        errEl.textContent = '';
        errEl.classList.add('hidden');
    }
    return true;
}

window.validateLiveField = function validateLiveField(input) {
    if (!input || input.disabled) return true;

    const raw = input.value ?? '';
    const val = raw.trim();
    const isRequired = input.hasAttribute('required') || input.dataset.required === '1';
    const type = input.dataset.validateType || '';
    const label = input.dataset.label || 'Kolom ini';

    // Skip hidden conditional wrappers
    const hiddenWrapper = input.closest('[data-conditional-hidden="1"]');
    if (hiddenWrapper) {
        return setFieldError(input, '');
    }

    if (isRequired && val === '') {
        return setFieldError(input, `${label} wajib diisi.`);
    }

    if (val === '' && !isRequired) {
        return setFieldError(input, '');
    }

    if (type === 'email') {
        if (!val.includes('@')) {
            return setFieldError(input, 'Alamat email harus mengandung tanda @ (contoh: nama@domain.com).');
        }
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
        if (!emailRegex.test(val)) {
            return setFieldError(input, 'Penulisan alamat email belum sesuai format yang benar.');
        }
    }

    if (type === 'password') {
        const missing = [];
        if (raw.length < 8) missing.push('minimal 8 karakter');
        if (!/[A-Z]/.test(raw)) missing.push('minimal 1 huruf besar');
        if (!/[0-9]/.test(raw)) missing.push('minimal 1 angka');
        if (!/[^A-Za-z0-9\s]/.test(raw)) missing.push('minimal 1 simbol (misal: ! @ # $ %)');

        if (missing.length > 0) {
            return setFieldError(input, `Kata sandi wajib memiliki ${missing.join(', ')}.`);
        }
    }

    if (type === 'whatsapp') {
        if (/[A-Za-z]/.test(val)) {
            return setFieldError(input, 'Nomor WhatsApp tidak boleh berisi huruf. Gunakan angka yang diawali 0 atau +62.');
        }
        const cleaned = val.replace(/[\s\-().]/g, '');
        if (!/^(?:0|\+?62)[0-9]+$/.test(cleaned)) {
            return setFieldError(input, 'Nomor WhatsApp harus diawali angka 0 (contoh: 081234567890) atau +62 dan hanya berisi angka.');
        }
        const digits = cleaned.startsWith('+') ? cleaned.slice(1) : cleaned;
        const localDigits = digits.startsWith('62') ? '0' + digits.slice(2) : digits;
        if (localDigits.startsWith('00')) {
            return setFieldError(input, 'Nomor WhatsApp tidak valid. Gunakan awalan 08 atau +628.');
        }
        if (localDigits.length < 10 || localDigits.length > 14) {
            return setFieldError(input, 'Jumlah digit nomor WhatsApp harus antara 10 sampai 14 angka.');
        }
    }

    if (type === 'url') {
        try {
            const parsed = new URL(val);
            if (!['http:', 'https:'].includes(parsed.protocol)) {
                return setFieldError(input, `${label} harus diawali http:// atau https://`);
            }
        } catch {
            return setFieldError(input, `${label} harus berupa tautan lengkap yang benar (contoh: https://...).`);
        }
    }

    if (type === 'number') {
        const num = Number(val);
        if (Number.isNaN(num)) {
            return setFieldError(input, `${label} harus berupa angka.`);
        }
        if (input.hasAttribute('min') && num < Number(input.getAttribute('min'))) {
            return setFieldError(input, `${label} tidak boleh kurang dari ${input.getAttribute('min')}.`);
        }
        if (input.hasAttribute('max') && num > Number(input.getAttribute('max'))) {
            return setFieldError(input, `${label} tidak boleh lebih dari ${input.getAttribute('max')}.`);
        }
    }

    if (type === 'order-number') {
        if (!/^[A-Za-z0-9\-]+$/.test(val)) {
            return setFieldError(input, 'Nomor pesanan hanya boleh berisi huruf, angka, dan tanda hubung (-).');
        }
    }

    const minLen = input.getAttribute('minlength');
    if (minLen && val.length < Number(minLen)) {
        return setFieldError(input, `${label} minimal ${minLen} karakter.`);
    }

    const maxLen = input.getAttribute('maxlength');
    if (maxLen && val.length > Number(maxLen)) {
        return setFieldError(input, `${label} maksimal ${maxLen} karakter.`);
    }

    return setFieldError(input, '');
};

window.initLiveValidation = function initLiveValidation(root = document) {
    root.querySelectorAll('form[data-live-validate]').forEach((form) => {
        if (form.dataset.liveBound === '1') return;
        form.dataset.liveBound = '1';
        form.setAttribute('novalidate', 'novalidate');

        const inputs = () => Array.from(form.querySelectorAll('input, textarea, select')).filter((el) => {
            return el.type !== 'hidden' && el.type !== 'submit' && el.type !== 'button' && el.type !== 'checkbox' && el.type !== 'radio';
        });

        form.addEventListener('input', (e) => {
            if (e.target && e.target.matches('input, textarea, select')) {
                if (e.target.dataset.validateType === 'whatsapp') {
                    // Informative live check immediately when user types any invalid char
                    window.validateLiveField(e.target);
                } else {
                    window.validateLiveField(e.target);
                }
            }
        });

        form.addEventListener('blur', (e) => {
            if (e.target && e.target.matches('input, textarea, select')) {
                window.validateLiveField(e.target);
            }
        }, true);

        form.addEventListener('change', (e) => {
            if (e.target && e.target.matches('input, textarea, select')) {
                window.validateLiveField(e.target);
            }
        });

        form.addEventListener('submit', (e) => {
            let firstInvalid = null;
            inputs().forEach((input) => {
                const ok = window.validateLiveField(input);
                if (!ok && !firstInvalid) {
                    firstInvalid = input;
                }
            });

            if (firstInvalid) {
                e.preventDefault();
                firstInvalid.focus({ preventScroll: false });
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (window.showToast) {
                    window.showToast('Periksa kolom yang ditandai merah sebelum melanjutkan.', 'error');
                }
            }
        });
    });
};

document.addEventListener('DOMContentLoaded', () => {
    const toastContainer = document.getElementById('toast-container');

    window.showToast = (message, type = 'success') => {
        if (!toastContainer) return;
        const colors = type === 'error'
            ? 'bg-[#8F1725] text-white border-red-300/30'
            : 'bg-[#242124] text-white border-emerald-400/30';
        const el = document.createElement('div');
        el.className = `flex items-center gap-3 px-4 py-3 rounded-xl shadow-xl border text-sm font-medium transition-all duration-300 translate-y-2 opacity-0 ${colors}`;
        el.innerHTML = `
            <span class="inline-flex h-2.5 w-2.5 rounded-full ${type === 'error' ? 'bg-red-400' : 'bg-emerald-400'}"></span>
            <span>${message}</span>
        `;
        toastContainer.appendChild(el);
        requestAnimationFrame(() => {
            el.classList.remove('translate-y-2', 'opacity-0');
        });
        setTimeout(() => {
            el.classList.add('translate-y-2', 'opacity-0');
            setTimeout(() => el.remove(), 300);
        }, 3500);
    };

    // Confirm modal for destructive actions
    document.querySelectorAll('[data-confirm]').forEach((formOrBtn) => {
        formOrBtn.addEventListener('submit', (e) => {
            const msg = formOrBtn.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
            if (!window.confirm(msg)) {
                e.preventDefault();
            }
        });
    });

    window.initLiveValidation(document);
});
