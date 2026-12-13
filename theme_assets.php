<style id="pk-theme-base">
    :root {
        --bg-base: #0B0406;
        --bg-grad-1: rgba(138, 25, 47, 0.34);
        --bg-grad-2: rgba(229, 190, 83, 0.14);
        --bg-grad-3: rgba(94, 17, 32, 0.28);
        --glass-bg: rgba(255, 255, 255, 0.04);
        --glass-card-bg: linear-gradient(145deg, rgba(255,255,255,0.065) 0%, rgba(255,255,255,0.015) 100%);
        --glass-border: rgba(229, 190, 83, 0.24);
        --glass-shadow: 0 20px 50px rgba(0, 0, 0, 0.58), inset 0 1px 0 rgba(255, 255, 255, 0.08);
        --text-main: #F5F5F4;
        --text-muted: #A8A29E;
        --text-heading: #FFFFFF;
        --input-bg: rgba(18, 6, 9, 0.78);
        --input-border: rgba(229, 190, 83, 0.32);
        --option-bg: #1A060B;
        --option-text: #FBE18D;
        --modal-bg: rgba(22, 7, 11, 0.96);
    }

    html.light-theme {
        --bg-base: #FAF5EC;
        --bg-grad-1: rgba(122, 23, 42, 0.09);
        --bg-grad-2: rgba(196, 146, 30, 0.16);
        --bg-grad-3: rgba(122, 23, 42, 0.07);
        --glass-bg: rgba(255, 252, 246, 0.86);
        --glass-card-bg: linear-gradient(145deg, rgba(255,255,255,0.96) 0%, rgba(248,238,222,0.88) 100%);
        --glass-border: rgba(110, 18, 35, 0.22);
        --glass-shadow: 0 16px 40px rgba(74, 14, 23, 0.10), inset 0 1px 0 rgba(255, 255, 255, 0.95);
        --text-main: #240B10;
        --text-muted: #5C3A40;
        --text-heading: #3D0A14;
        --input-bg: #FFFFFF;
        --input-border: rgba(110, 18, 35, 0.28);
        --option-bg: #FAF5EC;
        --option-text: #3D0A14;
        --modal-bg: #FFFDF9;
    }

    body {
        background-color: var(--bg-base) !important;
        background-image: 
            radial-gradient(circle at 15% 10%, var(--bg-grad-1) 0%, transparent 42%),
            radial-gradient(circle at 85% 30%, var(--bg-grad-2) 0%, transparent 40%),
            radial-gradient(circle at 50% 85%, var(--bg-grad-3) 0%, transparent 45%) !important;
        background-attachment: fixed !important;
        color: var(--text-main) !important;
        transition: background-color 0.3s ease, color 0.3s ease;
    }

    .glass-panel, .glass {
        background: var(--glass-bg) !important;
        backdrop-filter: blur(22px);
        -webkit-backdrop-filter: blur(22px);
        border: 1px solid var(--glass-border) !important;
        box-shadow: var(--glass-shadow) !important;
    }

    .glass-card {
        background: var(--glass-card-bg) !important;
        backdrop-filter: blur(18px);
        -webkit-backdrop-filter: blur(18px);
        border: 1px solid var(--glass-border) !important;
        transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .glass-card:hover {
        transform: translateY(-6px);
        border-color: #9E6E10 !important;
        box-shadow: 0 22px 44px rgba(61, 10, 20, 0.16) !important;
    }

    /* Custom Luxury Dropdowns */
    select.pk-select, select {
        appearance: none !important;
        -webkit-appearance: none !important;
        -moz-appearance: none !important;
        background-color: var(--input-bg) !important;
        color: var(--text-main) !important;
        border: 1px solid var(--input-border) !important;
        padding-right: 2.5rem !important;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%23B8860B' stroke-width='2.4'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E") !important;
        background-repeat: no-repeat !important;
        background-position: right 0.85rem center !important;
        background-size: 1rem 1rem !important;
        cursor: pointer !important;
    }

    select.pk-select option, select option {
        background-color: var(--option-bg) !important;
        color: var(--option-text) !important;
    }

    input[type="text"], input[type="email"], input[type="tel"], input[type="number"], input[type="date"], input[type="url"], input[type="password"], textarea {
        background-color: var(--input-bg) !important;
        color: var(--text-main) !important;
        border-color: var(--input-border) !important;
    }

    input:-webkit-autofill,
    input:-webkit-autofill:hover,
    input:-webkit-autofill:focus,
    textarea:-webkit-autofill,
    select:-webkit-autofill {
        -webkit-box-shadow: 0 0 0 1000px #16070B inset !important;
        -webkit-text-fill-color: #FBE18D !important;
        caret-color: #FBE18D !important;
        border-color: rgba(229, 190, 83, 0.4) !important;
        transition: background-color 5000s ease-in-out 0s;
    }

    html.light-theme input:-webkit-autofill,
    html.light-theme input:-webkit-autofill:hover,
    html.light-theme input:-webkit-autofill:focus {
        -webkit-box-shadow: 0 0 0 1000px #FFFFFF inset !important;
        -webkit-text-fill-color: #3D0A14 !important;
        caret-color: #3D0A14 !important;
    }

    .modal-surface {
        background: var(--modal-bg) !important;
    }

    .pk-brand-logo {
        background-color: #2B060C !important;
        border: 2px solid #E5BE53 !important;
        box-shadow: 0 6px 18px rgba(0, 0, 0, 0.45) !important;
        opacity: 1 !important;
        filter: none !important;
    }
    html.light-theme .pk-brand-logo {
        background-color: #2B060C !important;
        border: 2.5px solid #5E1120 !important;
        box-shadow: 0 5px 16px rgba(61, 10, 20, 0.32), 0 0 0 2px #C89624 !important;
        opacity: 1 !important;
        filter: contrast(1.06) saturate(1.1) !important;
    }
</style>

<script>
    (function() {
        const savedTheme = localStorage.getItem('pk_theme') || 'dark';
        if (savedTheme === 'light') {
            document.documentElement.classList.add('light-theme');
            document.documentElement.classList.remove('dark');
        }
    })();

    // Inject high-priority light mode overrides AFTER Tailwind CDN runtime styles
    function injectLightModeOverrideCSS() {
        const existing = document.getElementById('pk-light-override-final');
        if (existing) existing.remove();

        const style = document.createElement('style');
        style.id = 'pk-light-override-final';
        style.textContent = `
            
            html.light-theme body img.pk-brand-logo {
                background-color: #2B060C !important;
                border: 2.5px solid #4A0E17 !important;
                box-shadow: 0 4px 14px rgba(61, 10, 20, 0.35), 0 0 0 2px #C89624 !important;
                opacity: 1 !important;
                filter: none !important;
            }

            html.light-theme body .text-white { color: #3D0A14 !important; }
            html.light-theme body .text-stone-100,
            html.light-theme body .text-stone-200 { color: #240B10 !important; }
            html.light-theme body .text-stone-300 { color: #4A1C24 !important; }
            html.light-theme body .text-stone-400 { color: #663E45 !important; }

            html.light-theme body .text-gold,
            html.light-theme body .text-gold-bright,
            html.light-theme body .text-gold-muted,
            html.light-theme body [class*="text-gold"],
            html.light-theme body [class*="text-[#FBE18D]"],
            html.light-theme body [class*="text-[#E5BE53]"],
            html.light-theme body [class*="text-[#D4AF37]"],
            html.light-theme body [class*="text-amber"],
            html.light-theme body [class*="text-yellow"] {
                color: #7A4E03 !important;
            }

            html.light-theme body h1.gold-text-gradient,
            html.light-theme body h2 .gold-text-gradient,
            html.light-theme body .gold-text-gradient {
                background: linear-gradient(135deg, #5E1120 0%, #8C5A04 55%, #3D0A14 100%) !important;
                -webkit-background-clip: text !important;
                -webkit-text-fill-color: transparent !important;
                color: #5E1120 !important;
            }

            html.light-theme body .border-white\\/10,
            html.light-theme body .border-white\\/15,
            html.light-theme body .border-white\\/20 {
                border-color: rgba(110, 18, 35, 0.16) !important;
            }

            html.light-theme body .bg-white\\/5,
            html.light-theme body .bg-white\\/10 {
                background-color: rgba(110, 18, 35, 0.06) !important;
            }

            html.light-theme body .bg-black\\/40,
            html.light-theme body .bg-black\\/50 {
                background-color: rgba(255, 255, 255, 0.9) !important;
            }

            /* Dark Maroon Containers (Ticker, Hero Badge, Live Showroom Board) keep Ivory & Bright Gold Text */
            html.light-theme body .bullion-bar,
            html.light-theme body .hero-badge-card,
            html.light-theme body .atelier-sidebar,
            html.light-theme body [class*="bg-[#24060B]"],
            html.light-theme body [class*="bg-[#2B070E]"],
            html.light-theme body [class*="bg-[#3D0A14]"],
            html.light-theme body [class*="bg-[#180408]"] {
                background-color: #2B070E !important;
                color: #FFF9EE !important;
            }

            html.light-theme body [class*="bg-[#180408]"] {
                background-color: #1A0408 !important;
                border-color: rgba(251, 225, 141, 0.25) !important;
            }

            html.light-theme body [class*="bg-[#24060B]"] .text-white,
            html.light-theme body [class*="bg-[#2B070E]"] .text-white,
            html.light-theme body [class*="bg-[#3D0A14]"] .text-white,
            html.light-theme body [class*="bg-[#180408]"] .text-white,
            html.light-theme body .bullion-bar .text-white,
            html.light-theme body .hero-badge-card .text-white,
            html.light-theme body .atelier-sidebar .text-white {
                color: #FFFFFF !important;
            }

            html.light-theme body [class*="bg-[#24060B]"] .text-stone-100,
            html.light-theme body [class*="bg-[#24060B]"] .text-stone-200,
            html.light-theme body [class*="bg-[#24060B]"] .text-stone-300,
            html.light-theme body [class*="bg-[#24060B]"] .text-stone-400,
            html.light-theme body [class*="bg-[#2B070E]"] .text-stone-200,
            html.light-theme body [class*="bg-[#2B070E]"] .text-stone-300,
            html.light-theme body [class*="bg-[#3D0A14]"] .text-stone-200,
            html.light-theme body [class*="bg-[#3D0A14]"] .text-stone-300,
            html.light-theme body [class*="bg-[#180408]"] .text-stone-200,
            html.light-theme body [class*="bg-[#180408]"] .text-stone-300,
            html.light-theme body [class*="bg-[#180408]"] .text-stone-400,
            html.light-theme body .bullion-bar .text-stone-200,
            html.light-theme body .bullion-bar .text-stone-300,
            html.light-theme body .atelier-sidebar .text-stone-200,
            html.light-theme body .atelier-sidebar .text-stone-300 {
                color: #FFF4DC !important;
            }

            html.light-theme body [class*="bg-[#24060B]"] [class*="text-[#"],
            html.light-theme body [class*="bg-[#2B070E]"] [class*="text-[#"],
            html.light-theme body [class*="bg-[#3D0A14]"] [class*="text-[#"],
            html.light-theme body [class*="bg-[#180408]"] [class*="text-[#"],
            html.light-theme body .bullion-bar [class*="text-gold"],
            html.light-theme body .bullion-bar [class*="text-[#"],
            html.light-theme body .hero-badge-card [class*="text-gold"],
            html.light-theme body .hero-badge-card [class*="text-[#"],
            html.light-theme body .atelier-sidebar [class*="text-gold"],
            html.light-theme body .atelier-sidebar [class*="text-[#"],
            html.light-theme body .product-card span[class*="bg-[#1A0509]"],
            html.light-theme body a[class*="bg-[#3D0A14]"],
            html.light-theme body button[class*="bg-[#3D0A14]"] {
                color: #FBE18D !important;
                -webkit-text-fill-color: #FBE18D !important;
            }

            html.light-theme body .bullion-bar .bg-white\\/5,
            html.light-theme body .atelier-sidebar .bg-white\\/10 {
                background-color: rgba(255, 255, 255, 0.10) !important;
                border-color: rgba(251, 225, 141, 0.30) !important;
            }

            html.light-theme body .product-card span[class*="bg-black/55"],
            html.light-theme body .catalog-item span[class*="bg-black/80"],
            html.light-theme body .catalog-item span[class*="bg-[#2B060C]"],
            html.light-theme body .pk-weight-pill {
                background-color: rgba(24, 5, 9, 0.92) !important;
                color: #FFF9EE !important;
                -webkit-text-fill-color: #FFF9EE !important;
                border-color: rgba(229, 190, 83, 0.45) !important;
            }
        `;
        document.head.appendChild(style);
    }

    function togglePkTheme() {
        const html = document.documentElement;
        const isLight = html.classList.toggle('light-theme');
        if (isLight) {
            html.classList.remove('dark');
            localStorage.setItem('pk_theme', 'light');
            injectLightModeOverrideCSS();
            if (typeof showToast === 'function') showToast('Switched to Royal Ivory Light Mode', 'info');
        } else {
            html.classList.add('dark');
            localStorage.setItem('pk_theme', 'dark');
            if (typeof showToast === 'function') showToast('Switched to Obsidian Velvet Dark Mode', 'info');
        }
        updateThemeIcons();
    }

    function updateThemeIcons() {
        const isLight = document.documentElement.classList.contains('light-theme');
        document.querySelectorAll('.theme-toggle-icon').forEach(el => {
            el.textContent = isLight ? '🌙' : '☀️';
        });
        document.querySelectorAll('.theme-toggle-label').forEach(el => {
            el.textContent = isLight ? 'Dark' : 'Light';
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        injectLightModeOverrideCSS();
        updateThemeIcons();
    });
    window.addEventListener('load', injectLightModeOverrideCSS);
</script>
