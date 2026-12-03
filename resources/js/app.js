import Chart from 'chart.js/auto';

window.Chart = Chart;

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
});
