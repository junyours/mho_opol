{{--
    Shared schedule picker: the doctor dropdown, month calendar and time slots
    used when an appointment is moved to a new doctor, date and time.

    Two screens drive it and they have to stay identical, so the implementation
    lives here once:
      - the receptionist booking screen, inside the patient-history modal
        (reception_book_appointment.blade.php)
      - the header's rescheduling panel, in the view that replaces its detail
        pane while a booked visit is being moved (rescheduling-panel.blade.php)

    Published as `window.mhoSchedulePicker` while this file is parsed, not on
    DOMContentLoaded: the booking section's script aliases these names as it
    runs, and it is injected after the header, so this has already executed.

    The date/time helpers below are deliberately self-contained copies of what
    the booking screen also has locally. Its other call sites use them too, so
    lifting them out from under it would be a far bigger change than the picker
    itself justifies - and every one of them is a pure function of its inputs.
--}}
<script>
    (function () {
        var DOW_KEYS = ['sun', 'mon', 'tue', 'wed', 'thu', 'fri', 'sat']

        function normalizeDayKey(raw) {
            var v = String(raw == null ? '' : raw).trim().toLowerCase()
            if (!v) return ''
            if (/^\d+$/.test(v)) {
                var n = parseInt(v, 10)
                return DOW_KEYS[n] || ''
            }
            var map = {
                sun: 'sun', sunday: 'sun',
                mon: 'mon', monday: 'mon',
                tue: 'tue', tues: 'tue', tuesday: 'tue',
                wed: 'wed', wednesday: 'wed',
                thu: 'thu', thur: 'thu', thurs: 'thu', thursday: 'thu',
                fri: 'fri', friday: 'fri',
                sat: 'sat', saturday: 'sat'
            }
            if (map[v]) return map[v]
            return map[v.slice(0, 3)] || ''
        }

        function minutesFromHHMM(timeStr) {
            var t = String(timeStr || '').slice(0, 5)
            if (!/^\d{2}:\d{2}$/.test(t)) return NaN
            var parts = t.split(':')
            return (parseInt(parts[0], 10) * 60) + parseInt(parts[1], 10)
        }

        function formatLocalDateIso(dateObj) {
            var d = dateObj instanceof Date ? dateObj : new Date()
            return String(d.getFullYear()) + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0')
        }

        function readResponse(response) {
            return response.text().then(function (text) {
                var data = null
                try {
                    data = text ? JSON.parse(text) : null
                } catch (e) {
                    data = null
                }
                return { ok: response.ok, status: response.status, data: data, raw: text }
            })
        }

        function normalizeText(value) {
            return String(value || '').trim().toLowerCase()
        }

        function doctorDisplayName(doctor) {
            if (!doctor) return ''
            return [doctor.firstname, doctor.middlename, doctor.lastname]
                .filter(function (v) { return String(v || '').trim() !== '' })
                .join(' ')
                .trim() || (doctor.email || '')
        }

        function doctorLabel(d) {
            if (!d) return ''
            var name = [d.firstname, d.middlename, d.lastname].filter(function (v) { return String(v || '').trim() !== '' }).join(' ').trim()
            if (!name) name = d.email || ''
            return name + (d.designation ? ' - ' + d.designation : '')
        }

        function designationMatches(serviceCategory, doctorDesignation) {
            var a = normalizeText(serviceCategory)
            var b = normalizeText(doctorDesignation)
            if (!a || !b) return false
            return b.indexOf(a) !== -1 || a.indexOf(b) !== -1
        }

        function doctorById(list, doctorId) {
            if (!doctorId) return null
            var doctors = Array.isArray(list) ? list : []
            for (var i = 0; i < doctors.length; i++) {
                if (doctors[i] && String(doctors[i].user_id) === String(doctorId)) return doctors[i]
            }
            return null
        }

        function scheduledDays(doctor) {
            var schedules = doctor && Array.isArray(doctor.doctor_schedules) ? doctor.doctor_schedules : []
            var map = {}
            schedules.forEach(function (entry) {
                var key = normalizeDayKey(entry && entry.day_of_week != null ? entry.day_of_week : '')
                if (key) map[key] = true
            })
            return map
        }

        function schedulesForDay(doctor, dayKey, dateStr) {
            var list = doctor && Array.isArray(doctor.doctor_schedules) ? doctor.doctor_schedules : []
            var isToday = dateStr ? String(dateStr) === formatLocalDateIso(new Date()) : false
            return list.filter(function (s) {
                if (!s) return false
                if (normalizeDayKey(s.day_of_week) !== normalizeDayKey(dayKey)) return false
                if (isToday && s.is_available === false) return false
                return true
            })
        }

        function dayWindows(doctor, dayKey, dateIso) {
            if (!doctor || !dayKey) return []
            var seen = {}
            var windows = []
            schedulesForDay(doctor, dayKey, dateIso).forEach(function (entry) {
                var start = minutesFromHHMM(entry && entry.start_time)
                var end = minutesFromHHMM(entry && entry.end_time)
                if (isNaN(start) || isNaN(end) || end <= start) return
                var key = start + '-' + end
                if (seen[key]) return
                seen[key] = true
                windows.push({ start: start, end: end })
            })
            return windows.sort(function (a, b) { return a.start - b.start })
        }

        function dowKeyForIso(dateIso) {
            var parts = String(dateIso || '').split('-')
            if (parts.length !== 3) return ''
            var d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10))
            if (isNaN(d.getTime())) return ''
            return DOW_KEYS[d.getDay()]
        }

        // One picker instance per panel. All DOM references and per-panel state
        // live on the context object, so two pickers on screen at once never
        // share or clobber each other.
        //
        // ctx = {
        //     doctorSelect, notice, calGrid, calMonth, calPrev, calNext,
        //     timeBody, confirmBtn,
        //     doctors,           // array, or a function returning the live array
        //     state              // optional, kept across re-renders
        // }
        function create(ctx) {
            var state = ctx.state || { calDate: new Date(), monthAppts: {}, selectedDate: null, selectedTime: null }
            if (!(state.calDate instanceof Date)) state.calDate = new Date()
            state.calDate.setDate(1)
            if (!state.monthAppts) state.monthAppts = {}
            if (state.selectedDate == null) state.selectedDate = null
            if (state.selectedTime == null) state.selectedTime = null
            ctx.state = state

            function doctorList() {
                if (typeof ctx.doctors === 'function') return ctx.doctors() || []
                return Array.isArray(ctx.doctors) ? ctx.doctors : []
            }

            function activeDoctor() {
                return doctorById(doctorList(), ctx.doctorSelect ? ctx.doctorSelect.value : '')
            }

            function setNotice(doctor, hasSchedule) {
                if (!ctx.notice) return
                var message = ''
                if (!doctor) {
                    message = 'Select a doctor to see the available dates.'
                } else if (!hasSchedule) {
                    message = doctorLabel(doctor) + ' has no posted schedule, so no date can be selected. Choose another doctor.'
                }
                if (message) {
                    ctx.notice.textContent = message
                    ctx.notice.classList.remove('hidden')
                } else {
                    ctx.notice.textContent = ''
                    ctx.notice.classList.add('hidden')
                }
            }

            function renderDoctorDropdown(docList, selectedDocId, originalDesignation) {
                if (!ctx.doctorSelect) return
                var list = Array.isArray(docList) ? docList : []
                var designation = String(originalDesignation || '').trim()

                var filtered = list.filter(function (doc) {
                    if (!doc || doc.user_id == null) return false
                    if (!designation) return true
                    return designationMatches(designation, doc.designation)
                })

                ctx.doctorSelect.innerHTML = ''

                if (!filtered.length) {
                    var emptyOpt = document.createElement('option')
                    emptyOpt.value = ''
                    emptyOpt.disabled = true
                    emptyOpt.selected = true
                    emptyOpt.textContent = designation ? 'No ' + designation + ' doctor available' : 'No doctors available'
                    ctx.doctorSelect.appendChild(emptyOpt)
                    return
                }

                filtered.forEach(function (doc) {
                    var noSchedule = !Object.keys(scheduledDays(doc)).length
                    var opt = document.createElement('option')
                    opt.value = String(doc.user_id)
                    opt.disabled = noSchedule
                    opt.textContent = doctorDisplayName(doc) + (noSchedule ? ' - No schedule' : '')
                    if (String(doc.user_id) === String(selectedDocId)) opt.selected = true
                    ctx.doctorSelect.appendChild(opt)
                })
            }

            function renderCalendar() {
                if (!ctx.calGrid || !ctx.calMonth) return
                var year = state.calDate.getFullYear()
                var month = state.calDate.getMonth()
                var first = new Date(year, month, 1)
                var firstDow = first.getDay()
                var daysIn = new Date(year, month + 1, 0).getDate()

                ctx.calMonth.textContent = first.toLocaleDateString(undefined, { month: 'short', year: 'numeric' })

                var today = new Date()
                today.setHours(0, 0, 0, 0)
                var selectedIso = state.selectedDate || ''

                // Only days the chosen doctor actually holds a clinic are selectable,
                // so a doctor with no posted schedule leaves the calendar empty.
                var active = activeDoctor()
                var scheduled = scheduledDays(active)
                var hasSchedule = Object.keys(scheduled).length > 0
                setNotice(active, hasSchedule)

                var cells = []
                for (var i = 0; i < firstDow; i++) cells.push('')
                for (var day = 1; day <= daysIn; day++) {
                    var d = new Date(year, month, day)
                    var iso = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0')
                    var notPast = d.getTime() >= today.getTime()
                    var onSchedule = hasSchedule && !!scheduled[DOW_KEYS[d.getDay()]]
                    var selectable = notPast && onSchedule
                    var selected = selectable && selectedIso === iso
                    var base = 'w-full rounded-md text-[0.7rem] font-semibold border transition-colors flex items-center justify-center aspect-square'
                    var cls = base + ' ' + (selectable
                        ? (selected ? 'bg-green-600 text-white border-green-600' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50')
                        : 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed')
                    var reason = !notPast ? 'Past date' : (!hasSchedule ? 'No schedule' : 'No clinic on this day')
                    var count = state.monthAppts[iso] || 0
                    var showBadge = count > 0 && selectable
                    var badge = showBadge ? '<span class="absolute -top-1 -right-1 min-w-[12px] h-[12px] bg-red-500 text-white text-[0.45rem] leading-[12px] font-bold rounded-full px-0.5 text-center">' + count + '</span>' : ''
                    cells.push('<button type="button" class="relative ' + cls + '" data-date="' + iso + '" title="' + reason + '"' + (selectable ? '' : ' disabled') + '>' + day + badge + '</button>')
                }
                ctx.calGrid.innerHTML = cells.map(function (html) {
                    return html ? html : '<div></div>'
                }).join('')
            }

            function loadMonth() {
                var doctorId = ctx.doctorSelect ? ctx.doctorSelect.value : ''
                var active = activeDoctor()
                var hasSchedule = !!active && Object.keys(scheduledDays(active)).length > 0
                // Nothing to fetch for a doctor with no posted schedule: the calendar
                // renders its empty, unselectable state instead.
                if (!doctorId || !hasSchedule || typeof window.apiFetch !== 'function') {
                    state.monthAppts = {}
                    renderCalendar()
                    return
                }
                var y = state.calDate.getFullYear()
                var m = state.calDate.getMonth()
                var startDate = y + '-' + String(m + 1).padStart(2, '0') + '-01'
                var lastDay = new Date(y, m + 1, 0).getDate()
                var endDate = y + '-' + String(m + 1).padStart(2, '0') + '-' + String(lastDay).padStart(2, '0')
                var monthKey = startDate.slice(0, 7)
                window.apiFetch("{{ url('/api/appointments') }}?doctor_id=" + encodeURIComponent(doctorId) + "&appointment_type=scheduled&start_date=" + encodeURIComponent(startDate) + "&end_date=" + encodeURIComponent(endDate) + "&per_page=200", { method: 'GET' })
                    .then(function (r) { return readResponse(r) })
                    .then(function (result) {
                        // A late response for a doctor or month the user has already
                        // moved away from must not repaint the calendar.
                        if (String(ctx.doctorSelect ? ctx.doctorSelect.value : '') !== String(doctorId)) return
                        if (String(state.calDate.getFullYear()) + '-' + String(state.calDate.getMonth() + 1).padStart(2, '0') !== monthKey) return
                        var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                        var map = {}
                        raw.forEach(function (a) {
                            if (!a || !a.appointment_datetime) return
                            if (String(a.status || '').toLowerCase() === 'cancelled') return
                            if (String(a.appointment_type || '').toLowerCase() !== 'scheduled') return
                            var dt = new Date(a.appointment_datetime)
                            if (!isNaN(dt.getTime())) {
                                var datePart = formatLocalDateIso(dt)
                                map[datePart] = (map[datePart] || 0) + 1
                            }
                        })
                        state.monthAppts = map
                        renderCalendar()
                    })
                    .catch(function () {
                        state.monthAppts = {}
                        renderCalendar()
                    })
            }

            function renderTimeOptions(bookedSet, dateIso) {
                if (!ctx.timeBody) return
                var dayKey = dowKeyForIso(dateIso)
                var windows = dayWindows(activeDoctor(), dayKey, dateIso)
                if (!windows.length) {
                    ctx.timeBody.innerHTML = '<div class="text-center text-[0.72rem] text-slate-400 py-4">No schedule on this day.</div>'
                    return
                }
                // Slots come from the doctor's posted hours for that weekday, not a
                // fixed 7am-5pm grid.
                var slotMinutes = 30
                var emitted = {}
                var html = '<div class="grid grid-cols-3 gap-1.5">'
                windows.forEach(function (window) {
                    for (var m = window.start; m + slotMinutes <= window.end; m += slotMinutes) {
                        var hh = String(Math.floor(m / 60)).padStart(2, '0')
                        var mm = String(m % 60).padStart(2, '0')
                        var timeStr = hh + ':' + mm
                        if (emitted[timeStr]) continue
                        emitted[timeStr] = true
                        var h = parseInt(hh, 10)
                        var display = (h % 12 || 12) + ':' + mm + ' ' + (h < 12 ? 'AM' : 'PM')
                        var booked = bookedSet && bookedSet[timeStr]
                        var selected = state.selectedTime === timeStr
                        var cls = 'w-full rounded-lg border px-2 py-1.5 text-[0.68rem] font-semibold text-center transition-colors'
                        if (booked) {
                            cls += ' border-slate-200 bg-slate-100 text-slate-400 cursor-not-allowed'
                            html += '<button type="button" class="' + cls + '" disabled>' + display + ' · Booked</button>'
                        } else if (selected) {
                            cls += ' border-green-600 bg-green-600 text-white'
                            html += '<button type="button" class="' + cls + '" data-time="' + timeStr + '">' + display + '</button>'
                        } else {
                            cls += ' border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                            html += '<button type="button" class="' + cls + '" data-time="' + timeStr + '">' + display + '</button>'
                        }
                    }
                })
                html += '</div>'
                ctx.timeBody.innerHTML = html
            }

            function loadTime(dateIso) {
                if (!ctx.timeBody || !dateIso) return
                var doctorId = ctx.doctorSelect ? ctx.doctorSelect.value : ''
                var dayKey = dowKeyForIso(dateIso)
                var windows = dayWindows(activeDoctor(), dayKey, dateIso)
                // No doctor or no clinic that weekday: no slots to offer, and none to fetch.
                if (!doctorId || !windows.length) {
                    renderTimeOptions({}, dateIso)
                    return
                }
                ctx.timeBody.innerHTML = '<div class="text-center text-[0.72rem] text-slate-400 py-4">Loading time slots…</div>'

                window.apiFetch("{{ url('/api/appointments') }}?doctor_id=" + encodeURIComponent(doctorId) + "&appointment_type=scheduled&start_date=" + encodeURIComponent(dateIso) + "&end_date=" + encodeURIComponent(dateIso) + "&per_page=50", { method: 'GET' })
                    .then(function (r) { return readResponse(r) })
                    .then(function (result) {
                        // Ignore a late response for a doctor or date no longer chosen.
                        if (String(ctx.doctorSelect ? ctx.doctorSelect.value : '') !== String(doctorId)) return
                        if (String(state.selectedDate || '') !== String(dateIso)) return
                        var raw = result.data && Array.isArray(result.data.data) ? result.data.data : (Array.isArray(result.data) ? result.data : [])
                        var bookedSet = {}
                        raw.forEach(function (a) {
                            if (!a || !a.appointment_datetime) return
                            if (String(a.status || '').toLowerCase() === 'cancelled') return
                            if (String(a.appointment_type || '').toLowerCase() !== 'scheduled') return
                            var dt = new Date(a.appointment_datetime)
                            if (!isNaN(dt.getTime()) && formatLocalDateIso(dt) === dateIso) {
                                bookedSet[String(dt.getHours()).padStart(2, '0') + ':' + String(dt.getMinutes()).padStart(2, '0')] = true
                            }
                        })
                        renderTimeOptions(bookedSet, dateIso)
                    })
                    .catch(function () {
                        ctx.timeBody.innerHTML = '<div class="text-center text-[0.72rem] text-slate-400 py-4">Error loading time slots.</div>'
                    })
            }

            function selectTimeSlot(timeStr) {
                if (!ctx.timeBody || !timeStr) return
                var buttons = ctx.timeBody.querySelectorAll('button[data-time]')
                for (var i = 0; i < buttons.length; i++) {
                    var b = buttons[i]
                    if (b.getAttribute('data-time') === String(timeStr)) {
                        b.className = 'w-full rounded-lg border px-2 py-1.5 text-[0.68rem] font-semibold text-center transition-colors border-green-600 bg-green-600 text-white'
                    } else {
                        b.className = 'w-full rounded-lg border px-2 py-1.5 text-[0.68rem] font-semibold text-center transition-colors border-slate-200 bg-white text-slate-700 hover:bg-slate-50'
                    }
                }
                state.selectedTime = timeStr
                if (ctx.confirmBtn) ctx.confirmBtn.disabled = false
            }

            function chooseDate(dateIso) {
                state.selectedDate = dateIso || ''
                state.selectedTime = null
                if (ctx.confirmBtn) ctx.confirmBtn.disabled = true
                renderCalendar()
                loadTime(state.selectedDate)
            }

            function reset() {
                state.calDate = new Date()
                state.calDate.setDate(1)
                state.monthAppts = {}
                state.selectedDate = null
                state.selectedTime = null
                if (ctx.confirmBtn) ctx.confirmBtn.disabled = true
                if (ctx.timeBody) ctx.timeBody.innerHTML = '<div class="text-center text-[0.72rem] text-slate-400 py-4">Select a date to view time slots.</div>'
            }

            return {
                state: state,
                activeDoctor: activeDoctor,
                setNotice: setNotice,
                renderDoctorDropdown: renderDoctorDropdown,
                renderCalendar: renderCalendar,
                loadMonth: loadMonth,
                loadTime: loadTime,
                renderTimeOptions: renderTimeOptions,
                selectTimeSlot: selectTimeSlot,
                chooseDate: chooseDate,
                reset: reset
            }
        }

        window.mhoSchedulePicker = {
            DOW_KEYS: DOW_KEYS,
            normalizeDayKey: normalizeDayKey,
            minutesFromHHMM: minutesFromHHMM,
            formatLocalDateIso: formatLocalDateIso,
            doctorDisplayName: doctorDisplayName,
            doctorLabel: doctorLabel,
            designationMatches: designationMatches,
            doctorById: doctorById,
            scheduledDays: scheduledDays,
            schedulesForDay: schedulesForDay,
            dayWindows: dayWindows,
            dowKeyForIso: dowKeyForIso,
            create: create
        }
    })()
</script>
