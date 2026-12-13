<!-- Luxury Glassmorphism Toast & Confirm System -->
<div id="toastContainer" class="fixed bottom-5 right-5 z-[100] flex flex-col gap-3 max-w-sm w-[calc(100vw-2.5rem)] pointer-events-none"></div>

<!-- Custom Glass Confirm Modal -->
<div id="glassConfirmModal" class="hidden fixed inset-0 z-[110] bg-black/75 backdrop-blur-md flex items-center justify-center p-4">
    <div class="modal-surface rounded-3xl max-w-sm w-full p-6 border border-[#E5BE53]/40 shadow-2xl">
        <div class="flex items-center gap-3 mb-3">
            <div class="w-10 h-10 rounded-xl bg-red-950/80 border border-red-500/40 flex items-center justify-center text-red-300 font-bold">!</div>
            <h4 class="font-serif font-bold text-lg text-white">Confirm Action</h4>
        </div>
        <p id="glassConfirmText" class="text-sm text-stone-300 leading-relaxed mb-6">Are you sure you want to proceed?</p>
        <div class="flex justify-end gap-3">
            <button type="button" onclick="closeGlassConfirm()" class="px-4 py-2.5 rounded-xl text-xs font-semibold bg-white/5 hover:bg-white/10 border border-white/15 text-stone-300 transition">
                Cancel
            </button>
            <a id="glassConfirmYes" href="#" class="px-5 py-2.5 rounded-xl text-xs font-bold bg-gradient-to-r from-red-700 to-red-900 hover:brightness-110 text-white border border-red-400/30 shadow-lg transition">
                Yes, Delete
            </a>
        </div>
    </div>
</div>

<script>
window.alert = function(msg) { showToast(msg, 'info'); };

function showToast(message, type = 'success') {
    const container = document.getElementById('toastContainer');
    if (!container) return;

    const styles = {
        success: {
            border: 'border-[#E5BE53]/60',
            iconBg: 'bg-emerald-500/20 text-emerald-400 border-emerald-400/40',
            icon: '✦',
            title: 'Success'
        },
        error: {
            border: 'border-red-500/60',
            iconBg: 'bg-red-500/20 text-red-400 border-red-400/40',
            icon: '✕',
            title: 'Notice'
        },
        info: {
            border: 'border-[#E5BE53]/50',
            iconBg: 'bg-[#E5BE53]/20 text-[#D4AF37] border-[#E5BE53]/40',
            icon: '◈',
            title: 'PK JWELLERS'
        }
    };

    const cfg = styles[type] || styles.success;
    const toast = document.createElement('div');
    toast.className = `modal-surface pointer-events-auto flex items-start gap-3.5 p-4 rounded-2xl backdrop-blur-2xl border ${cfg.border} shadow-[0_20px_50px_rgba(0,0,0,0.45)] transform translate-x-full opacity-0 transition-all duration-300`;
    toast.innerHTML = `
        <div class="w-8 h-8 rounded-xl border ${cfg.iconBg} flex items-center justify-center font-bold text-sm shrink-0 mt-0.5">${cfg.icon}</div>
        <div class="flex-1 min-w-0">
            <p class="text-[11px] font-bold uppercase tracking-widest text-gold">${cfg.title}</p>
            <p class="text-xs sm:text-sm text-stone-200 mt-0.5 leading-snug">${message}</p>
        </div>
        <button onclick="dismissToast(this.parentElement)" class="text-stone-400 hover:text-white text-xs p-1">✕</button>
    `;

    container.appendChild(toast);
    requestAnimationFrame(() => {
        toast.classList.remove('translate-x-full', 'opacity-0');
    });

    setTimeout(() => dismissToast(toast), 4500);
}

function dismissToast(el) {
    if (!el) return;
    el.classList.add('translate-x-full', 'opacity-0');
    setTimeout(() => el.remove(), 300);
}

function openGlassConfirm(message, targetUrl) {
    document.getElementById('glassConfirmText').innerText = message;
    document.getElementById('glassConfirmYes').setAttribute('href', targetUrl);
    document.getElementById('glassConfirmModal').classList.remove('hidden');
}

function closeGlassConfirm() {
    document.getElementById('glassConfirmModal').classList.add('hidden');
}
</script>
