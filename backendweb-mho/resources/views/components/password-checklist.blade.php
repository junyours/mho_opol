{{--
    Live password requirements checklist.

    Mirrors the server-side password rule used by every create/update/change
    endpoint (UserController): 8+ characters with an uppercase letter, a
    lowercase letter, a number, and a symbol.

    Usage: <x-password-checklist for="theInputId" />

    Both behaviours below are document-level and installed once, so they keep
    working after the dashboard SPA swaps a whole view in (no per-element
    init pass to miss). The bound input gets data-pw-valid="1|0" so submit
    handlers can gate on the full rule set.
--}}
@props(['for' => null])

@if ($for)
<div class="mt-2" data-pw-checklist-for="{{ $for }}">
    <div class="text-[0.68rem] font-semibold text-slate-500 mb-1">Password must contain</div>
    <ul class="space-y-0.5 text-[0.7rem] text-slate-500">
        <li data-pw-rule="length" class="flex items-center gap-1.5">
            <span data-pw-mark class="w-3 text-center font-semibold" aria-hidden="true">&#10007;</span>
            <span>At least 8 characters</span>
        </li>
        <li data-pw-rule="upper" class="flex items-center gap-1.5">
            <span data-pw-mark class="w-3 text-center font-semibold" aria-hidden="true">&#10007;</span>
            <span>One uppercase letter</span>
        </li>
        <li data-pw-rule="lower" class="flex items-center gap-1.5">
            <span data-pw-mark class="w-3 text-center font-semibold" aria-hidden="true">&#10007;</span>
            <span>One lowercase letter</span>
        </li>
        <li data-pw-rule="number" class="flex items-center gap-1.5">
            <span data-pw-mark class="w-3 text-center font-semibold" aria-hidden="true">&#10007;</span>
            <span>One number</span>
        </li>
        <li data-pw-rule="symbol" class="flex items-center gap-1.5">
            <span data-pw-mark class="w-3 text-center font-semibold" aria-hidden="true">&#10007;</span>
            <span>One symbol (for example ! @ # $)</span>
        </li>
    </ul>
</div>
@endif

@once('mho-password-checklist-binder')
<script>
    // Ticks the requirement list of whichever password field is being typed in.
    if (!window.__mhoPasswordChecklistBound) {
        window.__mhoPasswordChecklistBound = true

        var pwRequirementState = function (value) {
            var v = String(value == null ? '' : value)
            return {
                length: v.length >= 8,
                upper: /[A-Z]/.test(v),
                lower: /[a-z]/.test(v),
                number: /[0-9]/.test(v),
                symbol: /[^A-Za-z0-9]/.test(v)
            }
        }

        document.addEventListener('input', function (event) {
            var input = event.target
            if (!input || !input.id || typeof input.value !== 'string') return
            updatePasswordChecklist(input)
        })

        function updatePasswordChecklist(input) {
            if (!input || !input.id) return
            var box = document.querySelector('[data-pw-checklist-for="' + input.id + '"]')
            if (!box) return

            var state = pwRequirementState(input.value)
            var allMet = true
            Array.prototype.forEach.call(box.querySelectorAll('[data-pw-rule]'), function (li) {
                var ok = !!state[li.getAttribute('data-pw-rule')]
                if (!ok) allMet = false
                li.classList.toggle('text-green-600', ok)
                li.classList.toggle('text-red-500', !ok)
                var mark = li.querySelector('[data-pw-mark]')
                if (mark) mark.textContent = ok ? '\u2713' : '\u2717'
            })
            input.setAttribute('data-pw-valid', allMet ? '1' : '0')
        }

        // Clearing a field in code fires no input event, so screens that reset
        // their password fields (modal re-open, after a successful change) ask
        // for a refresh instead of leaving tick marks from the previous value.
        window.mhoRefreshPasswordChecklist = function (idOrInput) {
            updatePasswordChecklist(
                typeof idOrInput === 'string' ? document.getElementById(idOrInput) : idOrInput
            )
        }
    }

    // One delegated Show/Hide binder for every password field that opts in with
    // data-pw-toggle="<inputId>". Guarded so SPA view swaps cannot stack copies.
    if (!window.__mhoPasswordToggleBound) {
        window.__mhoPasswordToggleBound = true
        document.addEventListener('click', function (event) {
            var btn = event.target && event.target.closest ? event.target.closest('[data-pw-toggle]') : null
            if (!btn) return
            event.preventDefault()
            var input = document.getElementById(btn.getAttribute('data-pw-toggle') || '')
            if (!input) return
            var showing = input.type === 'text'
            input.type = showing ? 'password' : 'text'
            btn.textContent = showing ? 'Show' : 'Hide'
        })
    }
</script>
@endonce
