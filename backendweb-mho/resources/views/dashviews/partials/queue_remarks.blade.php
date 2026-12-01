
<div id="mhoQueueRemarkPanel"
     class="hidden fixed z-[140] w-60 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-[0_16px_40px_rgba(15,23,42,0.18)]"
     role="dialog" aria-label="Queue remark">
    <div class="flex items-center justify-between gap-2 border-b border-slate-100 px-3 py-2">
        <span id="mhoQueueRemarkTitle" class="text-[0.68rem] font-semibold uppercase tracking-widest text-slate-400">Reason</span>
        <button type="button" data-remark-close aria-label="Close"
                class="text-slate-400 transition-colors hover:text-slate-600">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
        </button>
    </div>
    <div id="mhoQueueRemarkBody" class="py-1"></div>
</div>

<div id="mhoQueuePositionBackdrop" class="hidden fixed inset-0 z-[150] items-center justify-center bg-slate-950/30 p-4" role="dialog" aria-modal="true" aria-labelledby="mhoQueuePositionTitle">
    <div class="w-full max-w-sm overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_20px_60px_rgba(15,23,42,0.22)]">
        <div class="border-b border-slate-100 px-4 py-3">
            <h2 id="mhoQueuePositionTitle" class="text-sm font-semibold text-slate-800">Queue patient</h2>
            <p class="mt-1 text-[0.75rem] text-slate-500">Choose where to place this patient in the active queue.</p>
        </div>
        <div class="space-y-2 px-4 py-3 text-[0.8rem] text-slate-700">
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 hover:bg-slate-50">
                <input type="radio" name="mhoQueuePositionChoice" value="last" checked class="accent-green-600">
                Last in line
            </label>
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 hover:bg-slate-50">
                <input type="radio" name="mhoQueuePositionChoice" value="second" class="accent-green-600">
                Second in line
            </label>
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 hover:bg-slate-50">
                <input type="radio" name="mhoQueuePositionChoice" value="specific" class="accent-green-600">
                Specify position in line
            </label>
            <input id="mhoQueuePositionInput" type="number" min="1" step="1" class="hidden h-9 w-full rounded-lg border border-slate-200 px-3 text-[0.8rem] text-slate-800 outline-none focus:border-green-500" placeholder="Position number" aria-label="Queue position">
            <p id="mhoQueuePositionError" class="hidden text-[0.72rem] text-red-600">Enter a valid position number.</p>
        </div>
        <div class="flex justify-end gap-2 border-t border-slate-100 px-4 py-3">
            <button type="button" data-queue-position-cancel class="h-8 rounded-lg border border-slate-200 bg-white px-3 text-[0.74rem] font-semibold text-slate-600 hover:bg-slate-50">Cancel</button>
            <button type="button" data-queue-position-apply class="h-8 rounded-lg bg-green-600 px-3 text-[0.74rem] font-semibold text-white hover:bg-green-700">Queue patient</button>
        </div>
    </div>
</div>

<script>
(function () {
    function findMenu(container) {
        var localMenu = container ? container.querySelector('.reception-status-dropdown-menu') : null;
        if (localMenu) return localMenu;
        var menus = document.querySelectorAll('.reception-status-dropdown-menu');
        for (var i = 0; i < menus.length; i++) {
            if (menus[i].__queueDropdownContainer === container) return menus[i];
        }
        return null;
    }

    function restoreMenu(menu) {
        if (!menu) return;
        menu.classList.add('hidden');
        var state = menu.__queueDropdownState;
        if (!state) return;

        if (state.parent && document.documentElement.contains(state.parent)) {
            state.parent.insertBefore(menu, state.nextSibling && state.nextSibling.parentNode === state.parent ? state.nextSibling : null);
            menu.classList.remove('fixed', 'z-[200]');
            menu.classList.add('absolute', 'right-0', 'top-full', 'mt-1', 'z-50');
            if (state.style === null) menu.removeAttribute('style');
            else menu.setAttribute('style', state.style);
        } else {
            menu.remove();
        }
        delete menu.__queueDropdownContainer;
        delete menu.__queueDropdownState;
    }

    function closeAllMenus() {
        var menus = document.querySelectorAll('.reception-status-dropdown-menu');
        Array.prototype.forEach.call(menus, restoreMenu);
    }

    window.mhoQueueDropdown = {
        toggle: function (container) {
            var menu = findMenu(container);
            if (!menu) return;
            var wasOpen = !menu.classList.contains('hidden');
            closeAllMenus();
            if (wasOpen) return;

            var trigger = container.querySelector('.reception-status-dropdown-trigger');
            if (!trigger) return;
            menu.__queueDropdownState = {
                parent: menu.parentNode,
                nextSibling: menu.nextSibling,
                style: menu.getAttribute('style')
            };
            menu.__queueDropdownContainer = container;
            menu.classList.remove('hidden', 'absolute', 'right-0', 'top-full', 'mt-1', 'z-50');
            menu.classList.add('fixed', 'z-[200]');
            document.body.appendChild(menu);

            var rect = trigger.getBoundingClientRect();
            var width = menu.offsetWidth || 150;
            var height = menu.offsetHeight || 160;
            var left = Math.max(8, Math.min(rect.right - width, window.innerWidth - width - 8));
            var top = rect.bottom + 4;
            if (top + height > window.innerHeight - 8 && rect.top - height - 4 >= 8) {
                top = rect.top - height - 4;
            }
            menu.style.position = 'fixed';
            menu.style.left = left + 'px';
            menu.style.top = top + 'px';
            menu.style.right = 'auto';
            menu.style.zIndex = '2000';
        },
        close: restoreMenu,
        closeAll: closeAllMenus
    };

    if (window.__mhoQueueDropdownScroll) {
        window.removeEventListener('scroll', window.__mhoQueueDropdownScroll, true);
    }
    window.__mhoQueueDropdownScroll = closeAllMenus;
    window.addEventListener('scroll', window.__mhoQueueDropdownScroll, true);
    if (window.__mhoQueueDropdownResize) {
        window.removeEventListener('resize', window.__mhoQueueDropdownResize);
    }
    window.__mhoQueueDropdownResize = closeAllMenus;
    window.addEventListener('resize', window.__mhoQueueDropdownResize);

    var positionBackdrop = document.getElementById('mhoQueuePositionBackdrop');
    var positionInput = document.getElementById('mhoQueuePositionInput');
    var positionError = document.getElementById('mhoQueuePositionError');
    var positionCallback = null;

    window.mhoOpenQueuePositionModal = function (callback) {
        if (!positionBackdrop || typeof callback !== 'function') return;
        positionCallback = callback;
        var defaultChoice = positionBackdrop.querySelector('input[name="mhoQueuePositionChoice"][value="last"]');
        if (defaultChoice) defaultChoice.checked = true;
        if (positionInput) {
            positionInput.value = '';
            positionInput.classList.add('hidden');
        }
        if (positionError) positionError.classList.add('hidden');
        positionBackdrop.classList.remove('hidden');
        positionBackdrop.classList.add('flex');
    };

    function closePositionModal() {
        if (positionBackdrop) {
            positionBackdrop.classList.add('hidden');
            positionBackdrop.classList.remove('flex');
        }
        positionCallback = null;
    }

    if (positionBackdrop) {
        positionBackdrop.addEventListener('change', function (event) {
            var choice = event.target && event.target.value;
            if (positionInput) positionInput.classList.toggle('hidden', choice !== 'specific');
            if (positionError) positionError.classList.add('hidden');
            if (choice === 'specific' && positionInput) positionInput.focus();
        });
        positionBackdrop.addEventListener('click', function (event) {
            var target = event.target;
            if (target === positionBackdrop || (target && target.closest && target.closest('[data-queue-position-cancel]'))) {
                closePositionModal();
                return;
            }
            if (!target || !target.closest || !target.closest('[data-queue-position-apply]')) return;

            var selected = positionBackdrop.querySelector('input[name="mhoQueuePositionChoice"]:checked');
            var choice = selected ? selected.value : 'last';
            var placement = { requeue_position: choice };
            if (choice === 'specific') {
                var number = positionInput ? Number(positionInput.value) : 0;
                if (!Number.isInteger(number) || number < 1) {
                    if (positionError) positionError.classList.remove('hidden');
                    if (positionInput) positionInput.focus();
                    return;
                }
                placement.position = number;
            }

            var callback = positionCallback;
            closePositionModal();
            if (callback) callback(placement);
        });
        if (window.__mhoQueuePositionKeydown) {
            document.removeEventListener('keydown', window.__mhoQueuePositionKeydown);
        }
        window.__mhoQueuePositionKeydown = function (event) {
            if (event.key === 'Escape' && !positionBackdrop.classList.contains('hidden')) closePositionModal();
        };
        document.addEventListener('keydown', window.__mhoQueuePositionKeydown);
    }

    // Reasons are stored as-is on the queue row.
    var REASONS = {
        skipped: ['Wala sa pag tawag', 'Wala ni tunga'],
        on_hold: ['Gahulat sa Lab result', 'Gahulat sa documento'],
        un_queued: ['Wala sa queue']
    };
    var TITLES = {
        skipped: 'Why skip this patient?',
        on_hold: 'Why hold this patient?',
        un_queued: 'Why unqueue this patient?'
    };

    var panel = document.getElementById('mhoQueueRemarkPanel');
    if (!panel) return;

    var titleEl = document.getElementById('mhoQueueRemarkTitle');
    var bodyEl = document.getElementById('mhoQueueRemarkBody');
    var store = {};
    var currentItem = null;
    var currentStatus = '';
    var closeTimer = null;
    // The "Others (specify)" form stays put while it is open: the hover-out
    // and scroll handlers used to close the panel (or rebuild it) on the way
    // to the input, which is why it could not be clicked into.
    var formOpen = false;

    // Read once per status update - the value is cleared on read so a later
    // click without a reason falls back to the default.
    window.mhoTakeQueueRemark = function (queueId, status) {
        var key = String(queueId) + ':' + String(status);
        var value = store[key];
        delete store[key];
        return value || '';
    };

    function esc(v) {
        return String(v == null ? '' : v)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function cancelClose() {
        if (closeTimer) { clearTimeout(closeTimer); closeTimer = null; }
    }

    function scheduleClose() {
        cancelClose();
        closeTimer = setTimeout(closePanel, 320);
    }

    function closePanel() {
        cancelClose();
        formOpen = false;
        panel.classList.add('hidden');
        currentItem = null;
        currentStatus = '';
    }

    function render(status) {
        formOpen = false;
        titleEl.textContent = TITLES[status] || 'Reason';
        var html = '';
        (REASONS[status] || []).forEach(function (label) {
            html += '<button type="button" data-remark-option="' + esc(label) + '" ' +
                'class="flex w-full items-center gap-2 px-3 py-2 text-left text-[0.78rem] text-slate-700 hover:bg-slate-50">' +
                esc(label) + '</button>';
        });
        if (status === 'on_hold' || status === 'un_queued') {
            html += '<button type="button" data-remark-other ' +
                'class="mt-1 flex w-full items-center gap-2 border-t border-slate-100 px-3 py-2 text-left text-[0.78rem] text-slate-500 hover:bg-slate-50">' +
                'Others (specify)</button>';
        }
        bodyEl.innerHTML = html;
    }

    function renderOtherForm() {
        formOpen = true;
        titleEl.textContent = 'Other reason';
        bodyEl.innerHTML =
            '<div class="px-3 py-2">' +
                '<input id="mhoQueueRemarkInput" type="text" maxlength="120" autocomplete="off" ' +
                    'class="h-9 w-full rounded-lg border border-slate-200 px-2.5 text-[0.78rem] text-slate-800 outline-none focus:border-green-500" ' +
                    'placeholder="Type the reason…">' +
                '<div class="mt-2 flex items-center justify-end gap-1.5">' +
                    '<button type="button" data-remark-cancel class="h-8 rounded-lg border border-slate-200 bg-white px-2.5 text-[0.72rem] font-semibold text-slate-600 hover:bg-slate-50">Cancel</button>' +
                    '<button type="button" data-remark-apply class="h-8 rounded-lg bg-green-600 px-2.5 text-[0.72rem] font-semibold text-white hover:bg-green-700">Apply</button>' +
                '</div>' +
            '</div>';
        if (currentItem) position(currentItem);
        var input = document.getElementById('mhoQueueRemarkInput');
        // After the panel has been re-positioned, so focusing cannot scroll it
        // out from under the pointer.
        if (input) requestAnimationFrame(function () { input.focus(); });
    }

    function position(item) {
        panel.classList.remove('hidden');
        var rect = item.getBoundingClientRect();
        var width = panel.offsetWidth || 240;
        var height = panel.offsetHeight || 200;
        var left = rect.left - width - 10;
        if (left < 8) left = rect.right + 10;
        left = Math.max(8, Math.min(left, window.innerWidth - width - 8));
        var top = Math.max(8, Math.min(rect.top, window.innerHeight - height - 8));
        panel.style.left = left + 'px';
        panel.style.top = top + 'px';
    }

    function applyRemark(remark) {
        if (!currentItem) return;
        var queueId = currentItem.getAttribute('data-queue-id');
        var status = currentStatus;
        if (!queueId || !status) return;
        store[String(queueId) + ':' + status] = remark;
        var item = currentItem;
        closePanel();
        // The page's own status handler sends the update; it reads the stored
        // remark, so the reason travels with the status change.
        item.click();
    }

    panel.addEventListener('click', function (e) {
        var t = e.target;
        if (!t || !t.closest) return;

        if (t.closest('[data-remark-close]')) { closePanel(); return; }

        var option = t.closest('[data-remark-option]');
        if (option) {
            e.preventDefault();
            e.stopPropagation();
            applyRemark(option.getAttribute('data-remark-option') || '');
            return;
        }
        if (t.closest('[data-remark-other]')) {
            e.preventDefault();
            e.stopPropagation();
            renderOtherForm();
            return;
        }
        if (t.closest('[data-remark-cancel]')) {
            e.preventDefault();
            e.stopPropagation();
            render(currentStatus);
            if (currentItem) position(currentItem);
            return;
        }
        if (t.closest('[data-remark-apply]')) {
            e.preventDefault();
            e.stopPropagation();
            var input = document.getElementById('mhoQueueRemarkInput');
            var value = input ? String(input.value || '').trim() : '';
            if (!value) { if (input) input.focus(); return; }
            applyRemark(value);
        }
    });

    panel.addEventListener('mouseenter', cancelClose);
    panel.addEventListener('mouseleave', function () {
        if (!formOpen) scheduleClose();
    });

    // Clicks inside the panel belong to the panel: no page-level mousedown
    // handler may steal the focus from the "Others" input.
    panel.addEventListener('mousedown', function (e) {
        e.stopPropagation();
        var input = e.target && e.target.closest
            ? e.target.closest('#mhoQueueRemarkInput')
            : null;
        if (input) {
            // Focus explicitly - this is the click that used to do nothing.
            e.preventDefault();
            input.focus();
        }
    });

    // One set of document listeners, replaced on every SPA swap.
    if (window.__mhoQueueRemarkOver) document.removeEventListener('mouseover', window.__mhoQueueRemarkOver);
    window.__mhoQueueRemarkOver = function (e) {
        var el = e.target;
        if (!el || !el.closest) return;
        if (panel.contains(el)) { cancelClose(); return; }
        // While the "Others" form is open, hovering elsewhere must not replace
        // it - the patient/staff is in the middle of typing a reason.
        if (formOpen) { cancelClose(); return; }
        var item = el.closest('.reception-queue-status[data-status="skipped"], .reception-queue-status[data-status="on_hold"], .reception-queue-status[data-status="un_queued"]');
        if (!item) { if (!panel.classList.contains('hidden')) scheduleClose(); return; }
        cancelClose();
        if (item === currentItem && !panel.classList.contains('hidden')) return;
        currentItem = item;
        currentStatus = item.getAttribute('data-status');
        render(currentStatus);
        position(item);
    };
    document.addEventListener('mouseover', window.__mhoQueueRemarkOver);

    if (window.__mhoQueueRemarkOut) document.removeEventListener('mouseout', window.__mhoQueueRemarkOut);
    window.__mhoQueueRemarkOut = function (e) {
        var el = e.target;
        if (!el || !el.closest) return;
        if (!el.closest('.reception-queue-status[data-status="skipped"], .reception-queue-status[data-status="on_hold"], .reception-queue-status[data-status="un_queued"]')) return;
        var to = e.relatedTarget;
        if (to && (to === panel || (panel.contains && panel.contains(to)))) return;
        if (formOpen) return;
        scheduleClose();
    };
    document.addEventListener('mouseout', window.__mhoQueueRemarkOut);

    if (window.__mhoQueueRemarkClick) document.removeEventListener('click', window.__mhoQueueRemarkClick);
    window.__mhoQueueRemarkClick = function (e) {
        if (panel.classList.contains('hidden')) return;
        if (panel.contains(e.target)) return;
        scheduleClose();
    };
    document.addEventListener('click', window.__mhoQueueRemarkClick);

    if (window.__mhoQueueRemarkKey) document.removeEventListener('keydown', window.__mhoQueueRemarkKey);
    window.__mhoQueueRemarkKey = function (e) {
        if (e.key === 'Escape' && !panel.classList.contains('hidden')) { closePanel(); }
    };
    document.addEventListener('keydown', window.__mhoQueueRemarkKey);

    if (window.__mhoQueueRemarkScroll) window.removeEventListener('scroll', window.__mhoQueueRemarkScroll, true);
    window.__mhoQueueRemarkScroll = function () {
        // Re-positioning the form mid-typing would close it; the list is not
        // scrolled while someone is entering a reason anyway.
        if (formOpen) return;
        if (!panel.classList.contains('hidden')) closePanel();
    };
    window.addEventListener('scroll', window.__mhoQueueRemarkScroll, true);
})();
</script>
