const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const menu = document.querySelector('[data-open-menu]');
const mobileNavigation = document.querySelector('#mobile-navigation');
const closeMenu = ({ restoreFocus = true } = {}) => {
    if (!mobileNavigation || mobileNavigation.hidden) return;
    mobileNavigation.hidden = true;
    document.body.classList.remove('has-mobile-navigation');
    menu?.setAttribute('aria-expanded', 'false');
    mobileNavigation.querySelectorAll('details[open]').forEach((dropdown) => { dropdown.open = false; });
    if (restoreFocus) menu?.focus();
};

menu?.addEventListener('click', () => {
    if (!mobileNavigation) return;
    mobileNavigation.hidden = false;
    document.body.classList.add('has-mobile-navigation');
    menu.setAttribute('aria-expanded', 'true');
    mobileNavigation.querySelector('a, button')?.focus();
});
document.querySelector('[data-close-menu]')?.addEventListener('click', closeMenu);
mobileNavigation?.addEventListener('click', (event) => {
    if (event.target.closest('a')) closeMenu();
});
document.addEventListener('pointerdown', (event) => {
    if (!mobileNavigation || mobileNavigation.hidden) return;
    if (mobileNavigation.contains(event.target) || menu?.contains(event.target)) return;
    closeMenu();
});
mobileNavigation?.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        event.preventDefault();
        closeMenu();
        return;
    }
    if (event.key !== 'Tab') return;
    const focusable = [...mobileNavigation.querySelectorAll('a[href], summary, button:not([disabled]), input:not([disabled]), select:not([disabled])')];
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last?.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first?.focus();
    }
});
const mobileNavigationViewport = window.matchMedia('(max-width: 1023px)');
const closeMenuOnDesktop = (event) => {
    if (!event.matches) closeMenu({ restoreFocus: false });
};
if (typeof mobileNavigationViewport.addEventListener === 'function') {
    mobileNavigationViewport.addEventListener('change', closeMenuOnDesktop);
} else {
    mobileNavigationViewport.addListener(closeMenuOnDesktop);
}

const desktopDropdowns = [...document.querySelectorAll('.desktop-nav .nav-dropdown')];
const closeDesktopDropdowns = (except) => {
    desktopDropdowns.forEach((dropdown) => {
        if (dropdown !== except && dropdown.open) dropdown.open = false;
    });
};
desktopDropdowns.forEach((dropdown) => {
    const summary = dropdown.querySelector(':scope > summary');
    let closeTimer;

    const cancelClose = () => {
        if (closeTimer) {
            window.clearTimeout(closeTimer);
            closeTimer = undefined;
        }
    };
    const scheduleClose = () => {
        cancelClose();
        closeTimer = window.setTimeout(() => {
            closeTimer = undefined;
            if (!dropdown.contains(document.activeElement)) dropdown.open = false;
        }, 300);
    };

    dropdown.addEventListener('toggle', () => {
        if (dropdown.open) closeDesktopDropdowns(dropdown);
    });
    dropdown.addEventListener('pointerenter', () => {
        cancelClose();
        dropdown.open = true;
    });
    dropdown.addEventListener('pointerleave', scheduleClose);
    dropdown.addEventListener('focusin', () => {
        cancelClose();
        dropdown.open = true;
    });
    dropdown.addEventListener('focusout', (event) => {
        if (!dropdown.contains(event.relatedTarget)) scheduleClose();
    });
    dropdown.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape' || !dropdown.open) return;
        event.preventDefault();
        cancelClose();
        dropdown.open = false;
        summary?.focus();
    });
});
document.addEventListener('pointerdown', (event) => {
    if (!(event.target instanceof Element) || !event.target.closest('.desktop-nav .nav-dropdown')) closeDesktopDropdowns();
});

const searchDialog = document.querySelector('[data-search-dialog]');
document.querySelector('[data-open-search]')?.addEventListener('click', () => {
    if (searchDialog?.showModal) {
        searchDialog.showModal();
        searchDialog.querySelector('input')?.focus();
    }
});
document.querySelector('[data-close-search]')?.addEventListener('click', () => searchDialog?.close());
searchDialog?.addEventListener('click', (event) => {
    if (event.target === searchDialog) searchDialog.close();
});

const toast = document.querySelector('[data-toast]');
let toastTimer;
const showToast = (message) => {
    if (!toast) return;
    toast.textContent = message;
    toast.classList.add('is-visible');
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => toast.classList.remove('is-visible'), 2600);
};

document.querySelectorAll('[data-print]').forEach((button) => {
    button.addEventListener('click', () => window.print());
});

const fontScaleOptions = ['small', 'normal', 'large'];
const fontScaleButtons = [...document.querySelectorAll('[data-font-size]')];
let fontScale = 'normal';
try {
    const savedScale = localStorage.getItem('desa-font-scale');
    if (fontScaleOptions.includes(savedScale)) fontScale = savedScale;
} catch {
    fontScale = 'normal';
}
const applyFontScale = () => {
    if (fontScale === 'normal') document.documentElement.removeAttribute('data-font-scale');
    else document.documentElement.dataset.fontScale = fontScale;
    fontScaleButtons.forEach((button) => {
        const selected = (button.dataset.fontSize === 'reset' && fontScale === 'normal')
            || (button.dataset.fontSize === 'decrease' && fontScale === 'small')
            || (button.dataset.fontSize === 'increase' && fontScale === 'large');
        button.setAttribute('aria-pressed', String(selected));
    });
    try {
        localStorage.setItem('desa-font-scale', fontScale);
    } catch {
        // Text sizing still works when browser storage is unavailable.
    }
};
applyFontScale();
fontScaleButtons.forEach((button) => button.addEventListener('click', () => {
    const currentIndex = fontScaleOptions.indexOf(fontScale);
    if (button.dataset.fontSize === 'decrease') fontScale = fontScaleOptions[Math.max(0, currentIndex - 1)];
    if (button.dataset.fontSize === 'increase') fontScale = fontScaleOptions[Math.min(fontScaleOptions.length - 1, currentIndex + 1)];
    if (button.dataset.fontSize === 'reset') fontScale = 'normal';
    applyFontScale();
}));

const linearChannel = (channel) => {
    const value = channel / 255;
    return value <= 0.04045 ? value / 12.92 : ((value + 0.055) / 1.055) ** 2.4;
};
document.querySelectorAll('[data-contrast-swatch]').forEach((swatch) => {
    const parseRgb = (color) => color.match(/[\d.]+/g)?.slice(0, 3).map(Number) || [];
    const foreground = parseRgb(getComputedStyle(swatch).color);
    const background = parseRgb(getComputedStyle(swatch).backgroundColor);
    if (foreground.length !== 3 || background.length !== 3) return;
    const colorValue = swatch.querySelector('[data-swatch-value]');
    if (colorValue) colorValue.textContent = `Nilai warna: rgb(${background.join(', ')})`;
    const luminance = (channels) => {
        const [red, green, blue] = channels.map((channel) => linearChannel(channel));
        return (red * 0.2126) + (green * 0.7152) + (blue * 0.0722);
    };
    const values = [luminance(foreground), luminance(background)].sort((left, right) => right - left);
    const ratio = (values[0] + 0.05) / (values[1] + 0.05);
    const output = swatch.querySelector('[data-swatch-contrast]');
    if (output) output.textContent = `Kontras teks: ${ratio.toFixed(2)}:1`;
});

document.querySelectorAll('[data-share]').forEach((share) => {
    const nativeButton = share.querySelector('[data-native-share]');
    if (!navigator.share) nativeButton?.setAttribute('hidden', '');
    nativeButton?.addEventListener('click', async () => {
        try {
            await navigator.share({ title: share.dataset.shareTitle, url: share.dataset.shareUrl });
        } catch (error) {
            if (error?.name !== 'AbortError') showToast('Tautan siap dibagikan.');
        }
    });
    share.querySelector('[data-copy-link]')?.addEventListener('click', async () => {
        const url = share.dataset.shareUrl || window.location.href;
        try {
            await navigator.clipboard.writeText(url);
        } catch {
            const temporary = document.createElement('textarea');
            temporary.value = url;
            temporary.className = 'clipboard-copy-fallback';
            document.body.append(temporary);
            temporary.select();
            document.execCommand('copy');
            temporary.remove();
        }
        showToast('Tautan disalin');
    });
});

const backToTop = document.querySelector('[data-back-to-top]');
const siteHeader = document.querySelector('#site-header');
const updateScrollState = () => {
    const scrolled = window.scrollY > 40;
    siteHeader?.classList.toggle('is-compact', scrolled);
    backToTop?.classList.toggle('is-visible', window.scrollY > 480);
};
window.addEventListener('scroll', updateScrollState, { passive: true });
updateScrollState();
backToTop?.addEventListener('click', () => window.scrollTo({ top: 0, behavior: prefersReducedMotion ? 'auto' : 'smooth' }));

document.querySelectorAll('[data-autocomplete]').forEach((form) => {
    const input = form.querySelector('[data-search-input]');
    const suggestions = form.querySelector('[data-suggestions]');
    const endpoint = form.dataset.suggestionUrl;
    if (!input || !suggestions || !endpoint) return;

    let debounceTimer;
    let controller;
    input.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        controller?.abort();
        const term = input.value.trim();
        suggestions.replaceChildren();
        suggestions.hidden = true;
        if (term.length < 3) return;

        debounceTimer = window.setTimeout(async () => {
            const loading = document.createElement('li');
            loading.className = 'skeleton suggestions__loading';
            loading.setAttribute('aria-label', 'Memuat saran pencarian');
            suggestions.append(loading);
            suggestions.hidden = false;
            controller = new AbortController();
            try {
                const url = new URL(endpoint, window.location.origin);
                url.searchParams.set('q', term);
                const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal });
                if (!response.ok) throw new Error('Search suggestions unavailable');
                const results = await response.json();
                suggestions.replaceChildren();
                results.forEach((result) => {
                    const row = document.createElement('li');
                    const link = document.createElement('a');
                    const title = document.createElement('span');
                    const type = document.createElement('small');
                    title.textContent = result.title;
                    type.textContent = result.type;
                    link.href = result.url;
                    link.append(title, type);
                    row.append(link);
                    suggestions.append(row);
                });
                suggestions.hidden = results.length === 0;
            } catch (error) {
                if (error.name !== 'AbortError') suggestions.hidden = true;
            }
        }, 300);
    });
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') suggestions.hidden = true;
        if (event.key === 'ArrowDown' && !suggestions.hidden) {
            event.preventDefault();
            suggestions.querySelector('a')?.focus();
        }
    });
});

document.querySelectorAll('[data-live-filter]').forEach((input) => {
    input.addEventListener('input', () => {
        const container = input.closest('.listing-main');
        const term = input.value.trim().toLocaleLowerCase('id');
        const cards = [...(container?.querySelectorAll('[data-live-item]') || [])];
        let visible = 0;
        cards.forEach((card) => {
            const matches = (card.dataset.searchText || '').toLocaleLowerCase('id').includes(term);
            card.hidden = !matches;
            if (matches) visible += 1;
        });
        const empty = container?.querySelector('[data-live-empty]');
        if (empty) empty.hidden = visible > 0 || cards.length === 0;
    });
});

document.querySelectorAll('[data-rotator]').forEach((rotator) => {
    const slides = [...rotator.querySelectorAll('[data-slide]')];
    if (slides.length < 2) return;

    const interval = 3000;
    let active = 0;
    let timer = null;

    const showSlide = (index) => {
        active = (index + slides.length) % slides.length;
        slides.forEach((slide, slideIndex) => {
            slide.hidden = slideIndex !== active;
            slide.classList.toggle('is-active', slideIndex === active);
        });
    };

    const stop = () => {
        window.clearInterval(timer);
        timer = null;
    };

    const start = () => {
        stop();
        if (!prefersReducedMotion) timer = window.setInterval(() => showSlide(active + 1), interval);
    };

    let startX = null;
    rotator.addEventListener('pointerdown', (event) => { startX = event.clientX; });
    rotator.addEventListener('pointerup', (event) => {
        if (startX === null || Math.abs(event.clientX - startX) < 45) return;
        showSlide(active + (event.clientX < startX ? 1 : -1));
        start();
        startX = null;
    });
    rotator.addEventListener('pointerenter', stop);
    rotator.addEventListener('pointerleave', start);
    rotator.addEventListener('focusin', stop);
    rotator.addEventListener('focusout', start);

    start();
});

document.querySelectorAll('[data-news-carousel]').forEach((carousel) => {
    const slides = [...carousel.querySelectorAll('[data-news-slide]')];
    const items = [...carousel.querySelectorAll('[data-news-item]')];
    const toggle = carousel.querySelector('[data-news-toggle]');
    if (slides.length < 2) return;

    let active = 0;
    let paused = prefersReducedMotion;
    let timer = null;

    const show = (index) => {
        active = (index + slides.length) % slides.length;
        slides.forEach((slide, slideIndex) => { slide.hidden = slideIndex !== active; });
        items.forEach((item, itemIndex) => {
            const isActive = itemIndex === active;
            item.classList.toggle('is-active', isActive);
            if (isActive) item.setAttribute('aria-current', 'true');
            else item.removeAttribute('aria-current');
        });
    };

    const stop = () => {
        window.clearInterval(timer);
        timer = null;
    };

    const start = () => {
        stop();
        if (paused || document.hidden || carousel.matches(':hover') || carousel.contains(document.activeElement)) return;
        timer = window.setInterval(() => show(active + 1), 5000);
    };

    const updateToggle = () => {
        if (!toggle) return;
        const label = paused ? 'Putar pergantian berita' : 'Jeda pergantian berita';
        toggle.setAttribute('aria-label', label);
        toggle.title = label;
        toggle.querySelectorAll('[data-news-toggle-icon]').forEach((icon) => {
            icon.hidden = (icon.dataset.newsToggleIcon === 'pause') === paused;
        });
    };

    items.forEach((item, index) => {
        item.addEventListener('pointerenter', () => show(index));
        item.addEventListener('focus', () => show(index));
    });
    toggle?.addEventListener('click', () => {
        paused = !paused;
        updateToggle();
        start();
    });
    carousel.addEventListener('pointerenter', stop);
    carousel.addEventListener('pointerleave', start);
    carousel.addEventListener('focusin', stop);
    carousel.addEventListener('focusout', () => window.setTimeout(start, 0));
    document.addEventListener('visibilitychange', start);

    updateToggle();
    start();
});

document.querySelectorAll('[data-count-up]').forEach((element) => {
    const target = Number(element.dataset.countUp);
    if (!Number.isFinite(target) || target <= 0 || !('IntersectionObserver' in window)) return;
    const finalLabel = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(target);
    const animate = () => {
        if (prefersReducedMotion) {
            element.textContent = finalLabel;
            return;
        }
        const duration = 900;
        const started = performance.now();
        const step = (now) => {
            const progress = Math.min(1, (now - started) / duration);
            const eased = 1 - ((1 - progress) ** 3);
            element.textContent = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(target * eased);
            if (progress < 1) requestAnimationFrame(step);
            else element.textContent = finalLabel;
        };
        requestAnimationFrame(step);
    };
    const observer = new IntersectionObserver((entries) => {
        if (!entries[0].isIntersecting) return;
        animate();
        observer.disconnect();
    }, { threshold: 0.4 });
    observer.observe(element);
});

const agendaCalendar = document.querySelector('[data-agenda-calendar]');
const agendaList = document.querySelector('[data-agenda-list]');
const agendaButtons = [...document.querySelectorAll('[data-agenda-view]')];
if (agendaCalendar && agendaList && agendaButtons.length) {
    const setAgendaView = (view) => {
        const isCalendar = view === 'calendar';
        agendaCalendar.classList.toggle('is-visible', isCalendar);
        agendaCalendar.classList.toggle('is-hidden', !isCalendar);
        agendaList.hidden = isCalendar;
        agendaButtons.forEach((button) => button.setAttribute('aria-pressed', String(button.dataset.agendaView === view)));
    };
    const defaultView = window.matchMedia('(min-width: 821px)').matches ? 'calendar' : 'list';
    setAgendaView(defaultView);
    agendaButtons.forEach((button) => button.addEventListener('click', () => setAgendaView(button.dataset.agendaView)));
}

document.querySelectorAll('[data-media-tab]').forEach((tab) => {
    tab.addEventListener('click', () => {
        const root = tab.closest('main');
        root?.querySelectorAll('[data-media-tab]').forEach((button) => {
            const active = button === tab;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-selected', String(active));
        });
        root?.querySelectorAll('[data-media-panel]').forEach((panel) => { panel.hidden = panel.dataset.mediaPanel !== tab.dataset.mediaTab; });
    });
});

const settingsTabs = [...document.querySelectorAll('[data-settings-tab]')];
if (settingsTabs.length) {
    const setSettingsGroup = (key, focus = false) => {
        settingsTabs.forEach((tab) => {
            const active = tab.dataset.settingsTab === key;
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
        });
        document.querySelectorAll('[data-settings-panel]').forEach((panel) => {
            panel.hidden = panel.dataset.settingsPanel !== key;
        });
        if (focus) settingsTabs.find((tab) => tab.dataset.settingsTab === key)?.focus();
    };

    settingsTabs.forEach((tab, index) => {
        tab.addEventListener('click', () => setSettingsGroup(tab.dataset.settingsTab));
        tab.addEventListener('keydown', (event) => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            const nextIndex = event.key === 'Home' ? 0
                : event.key === 'End' ? settingsTabs.length - 1
                    : (index + (event.key === 'ArrowRight' ? 1 : -1) + settingsTabs.length) % settingsTabs.length;
            setSettingsGroup(settingsTabs[nextIndex].dataset.settingsTab, true);
        });
    });
    const panelWithError = document.querySelector('[data-settings-panel] .admin-field-error')?.closest('[data-settings-panel]');
    setSettingsGroup(panelWithError?.dataset.settingsPanel || settingsTabs[0].dataset.settingsTab);
}

document.querySelectorAll('[data-service-hours-row]').forEach((row) => {
    const closed = row.querySelector('[data-service-hours-closed]');
    const timeFields = [...row.querySelectorAll('[data-service-hours-time]')];
    const updateServiceHoursFields = () => {
        timeFields.forEach((field) => {
            field.disabled = Boolean(closed?.checked);
        });
    };
    closed?.addEventListener('change', updateServiceHoursFields);
    updateServiceHoursFields();
});

document.querySelectorAll('[data-menu-form]').forEach((form) => {
    const destinationType = form.querySelector('[data-menu-destination-type]');
    const location = form.querySelector('[data-menu-location]');
    const parentSelect = form.querySelector('[name="parent_id"]');
    const updateDestinationFields = () => {
        form.querySelectorAll('[data-menu-destination-field]').forEach((field) => {
            const active = field.dataset.menuDestinationField === destinationType?.value;
            field.hidden = !active;
            field.querySelectorAll('input, select').forEach((input) => { input.disabled = !active; });
        });
    };
    const updateParentChoices = () => {
        if (!parentSelect || !location) return;
        [...parentSelect.options].forEach((option) => {
            if (!option.dataset.menuParentLocation) return;
            option.disabled = option.dataset.menuParentLocation !== location.value;
        });
        if (parentSelect.selectedOptions[0]?.disabled) parentSelect.value = '';
    };
    destinationType?.addEventListener('change', updateDestinationFields);
    location?.addEventListener('change', updateParentChoices);
    updateDestinationFields();
    updateParentChoices();
});

document.querySelectorAll('[data-menu-sort-list]').forEach((list) => {
    let draggedItem = null;
    const updateMenuOrder = () => {
        list.querySelectorAll('[data-menu-sort-item]').forEach((item, index) => {
            const order = index + 1;
            const input = item.querySelector('input[name^="sort_order["]');
            const label = item.querySelector('.admin-menu-order-number');
            if (input) input.value = String(order);
            if (label) label.textContent = `Urutan ${order}`;
        });
    };
    list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-menu-sort-move]');
        const item = button?.closest('[data-menu-sort-item]');
        if (!button || !item) return;
        if (button.dataset.menuSortMove === 'up' && item.previousElementSibling) {
            list.insertBefore(item, item.previousElementSibling);
        } else if (button.dataset.menuSortMove === 'down' && item.nextElementSibling) {
            list.insertBefore(item.nextElementSibling, item);
        }
        updateMenuOrder();
        button.focus();
    });
    list.addEventListener('dragstart', (event) => {
        draggedItem = event.target.closest('[data-menu-sort-item]');
        if (!draggedItem) return;
        draggedItem.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
    });
    list.addEventListener('dragover', (event) => {
        event.preventDefault();
        const target = event.target.closest('[data-menu-sort-item]');
        if (!draggedItem || !target || target === draggedItem) return;
        const bounds = target.getBoundingClientRect();
        list.insertBefore(draggedItem, event.clientY > bounds.top + bounds.height / 2 ? target.nextSibling : target);
    });
    list.addEventListener('dragend', () => {
        draggedItem?.classList.remove('is-dragging');
        draggedItem = null;
        updateMenuOrder();
    });
    list.closest('form')?.addEventListener('submit', updateMenuOrder);
    updateMenuOrder();
});

document.querySelectorAll('.admin-statistics-form').forEach((form) => {
    const grid = form.querySelector('[data-statistics-grid]');
    const rowTemplate = form.querySelector('[data-statistics-row-template]');
    const deleteIds = form.querySelector('[data-statistics-delete-ids]');
    const chart = form.closest('.admin-statistics-grid-layout')?.querySelector('[data-statistics-chart]');
    let nextIndex = grid?.querySelectorAll('[data-statistics-row]').length || 0;
    if (!grid || !rowTemplate) return;

    const updateRows = () => {
        const rows = [...grid.querySelectorAll('[data-statistics-row]')];
        rows.forEach((row, index) => {
            row.querySelectorAll('[name]').forEach((input) => {
                input.name = input.name.replace(/items\[\d+\]/, `items[${index}]`);
            });
            const label = row.querySelector('input[name$="[label]"]');
            const value = row.querySelector('input[name$="[value]"]');
            if (label) label.setAttribute('aria-label', `Nama data baris ${index + 1}`);
            if (value) value.setAttribute('aria-label', `Nilai baris ${index + 1}`);
        });

        if (!chart) return;
        chart.replaceChildren();
        const chartRows = rows.map((row) => ({
            label: row.querySelector('input[name$="[label]"]')?.value.trim() || '',
            value: Number(row.querySelector('input[name$="[value]"]')?.value || 0),
        })).filter((row) => row.label !== '');
        const maxValue = Math.max(1, ...chartRows.map((row) => row.value));
        if (!chartRows.length) {
            const empty = document.createElement('p');
            empty.className = 'admin-muted';
            empty.textContent = 'Tambahkan data untuk melihat pratinjau.';
            chart.append(empty);
            return;
        }
        chartRows.forEach((row) => {
            const element = document.createElement('div');
            element.className = 'admin-statistics-chart-row';
            const label = document.createElement('span');
            label.textContent = row.label;
            const progress = document.createElement('progress');
            progress.max = maxValue;
            progress.value = row.value;
            progress.setAttribute('aria-label', `${row.label}: ${row.value}`);
            const value = document.createElement('strong');
            value.textContent = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(row.value);
            element.append(label, progress, value);
            chart.append(element);
        });
    };

    form.closest('.admin-card')?.querySelector('[data-statistics-add]')?.addEventListener('click', () => {
        const fragment = document.createElement('template');
        fragment.innerHTML = rowTemplate.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        grid.append(fragment.content);
        updateRows();
        grid.lastElementChild?.querySelector('input[name$="[label]"]')?.focus();
    });
    grid.addEventListener('click', (event) => {
        const button = event.target.closest('[data-statistics-remove]');
        const row = button?.closest('[data-statistics-row]');
        if (!button || !row) return;
        const id = row.querySelector('input[name$="[id]"]')?.value;
        if (id && deleteIds) {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'delete_ids[]';
            input.value = id;
            deleteIds.append(input);
        }
        row.remove();
        updateRows();
    });
    grid.addEventListener('input', updateRows);
    form.addEventListener('submit', updateRows);
    updateRows();
});

document.querySelectorAll('[data-load-video]').forEach((button) => {
    button.addEventListener('click', () => {
        const id = button.dataset.youtubeId;
        if (!/^[A-Za-z0-9_-]{11}$/.test(id || '')) return;
        const frame = document.createElement('iframe');
        frame.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(id)}?autoplay=1&rel=0`;
        frame.title = button.getAttribute('aria-label') || 'Video YouTube';
        frame.loading = 'lazy';
        frame.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
        frame.referrerPolicy = 'strict-origin-when-cross-origin';
        frame.allowFullscreen = true;
        button.closest('[data-video-card]')?.replaceChildren(frame);
    });
});

const lightbox = document.querySelector('[data-lightbox]');
const lightboxImage = lightbox?.querySelector('[data-lightbox-image]');
const lightboxCaption = lightbox?.querySelector('[data-lightbox-caption]');
const lightboxCount = lightbox?.querySelector('[data-lightbox-count]');
let lightboxItems = [];
let lightboxIndex = 0;
const renderLightbox = () => {
    const item = lightboxItems[lightboxIndex];
    if (!item || !lightboxImage) return;
    lightboxImage.src = item.dataset.lightboxSrc;
    lightboxImage.alt = item.dataset.lightboxCaption || '';
    if (lightboxCaption) lightboxCaption.textContent = item.dataset.lightboxCaption || '';
    if (lightboxCount) lightboxCount.textContent = `${lightboxIndex + 1} / ${lightboxItems.length}`;
    const next = lightboxItems[(lightboxIndex + 1) % lightboxItems.length];
    if (next && next !== item) { const preload = new Image(); preload.src = next.dataset.lightboxSrc; }
    lightbox?.querySelector('[data-lightbox-prev]')?.toggleAttribute('hidden', lightboxItems.length < 2);
    lightbox?.querySelector('[data-lightbox-next]')?.toggleAttribute('hidden', lightboxItems.length < 2);
};
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-lightbox-open]');
    if (!trigger || !lightbox) return;
    const group = trigger.closest('[data-lightbox-gallery]');
    lightboxItems = group ? [...group.querySelectorAll('[data-lightbox-open]')] : [trigger];
    lightboxIndex = Math.max(0, lightboxItems.indexOf(trigger));
    renderLightbox();
    lightbox.showModal();
});
const moveLightbox = (offset) => {
    if (!lightboxItems.length) return;
    lightboxIndex = (lightboxIndex + offset + lightboxItems.length) % lightboxItems.length;
    renderLightbox();
};
lightbox?.querySelector('[data-lightbox-close]')?.addEventListener('click', () => lightbox.close());
lightbox?.querySelector('[data-lightbox-prev]')?.addEventListener('click', () => moveLightbox(-1));
lightbox?.querySelector('[data-lightbox-next]')?.addEventListener('click', () => moveLightbox(1));
lightbox?.addEventListener('click', (event) => { if (event.target === lightbox) lightbox.close(); });
lightbox?.addEventListener('keydown', (event) => {
    if (event.key === 'ArrowLeft') moveLightbox(-1);
    if (event.key === 'ArrowRight') moveLightbox(1);
});
let lightboxStartX = null;
lightbox?.addEventListener('touchstart', (event) => { lightboxStartX = event.changedTouches[0]?.clientX ?? null; }, { passive: true });
lightbox?.addEventListener('touchend', (event) => {
    const endX = event.changedTouches[0]?.clientX;
    if (lightboxStartX === null || endX === undefined || Math.abs(endX - lightboxStartX) < 45) return;
    moveLightbox(endX < lightboxStartX ? 1 : -1);
    lightboxStartX = null;
}, { passive: true });

document.querySelectorAll('[data-budget-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const id = button.dataset.budgetToggle;
        const expanded = button.getAttribute('aria-expanded') === 'true';
        button.setAttribute('aria-expanded', String(!expanded));
        button.textContent = expanded ? '+' : '−';
        button.setAttribute('aria-label', `${expanded ? 'Buka' : 'Tutup'} rincian ${button.closest('tr')?.querySelector('th')?.textContent.trim() || ''}`);
        const parentTable = button.closest('table');
        parentTable?.querySelectorAll('[data-budget-row]').forEach((row) => {
            const ancestors = row.dataset.budgetAncestors.split(',').filter(Boolean);
            if (!ancestors.includes(id)) return;
            const collapsedAncestor = ancestors.find((ancestor) => parentTable.querySelector(`[data-budget-toggle="${ancestor}"]`)?.getAttribute('aria-expanded') === 'false');
            row.hidden = Boolean(collapsedAncestor);
        });
    });
});

document.querySelectorAll('[data-download-chart]').forEach((button) => {
    button.addEventListener('click', () => {
        const svg = button.closest('.stat-visual-layout')?.querySelector('svg');
        if (!svg) return;
        const copy = svg.cloneNode(true);
        copy.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
        const tokenNames = ['--primary-300', '--primary-600', '--accent-500', '--info', '--warning', '--chart-6', '--surface-alt', '--text'];
        const rootStyles = getComputedStyle(document.documentElement);
        const tokenStyle = document.createElementNS('http://www.w3.org/2000/svg', 'style');
        tokenStyle.textContent = `:root{${tokenNames.map((name) => `${name}:${rootStyles.getPropertyValue(name).trim()}`).join(';')}}`;
        copy.prepend(tokenStyle);
        const blob = new Blob([new XMLSerializer().serializeToString(copy)], { type: 'image/svg+xml;charset=utf-8' });
        const url = URL.createObjectURL(blob);
        const anchor = document.createElement('a');
        anchor.href = url;
        anchor.download = `grafik-statistik-${Date.now()}.svg`;
        anchor.click();
        URL.revokeObjectURL(url);
    });
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeMenu();
});

const adminSidebar = document.querySelector('[data-admin-menu-toggle]');
const adminBackdrop = document.querySelector('[data-admin-backdrop]');
const setAdminDrawer = (open) => {
    const sidebar = document.querySelector('#admin-sidebar');
    if (!sidebar || !adminSidebar) return;
    sidebar.classList.toggle('is-open', open);
    document.body.classList.toggle('has-mobile-navigation', open);
    adminSidebar.setAttribute('aria-expanded', String(open));
    adminSidebar.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    if (adminBackdrop) adminBackdrop.hidden = !open;
    if (open) sidebar.querySelector('a')?.focus();
    else adminSidebar.focus();
};
adminSidebar?.addEventListener('click', () => setAdminDrawer(!document.querySelector('#admin-sidebar')?.classList.contains('is-open')));
adminBackdrop?.addEventListener('click', () => setAdminDrawer(false));
document.querySelector('#admin-sidebar')?.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setAdminDrawer(false);
});

const editorTags = new Set(['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'blockquote', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'a', 'img', 'hr', 'figure', 'figcaption', 'iframe', 'table', 'thead', 'tbody', 'tr', 'th', 'td']);
const cleanEditorHtml = (html) => {
    const parsed = new DOMParser().parseFromString(`<body>${html}</body>`, 'text/html');
    const cleanNode = (node) => {
        if (node.nodeType === Node.TEXT_NODE) return document.createTextNode(node.textContent || '');
        if (node.nodeType !== Node.ELEMENT_NODE) return null;
        const tag = node.tagName.toLowerCase();
        if (['script', 'style', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'video', 'audio', 'source', 'template'].includes(tag)) return null;
        if (!editorTags.has(tag)) {
            const fragment = document.createDocumentFragment();
            [...node.childNodes].forEach((child) => {
                const cleaned = cleanNode(child);
                if (cleaned) fragment.append(cleaned);
            });
            return fragment;
        }

        const element = document.createElement(tag);
        if (tag === 'a') {
            const href = node.getAttribute('href') || '';
            try {
                const parsedUrl = new URL(href, window.location.origin);
                if (['http:', 'https:', 'mailto:', 'tel:'].includes(parsedUrl.protocol)) {
                    element.setAttribute('href', href);
                    if (parsedUrl.origin !== window.location.origin) {
                        element.setAttribute('target', '_blank');
                        element.setAttribute('rel', 'noopener noreferrer');
                    }
                }
            } catch { /* Abaikan alamat tautan yang tidak valid. */ }
            if (node.getAttribute('title')) element.setAttribute('title', node.getAttribute('title'));
        }
        if (tag === 'img') {
            try {
                const imageUrl = new URL(node.getAttribute('src') || '', window.location.origin);
                if (imageUrl.origin !== window.location.origin || !/^\/(storage|images)\//.test(imageUrl.pathname)) return null;
                element.setAttribute('src', imageUrl.href);
                element.setAttribute('alt', (node.getAttribute('alt') || '').slice(0, 255));
                element.setAttribute('loading', 'lazy');
            } catch { return null; }
        }
        if (tag === 'iframe') {
            try {
                const videoUrl = new URL(node.getAttribute('src') || '');
                if (videoUrl.origin !== 'https://www.youtube-nocookie.com' || !/^\/embed\/[A-Za-z0-9_-]{11}$/.test(videoUrl.pathname)) return null;
                element.setAttribute('src', `${videoUrl.origin}${videoUrl.pathname}`);
                element.setAttribute('title', (node.getAttribute('title') || 'Video YouTube').slice(0, 255));
                element.setAttribute('loading', 'lazy');
                element.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
                element.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share');
                element.setAttribute('allowfullscreen', '');
            } catch { return null; }
        }
        if (tag === 'th' || tag === 'td') {
            ['colspan', 'rowspan'].forEach((attribute) => {
                const value = Number(node.getAttribute(attribute));
                if (Number.isInteger(value) && value >= 1 && value <= 20) element.setAttribute(attribute, String(value));
            });
        }
        if (!['img', 'hr', 'iframe'].includes(tag)) {
            [...node.childNodes].forEach((child) => {
                const cleaned = cleanNode(child);
                if (cleaned) element.append(cleaned);
            });
        }
        return element;
    };

    const fragment = document.createDocumentFragment();
    [...parsed.body.childNodes].forEach((node) => {
        const cleaned = cleanNode(node);
        if (cleaned) fragment.append(cleaned);
    });
    const container = document.createElement('div');
    container.append(fragment);
    return container.innerHTML;
};

const escapeEditorHtml = (value) => String(value).replace(/[&<>"']/g, (character) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' })[character]);
document.querySelectorAll('[data-richtext]').forEach((editor) => {
    const source = editor.querySelector('[data-richtext-editor]');
    const surface = editor.querySelector('[data-editor-surface]');
    const count = editor.querySelector('[data-editor-count]');
    if (!source || !surface) return;
    if (typeof document.execCommand !== 'function') {
        surface.hidden = true;
        surface.removeAttribute('data-editor-required');
        source.classList.remove('admin-richtext-source');
        source.required = true;
        return;
    }

    surface.innerHTML = cleanEditorHtml(source.value);
    const syncSource = () => {
        source.value = cleanEditorHtml(surface.innerHTML);
        const words = surface.innerText.trim().split(/\s+/).filter(Boolean).length;
        if (count) count.textContent = `${words} kata · sekitar ${words ? Math.max(1, Math.ceil(words / 200)) : 0} menit baca`;
    };
    syncSource();
    surface.addEventListener('input', syncSource);
    surface.addEventListener('paste', (event) => {
        event.preventDefault();
        const html = event.clipboardData?.getData('text/html');
        const textContent = event.clipboardData?.getData('text/plain') || '';
        const safeHtml = cleanEditorHtml(html || `<p>${escapeEditorHtml(textContent).replace(/\r?\n/g, '<br>')}</p>`);
        surface.focus();
        document.execCommand('insertHTML', false, safeHtml);
        syncSource();
    });
    editor.querySelectorAll('[data-editor-command]').forEach((button) => {
        button.addEventListener('mousedown', (event) => event.preventDefault());
        button.addEventListener('click', () => {
            surface.focus();
            const value = button.dataset.editorValue;
            document.execCommand(button.dataset.editorCommand, false, value ? `<${value}>` : null);
            syncSource();
        });
    });
    editor.querySelector('[data-editor-link]')?.addEventListener('mousedown', (event) => event.preventDefault());
    editor.querySelector('[data-editor-link]')?.addEventListener('click', () => {
        const url = window.prompt('Masukkan alamat tautan (https://, email, atau nomor telepon):');
        if (!url) return;
        try {
            const parsedUrl = new URL(url, window.location.origin);
            if (!['http:', 'https:', 'mailto:', 'tel:'].includes(parsedUrl.protocol)) throw new Error('Tautan tidak didukung');
            surface.focus();
            document.execCommand('createLink', false, url);
            syncSource();
        } catch {
            showToast('Alamat tautan tidak valid.');
        }
    });
    editor.querySelector('[data-editor-table]')?.addEventListener('click', () => {
        surface.focus();
        document.execCommand('insertHTML', false, '<table><tbody><tr><td>Isi sel</td><td>Isi sel</td></tr><tr><td>Isi sel</td><td>Isi sel</td></tr></tbody></table>');
        syncSource();
    });
    editor.querySelector('[data-editor-youtube]')?.addEventListener('click', () => {
        const link = window.prompt('Tempel tautan video YouTube:');
        if (!link) return;
        try {
            const url = new URL(link);
            const videoId = url.hostname === 'youtu.be' ? url.pathname.slice(1) : url.searchParams.get('v') || url.pathname.match(/\/embed\/([A-Za-z0-9_-]{11})/)?.[1];
            if (!/^[A-Za-z0-9_-]{11}$/.test(videoId || '')) throw new Error('Invalid YouTube link');
            surface.focus();
            document.execCommand('insertHTML', false, `<iframe src="https://www.youtube-nocookie.com/embed/${videoId}" title="Video YouTube" loading="lazy"></iframe>`);
            syncSource();
        } catch {
            showToast('Tautan YouTube tidak dikenali.');
        }
    });
    editor.querySelector('[data-editor-clear-format]')?.addEventListener('click', () => {
        surface.focus();
        document.execCommand('removeFormat');
        document.execCommand('formatBlock', false, '<P>');
        syncSource();
    });
    editor.querySelector('[data-editor-fullscreen]')?.addEventListener('click', (event) => {
        const fullscreen = editor.classList.toggle('is-fullscreen');
        event.currentTarget.textContent = fullscreen ? 'Tutup layar penuh' : 'Layar penuh';
        if (fullscreen) surface.focus();
    });
});

const editorMediaDialog = document.querySelector('[data-editor-media-dialog]');
let activeEditorSurface = null;
let activeEditorRange = null;
document.querySelectorAll('[data-editor-open-media]').forEach((button) => {
    button.addEventListener('click', () => {
        activeEditorSurface = button.closest('[data-richtext]')?.querySelector('[data-editor-surface]') || null;
        const selection = window.getSelection();
        activeEditorRange = selection?.rangeCount && activeEditorSurface?.contains(selection.getRangeAt(0).commonAncestorContainer)
            ? selection.getRangeAt(0).cloneRange()
            : null;
        if (!editorMediaDialog || !activeEditorSurface) {
            showToast('Unggah gambar terlebih dahulu melalui Pustaka Media.');
            return;
        }
        const choice = editorMediaDialog.querySelector('[data-editor-media-choice]');
        const alt = editorMediaDialog.querySelector('[data-editor-image-alt]');
        if (choice && alt) alt.value = choice.selectedOptions[0]?.dataset.alt || '';
        editorMediaDialog.showModal();
    });
});
editorMediaDialog?.querySelector('[data-editor-media-choice]')?.addEventListener('change', (event) => {
    const alt = editorMediaDialog.querySelector('[data-editor-image-alt]');
    if (alt) alt.value = event.currentTarget.selectedOptions[0]?.dataset.alt || '';
});
editorMediaDialog?.querySelector('[data-editor-insert-media]')?.addEventListener('click', () => {
    const choice = editorMediaDialog.querySelector('[data-editor-media-choice]');
    const alt = editorMediaDialog.querySelector('[data-editor-image-alt]');
    const caption = editorMediaDialog.querySelector('[data-editor-image-caption]');
    if (!activeEditorSurface || !choice?.value || !alt?.value.trim()) {
        showToast('Isi teks alternatif sebelum menyisipkan gambar.');
        return;
    }
    const captionHtml = caption?.value.trim() ? `<figcaption>${escapeEditorHtml(caption.value.trim())}</figcaption>` : '';
    const imageHtml = `<figure><img src="${escapeEditorHtml(choice.value)}" alt="${escapeEditorHtml(alt.value.trim())}" loading="lazy">${captionHtml}</figure>`;
    if (activeEditorRange) {
        const selection = window.getSelection();
        selection?.removeAllRanges();
        selection?.addRange(activeEditorRange);
    }
    activeEditorSurface.focus();
    document.execCommand('insertHTML', false, cleanEditorHtml(imageHtml));
    activeEditorSurface.dispatchEvent(new Event('input', { bubbles: true }));
    editorMediaDialog.close();
});

const gallerySortList = document.querySelector('[data-gallery-sort-list]');
const galleryOrderForm = document.querySelector('#gallery-reorder-form');
if (gallerySortList && galleryOrderForm) {
    const orderInputs = galleryOrderForm.querySelector('[data-gallery-order-inputs]');
    let draggedItem = null;
    const updateGalleryOrder = () => {
        if (!orderInputs) return;
        orderInputs.replaceChildren(...[...gallerySortList.querySelectorAll('[data-gallery-sort-item]')].map((item) => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'order[]';
            input.value = item.dataset.gallerySortItem;
            return input;
        }));
    };
    gallerySortList.addEventListener('dragstart', (event) => {
        draggedItem = event.target.closest('[data-gallery-sort-item]');
        if (!draggedItem) return;
        draggedItem.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', draggedItem.dataset.gallerySortItem);
    });
    gallerySortList.addEventListener('dragover', (event) => {
        event.preventDefault();
        const target = event.target.closest('[data-gallery-sort-item]');
        if (!draggedItem || !target || target === draggedItem) return;
        const bounds = target.getBoundingClientRect();
        const after = event.clientY > bounds.top + bounds.height / 2;
        gallerySortList.insertBefore(draggedItem, after ? target.nextSibling : target);
    });
    gallerySortList.addEventListener('dragend', () => {
        draggedItem?.classList.remove('is-dragging');
        draggedItem = null;
        updateGalleryOrder();
    });
    gallerySortList.addEventListener('click', (event) => {
        const button = event.target.closest('[data-gallery-move]');
        const item = button?.closest('[data-gallery-sort-item]');
        if (!button || !item) return;
        if (button.dataset.galleryMove === 'up' && item.previousElementSibling) {
            gallerySortList.insertBefore(item, item.previousElementSibling);
        } else if (button.dataset.galleryMove === 'down' && item.nextElementSibling) {
            gallerySortList.insertBefore(item.nextElementSibling, item);
        }
        updateGalleryOrder();
        button.focus();
    });
    galleryOrderForm.addEventListener('submit', updateGalleryOrder);
}

document.querySelectorAll('[data-service-repeater-list]').forEach((list) => {
    const group = list.dataset.serviceRepeaterList;
    const template = document.querySelector(`template[data-service-repeater-template="${group}"]`);
    const form = list.closest('form');
    let nextIndex = list.querySelectorAll('[data-service-repeater-item]').length;
    let draggedRow = null;
    const markChanged = () => form?.dispatchEvent(new Event('input', { bubbles: true }));
    const renumberRows = () => {
        list.querySelectorAll('[data-service-repeater-item]').forEach((row, index) => {
            row.querySelectorAll('[name]').forEach((input) => {
                input.name = input.name.replace(new RegExp(`^${group}\\[[^\\]]+\\]`), `${group}[${index}]`);
            });
            const number = row.querySelector('[data-service-step-number]');
            if (number) number.textContent = String(index + 1);
        });
        markChanged();
    };
    list.closest('[data-service-repeater]')?.querySelector(`[data-service-repeater-add="${group}"]`)?.addEventListener('click', () => {
        if (!template) return;
        const fragment = document.createElement('template');
        fragment.innerHTML = template.innerHTML.replaceAll('__INDEX__', String(nextIndex++));
        list.append(fragment.content);
        renumberRows();
        list.lastElementChild?.querySelector('input:not([type="checkbox"]), textarea')?.focus();
    });
    list.addEventListener('click', (event) => {
        const row = event.target.closest('[data-service-repeater-item]');
        if (!row) return;
        if (event.target.closest('[data-service-repeater-remove]')) {
            row.remove();
            renumberRows();
        } else {
            const direction = event.target.closest('[data-service-repeater-move]')?.dataset.serviceRepeaterMove;
            if (direction === 'up' && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
            if (direction === 'down' && row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
            if (direction) {
                renumberRows();
                event.target.closest('button')?.focus();
            }
        }
    });
    list.addEventListener('dragstart', (event) => {
        draggedRow = event.target.closest('[data-service-repeater-item]');
        if (!draggedRow) return;
        draggedRow.classList.add('is-dragging');
        event.dataTransfer.effectAllowed = 'move';
    });
    list.addEventListener('dragover', (event) => {
        event.preventDefault();
        const target = event.target.closest('[data-service-repeater-item]');
        if (!draggedRow || !target || target === draggedRow) return;
        const bounds = target.getBoundingClientRect();
        list.insertBefore(draggedRow, event.clientY > bounds.top + bounds.height / 2 ? target.nextSibling : target);
    });
    list.addEventListener('dragend', () => {
        draggedRow?.classList.remove('is-dragging');
        draggedRow = null;
        renumberRows();
    });
});

const serviceNameInput = document.querySelector('[name="name"]');
const serviceTemplateInput = document.querySelector('[name="whatsapp_template"]');
const whatsappPreview = document.querySelector('[data-whatsapp-preview]');
const updateWhatsappPreview = () => {
    if (!serviceTemplateInput || !whatsappPreview) return;
    whatsappPreview.textContent = serviceTemplateInput.value.replaceAll('{service_name}', serviceNameInput?.value.trim() || 'Nama layanan');
};
serviceNameInput?.addEventListener('input', updateWhatsappPreview);
serviceTemplateInput?.addEventListener('input', updateWhatsappPreview);

document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!window.confirm(form.dataset.confirm || 'Lanjutkan tindakan ini?')) event.preventDefault();
    });
});

const mediaUploadForm = document.querySelector('[data-media-upload-form]');
if (mediaUploadForm) {
    const fileInput = mediaUploadForm.querySelector('input[type="file"]');
    const fileList = mediaUploadForm.querySelector('[data-media-file-list]');
    const progressPanel = mediaUploadForm.querySelector('[data-upload-progress]');
    const progressBar = mediaUploadForm.querySelector('[data-upload-progress-bar]');
    const progressLabel = mediaUploadForm.querySelector('[data-upload-progress-label]');
    const submitButton = mediaUploadForm.querySelector('[data-upload-submit]');

    fileInput?.addEventListener('change', () => {
        fileList?.replaceChildren();
        [...(fileInput.files || [])].forEach((file, index) => {
            const row = document.createElement('div');
            row.className = 'admin-upload-file-row';
            const fileName = document.createElement('strong');
            fileName.textContent = file.name;
            row.append(fileName);

            if (file.type.startsWith('image/')) {
                const label = document.createElement('label');
                const input = document.createElement('input');
                input.name = `alt_text[${index}]`;
                input.type = 'text';
                input.maxLength = 255;
                input.required = true;
                input.placeholder = 'Jelaskan isi gambar untuk pembaca layar';
                label.textContent = 'Teks alternatif gambar';
                label.append(input);
                row.append(label);
            }

            const progress = document.createElement('progress');
            progress.max = 100;
            progress.value = 0;
            progress.hidden = true;
            progress.dataset.fileProgress = String(index);
            row.append(progress);
            fileList?.append(row);
        });
    });

    const compressImage = async (file) => {
        if (!file.type.startsWith('image/') || typeof createImageBitmap !== 'function') return file;
        let bitmap;
        try {
            bitmap = await createImageBitmap(file);
            const scale = Math.min(1, 2400 / Math.max(bitmap.width, bitmap.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(bitmap.width * scale));
            canvas.height = Math.max(1, Math.round(bitmap.height * scale));
            canvas.getContext('2d')?.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.82));
            if (!blob || blob.type !== 'image/webp' || blob.size >= file.size) return file;
            const baseName = file.name.replace(/\.[^.]+$/, '');
            return new File([blob], `${baseName}.webp`, { type: 'image/webp', lastModified: Date.now() });
        } catch {
            return file;
        } finally {
            bitmap?.close();
        }
    };

    mediaUploadForm.addEventListener('submit', async (event) => {
        if (!fileInput?.files?.length || !window.XMLHttpRequest) return;
        event.preventDefault();
        if (submitButton) submitButton.disabled = true;
        if (progressPanel) progressPanel.hidden = false;
        const selectedFiles = [...fileInput.files];
        const preparedFiles = await Promise.all(selectedFiles.map(compressImage));
        const formData = new FormData(mediaUploadForm);
        formData.delete(fileInput.name);
        preparedFiles.forEach((file) => formData.append(fileInput.name, file, file.name));

        const request = new XMLHttpRequest();
        request.open('POST', mediaUploadForm.action);
        request.upload.addEventListener('progress', (progressEvent) => {
            if (!progressEvent.lengthComputable) return;
            const percent = Math.min(100, Math.round(progressEvent.loaded / progressEvent.total * 100));
            if (progressBar) progressBar.value = percent;
            if (progressLabel) progressLabel.textContent = `${percent}%`;
            let remainingBytes = progressEvent.loaded;
            preparedFiles.forEach((file, index) => {
                const uploadedBytes = Math.min(file.size, Math.max(0, remainingBytes));
                remainingBytes -= file.size;
                const fileProgress = mediaUploadForm.querySelector(`[data-file-progress="${index}"]`);
                if (fileProgress) {
                    fileProgress.hidden = false;
                    fileProgress.value = Math.round(uploadedBytes / Math.max(1, file.size) * 100);
                }
            });
        });
        request.addEventListener('load', () => {
            if (request.status >= 200 && request.status < 400) {
                window.location.assign(request.responseURL || window.location.href);
                return;
            }
            if (submitButton) submitButton.disabled = false;
            showToast('Berkas gagal diunggah. Periksa jenis dan ukuran berkas.');
        });
        request.addEventListener('error', () => {
            if (submitButton) submitButton.disabled = false;
            showToast('Koneksi terputus. Coba unggah kembali.');
        });
        request.send(formData);
    });
}

document.querySelectorAll('[data-reveal-password]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = button.parentElement?.querySelector('input');
        if (!input) return;
        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        button.textContent = reveal ? 'Sembunyikan' : 'Lihat';
        button.setAttribute('aria-label', reveal ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    });
});

document.querySelectorAll('[data-strength-password]').forEach((input) => {
    const output = input.closest('form')?.querySelector('[data-password-strength]');
    input.addEventListener('input', () => {
        if (!output) return;
        const password = input.value;
        const score = Number(password.length >= 10) + Number(/[A-Z]/.test(password)) + Number(/[a-z]/.test(password)) + Number(/\d/.test(password));
        output.textContent = password.length === 0 ? 'Minimal 10 karakter, gunakan campuran huruf dan angka.' : score >= 4 ? 'Kata sandi kuat.' : score >= 2 ? 'Kata sandi cukup. Tambahkan variasi huruf dan angka.' : 'Kata sandi masih lemah.';
    });
});

const editorForm = document.querySelector('[data-admin-editor]');
if (editorForm) {
    const draftKey = editorForm.dataset.draftKey;
    let dirty = false;
    let submitting = false;
    const clearDraftKey = document.body.dataset.clearDraft;
    try {
        if (clearDraftKey) localStorage.removeItem(clearDraftKey);
    } catch { /* Penyimpanan lokal mungkin dinonaktifkan oleh peramban. */ }
    const draftControls = [...editorForm.elements].filter((element) => element.name && !['_token', '_method', 'intent'].includes(element.name) && !['file', 'submit', 'button'].includes(element.type));
    const readDraftValues = () => draftControls.map((element) => ({
        name: element.name,
        type: element.type,
        value: element.type === 'select-multiple' ? [...element.selectedOptions].map((option) => option.value) : element.value,
        checked: element.checked,
    }));
    const saveDraft = () => {
        if (!dirty || !draftKey) return;
        try {
            localStorage.setItem(draftKey, JSON.stringify({ values: readDraftValues(), savedAt: Date.now() }));
            const message = editorForm.querySelector('[data-draft-saved]');
            if (message) message.textContent = `Draf lokal tersimpan ${new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit' }).format(new Date())}.`;
        } catch { /* Penyimpanan lokal mungkin dinonaktifkan oleh peramban. */ }
    };
    try {
        const savedDraft = draftKey ? JSON.parse(localStorage.getItem(draftKey) || 'null') : null;
        if (Array.isArray(savedDraft?.values) && window.confirm('Ditemukan draf yang tersimpan di perangkat ini. Pulihkan draf tersebut?')) {
            savedDraft.values.forEach((saved) => {
                const controls = draftControls.filter((element) => element.name === saved.name);
                controls.forEach((element) => {
                    if (element.type === 'checkbox' || element.type === 'radio') {
                        element.checked = Boolean(saved.checked);
                    } else if (element.type === 'select-multiple' && Array.isArray(saved.value)) {
                        [...element.options].forEach((option) => { option.selected = saved.value.includes(option.value); });
                    } else {
                        element.value = saved.value ?? '';
                    }
                });
            });
            dirty = true;
            const message = editorForm.querySelector('[data-draft-saved]');
            if (message) message.textContent = 'Draf lokal terakhir sudah dipulihkan.';
            editorForm.querySelectorAll('[data-richtext-editor]').forEach((source) => {
                const surface = document.getElementById(`${source.id}-surface`);
                if (!surface) return;
                surface.innerHTML = cleanEditorHtml(source.value);
                surface.dispatchEvent(new Event('input', { bubbles: true }));
            });
        }
    } catch { /* Abaikan draf lokal yang tidak dapat dibaca. */ }
    editorForm.addEventListener('input', () => { dirty = true; });
    editorForm.addEventListener('change', () => { dirty = true; });
    const autosaveTimer = window.setInterval(saveDraft, 30000);
    editorForm.addEventListener('submit', (event) => {
        const requiredEditor = editorForm.querySelector('[data-editor-required]');
        if (requiredEditor && !requiredEditor.textContent.trim() && !requiredEditor.querySelector('img')) {
            event.preventDefault();
            requiredEditor.focus();
            showToast('Isi konten ini sebelum menyimpan.');
            return;
        }
        editorForm.querySelectorAll('[data-richtext]').forEach((editor) => {
            const source = editor.querySelector('[data-richtext-editor]');
            const surface = editor.querySelector('[data-editor-surface]');
            if (source && surface) source.value = cleanEditorHtml(surface.innerHTML);
        });
        submitting = true;
        dirty = false;
        window.clearInterval(autosaveTimer);
        try { if (draftKey) localStorage.removeItem(draftKey); } catch { /* Abaikan jika penyimpanan lokal tidak tersedia. */ }
    });
    window.addEventListener('beforeunload', (event) => {
        if (!dirty || submitting) return;
        saveDraft();
        event.preventDefault();
        event.returnValue = '';
    });
}

const slugTitle = document.querySelector('[data-title-field]');
const slugInput = document.querySelector('[data-slug-field]');
slugTitle?.addEventListener('input', () => {
    if (!slugInput || slugInput.dataset.manual === 'true') return;
    slugInput.value = slugTitle.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
});
slugInput?.addEventListener('input', () => { slugInput.dataset.manual = 'true'; });

document.querySelectorAll('[data-character-count]').forEach((counter) => {
    const target = document.getElementById(counter.dataset.for);
    const update = () => { counter.textContent = `${target?.value.length ?? 0} karakter`; };
    target?.addEventListener('input', update);
    update();
});

if (document.body.classList.contains('admin-shell')) {
    const idleDialog = document.querySelector('[data-admin-idle-dialog]');
    const stayButton = document.querySelector('[data-admin-stay]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
    let idleWarningTimer;
    let idleExpiryTimer;
    let lastInteractionAt = Date.now();
    const sessionUrl = document.body.dataset.idleUrl;
    const keepSessionAlive = async () => {
        try {
            const response = await fetch(sessionUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': csrfToken || '', 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            });
            if (!response.ok || response.redirected) {
                window.location.assign(response.url || '/admin/login');
                return false;
            }
            return true;
        } catch {
            window.location.assign('/admin/login');
            return false;
        }
    };
    const scheduleIdleWarning = () => {
        window.clearTimeout(idleWarningTimer);
        idleWarningTimer = window.setTimeout(() => {
            idleDialog?.showModal();
            idleExpiryTimer = window.setTimeout(() => window.location.reload(), 2 * 60 * 1000);
        }, 28 * 60 * 1000);
    };
    const recordAdminInteraction = () => {
        if (idleDialog?.open) return;
        lastInteractionAt = Date.now();
        scheduleIdleWarning();
    };
    scheduleIdleWarning();
    ['pointerdown', 'keydown', 'touchstart'].forEach((eventName) => {
        document.addEventListener(eventName, recordAdminInteraction, { passive: true });
    });
    window.setInterval(() => {
        if (Date.now() - lastInteractionAt < 5 * 60 * 1000) keepSessionAlive();
    }, 5 * 60 * 1000);
    idleDialog?.addEventListener('cancel', (event) => event.preventDefault());
    stayButton?.addEventListener('click', async () => {
        if (! await keepSessionAlive()) return;
        window.clearTimeout(idleExpiryTimer);
        idleDialog?.close();
        lastInteractionAt = Date.now();
        scheduleIdleWarning();
    });
}
