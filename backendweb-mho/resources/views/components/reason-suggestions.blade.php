@props(['input'])

{{--
    Autocomplete for a reason-for-visit text field.

    `reason_for_visit` is free text, so the same visit gets written a dozen ways
    and the Statistics ranking fragments. This offers the shared chief-complaint
    labels (see App\Support\ReasonBuckets) as the field is typed, so reception
    and patients tend to pick a term the ranking already knows.

    It is only a suggestion: the field stays a normal text input, free text is
    still accepted, and nothing here validates.

    Usage - the input must sit in a `relative` wrapper so the list can hang
    above it:

        <div class="relative">
            <input id="my_reason" type="text" ...>
            <x-reason-suggestions input="my_reason" />
        </div>

    The script below is emitted once per page and finds every list by its
    `data-reason-suggestions` attribute, so adding another field needs no JS.
--}}

<div
    id="{{ $input }}_suggestions"
    data-reason-suggestions="{{ $input }}"
    role="listbox"
    aria-label="Reason suggestions"
    class="hidden absolute left-0 right-0 bottom-full z-30 mb-1 max-h-56 overflow-y-auto overscroll-contain rounded-lg border border-slate-200 bg-white py-1 shadow-[0_10px_30px_rgba(15,23,42,0.14)]"
></div>

@once
    <script>
        // ── Reason for visit suggestions ──
        // One script for every reason field on the page: each dropdown carries
        // data-reason-suggestions="<input id>" and is wired on load.
        (function () {
            var BUCKETS = @json(\App\Support\ReasonBuckets::suggestions());
            var MAX = 8;

            var esc = function (value) {
                return String(value == null ? '' : value)
                    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
            };

            // Same normalisation the backend uses to group reasons, so what is
            // offered here is what the ranking will recognise.
            var normalize = function (text) {
                return String(text == null ? '' : text)
                    .toLowerCase()
                    .replace(/[^a-z0-9]+/g, ' ')
                    .replace(/\s+/g, ' ')
                    .trim();
            };

            // Prefix match against the label or any of its keywords, so "hil"
            // finds Fever (hilanat) and "che" finds Check-up. The matched
            // keyword is returned as the hint when it is not the label itself,
            // which explains why an entry is being offered.
            var search = function (query) {
                var found = [];

                for (var i = 0; i < BUCKETS.length && found.length < MAX; i++) {
                    var bucket = BUCKETS[i];
                    var hint = '';

                    if (normalize(bucket.label).indexOf(query) === 0) {
                        hint = '';
                    } else {
                        for (var k = 0; k < bucket.keywords.length; k++) {
                            if (normalize(bucket.keywords[k]).indexOf(query) === 0) {
                                hint = bucket.keywords[k];
                                break;
                            }
                        }
                        if (hint === '') { continue; }
                    }

                    found.push({ label: bucket.label, hint: hint });
                }

                return found;
            };

            var wire = function (input, list) {
                var active = -1;

                var rows = function () {
                    return list.querySelectorAll('[data-suggestion]');
                };

                var highlight = function (index) {
                    var items = rows();
                    active = index;

                    for (var i = 0; i < items.length; i++) {
                        var on = i === active;
                        items[i].className = 'flex cursor-pointer items-center justify-between gap-3 px-3 py-1.5 text-[0.78rem] ' +
                            (on ? 'bg-green-50 text-green-800' : 'text-slate-700');
                    }
                };

                var close = function () {
                    list.classList.add('hidden');
                    list.innerHTML = '';
                    active = -1;
                    input.setAttribute('aria-expanded', 'false');
                };

                // Picking a label writes it back: the field keeps accepting free
                // text, this just makes the common answer one tap.
                var accept = function (index) {
                    var items = rows();
                    if (index < 0 || index >= items.length) { return false; }

                    input.value = items[index].getAttribute('data-suggestion');
                    close();

                    return true;
                };

                var open = function (query) {
                    // An empty query is the "show me everything" case, kept
                    // uncapped; a typed query is capped so the list stays short.
                    var matches = query === ''
                        ? BUCKETS.map(function (bucket) { return { label: bucket.label, hint: '' }; })
                        : search(query);

                    if (!matches.length) { close(); return; }

                    list.innerHTML = matches.map(function (match, index) {
                        return '<div data-suggestion="' + esc(match.label) + '" role="option" class="flex cursor-pointer items-center justify-between gap-3 px-3 py-1.5 text-[0.78rem] text-slate-700" data-index="' + index + '">' +
                            '<span class="truncate">' + esc(match.label) + '</span>' +
                            (match.hint ? '<span class="shrink-0 text-[0.65rem] text-slate-400">' + esc(match.hint) + '</span>' : '') +
                        '</div>';
                    }).join('');

                    Array.prototype.forEach.call(rows(), function (row) {
                        // mousedown, not click: the input would blur first and
                        // the list would be gone before click landed.
                        row.onmousedown = function (event) {
                            event.preventDefault();
                            accept(parseInt(row.getAttribute('data-index'), 10));
                        };
                    });

                    list.classList.remove('hidden');
                    input.setAttribute('aria-expanded', 'true');
                    highlight(-1);
                };

                input.setAttribute('autocomplete', 'off');
                input.setAttribute('aria-expanded', 'false');
                input.setAttribute('aria-controls', list.id);

                input.oninput = function () {
                    var query = normalize(input.value);
                    // Suggestions are for the start of a word: once the typed
                    // text is a whole phrase they stop being useful.
                    if (query === '' || query.indexOf(' ') !== -1) { close(); return; }
                    open(query);
                };

                // Focusing an empty field shows the whole list, so the choices
                // are discoverable without having to type first.
                input.onfocus = function () {
                    open(normalize(input.value));
                };

                input.onkeydown = function (event) {
                    if (list.classList.contains('hidden')) { return; }

                    if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                        var count = rows().length;
                        if (!count) { return; }
                        event.preventDefault();
                        var next = active + (event.key === 'ArrowDown' ? 1 : -1);
                        if (next < 0) { next = count - 1; }
                        if (next >= count) { next = 0; }
                        highlight(next);
                        return;
                    }

                    if (event.key === 'Enter' && active >= 0) {
                        // Only swallow Enter when it actually accepted a
                        // suggestion, otherwise it still submits the form.
                        if (accept(active)) { event.preventDefault(); }
                        return;
                    }

                    if (event.key === 'Escape') { close(); }
                };

                input.onblur = function () {
                    // Delayed so a mousedown on a row can land first.
                    window.setTimeout(close, 120);
                };
            };

            var init = function () {
                var lists = document.querySelectorAll('[data-reason-suggestions]');

                Array.prototype.forEach.call(lists, function (list) {
                    var input = document.getElementById(list.getAttribute('data-reason-suggestions'));
                    if (input) { wire(input, list); }
                });
            };

            // The dashboard re-runs this script every time the shell swaps
            // content, so only the first parse waits for the DOM.
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', init);
            } else {
                init();
            }
        })();
    </script>
@endonce
