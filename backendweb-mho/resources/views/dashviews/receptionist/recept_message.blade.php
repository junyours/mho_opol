        <div id="receptionMessageRoot" class="h-full flex flex-col">
            <div id="receptionMessagesError" class="hidden mb-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-[0.75rem] text-red-700 shrink-0"></div>

            <div class="flex items-center gap-2 mb-4 shrink-0">
                <div class="flex-1">
                    <input id="receptionMessagesSearch" type="text" class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none" placeholder="Search by patient name or email...">
                </div>
                <button type="button" id="receptionMessagesSearchBtn" class="px-4 py-2 rounded-xl bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700 transition-colors whitespace-nowrap">Search chat</button>
                <button type="button" id="receptionMessagesRefresh" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-orange-200 bg-orange-50 px-3 py-2 text-xs font-semibold text-orange-700 hover:bg-orange-100 whitespace-nowrap">
                    <x-lucide-refresh-cw class="w-[14px] h-[14px]" />
                    Refresh
                </button>
            </div>

        <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-3 gap-4">
            {{-- Left panel: Conversation list --}}
            <div class="lg:col-span-1 min-h-0 flex flex-col border border-line rounded-2xl overflow-hidden bg-white">
                <div class="px-4 py-3 bg-slate-50 border-b border-line shrink-0">
                    <div class="text-xs font-semibold text-slate-700">Conversations</div>
                </div>
                <div id="receptionConversationList" class="flex-1 min-h-0 overflow-y-auto scrollbar-hidden"></div>
                <div id="receptionLoadMoreConvos" class="hidden shrink-0 border-t border-line">
                    <button type="button" id="receptionLoadMoreBtn" class="w-full py-2.5 text-[0.75rem] font-semibold text-green-600 hover:bg-green-50 transition-colors">Load more patients</button>
                </div>
            </div>

            {{-- Right panel: Chat area --}}
            <div class="lg:col-span-2 min-h-0 flex flex-col border border-line rounded-2xl overflow-hidden bg-white">
                {{-- Sticky header with avatar. The avatar + name block is one
                     button: it opens the patient's profile. It is disabled until
                     a conversation is picked. --}}
                <div class="px-4 py-3 bg-slate-50 border-b border-line shrink-0 flex items-center gap-3">
                    <button type="button" id="receptionChatHeaderIdentity" disabled title="View patient profile"
                        class="flex items-center gap-3 min-w-0 flex-1 text-left rounded-xl px-1 py-0.5 transition-colors enabled:hover:bg-slate-100 disabled:cursor-default">
                        <div id="receptionChatAvatar" class="hidden w-8 h-8 rounded-full flex-shrink-0 overflow-hidden"></div>
                        <div class="min-w-0 flex-1">
                            <div id="receptionConversationTitle" class="text-xs font-semibold text-slate-700">Select a conversation</div>
                            <div id="receptionConversationMeta" class="text-[0.7rem] text-slate-500 truncate"></div>
                        </div>
                    </button>
                </div>

                {{-- Scrollable messages --}}
                <div id="receptionMessageList" class="flex-1 min-h-0 bg-white p-4 space-y-2 overflow-y-auto scrollbar-hidden"></div>

                {{-- Sticky send form --}}
                <form id="receptionSendMessageForm" class="border-t border-line bg-white p-3 flex gap-2 items-stretch shrink-0">
                    <div class="w-14 shrink-0 relative">
                        <button id="receptionQuickMessageToggle" type="button" class="w-full min-h-[56px] rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 disabled:opacity-60 disabled:hover:bg-white flex items-center justify-center" disabled aria-label="Quick message">
                            <x-lucide-zap class="w-5 h-5" />
                        </button>
                        <div id="receptionQuickMessageMenu" class="hidden absolute bottom-full left-0 mb-2 w-72 rounded-xl border border-slate-200 bg-white shadow-[0_10px_30px_rgba(15,23,42,0.12)] overflow-hidden z-20">
                            <button type="button" class="receptionQuickMessageOption w-full text-left px-3 py-2.5 text-xs text-slate-700 hover:bg-slate-50" data-message="Add Your doctor is unavailable, would you like to change doctor or reschedule your visit?">Add Your doctor is unavailable, would you like to change doctor or reschedule your visit?</button>
                            <button type="button" class="receptionQuickMessageOption w-full text-left px-3 py-2.5 text-xs text-slate-700 hover:bg-slate-50 border-t border-line" data-message="Your appointmnt was cancelled.">Your appointmnt was cancelled.</button>
                            <button type="button" class="receptionQuickMessageOption w-full text-left px-3 py-2.5 text-xs text-slate-700 hover:bg-slate-50 border-t border-line" data-message="Your appointment was Cancelled due no No show.">Your appointment was Cancelled due no No show.</button>
                        </div>
                    </div>
                    <div class="flex-1 flex">
                        <label for="receptionMessageText" class="sr-only">Message</label>
                        <textarea id="receptionMessageText" rows="2" class="w-full min-h-[56px] rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-green-500 focus:ring-2 focus:ring-green-200 outline-none resize-none" placeholder="Type a message…" disabled></textarea>
                    </div>
                    <button id="receptionSendMessageBtn" type="submit" class="px-4 min-h-[56px] self-stretch rounded-xl bg-green-600 text-white text-[0.78rem] font-semibold hover:bg-green-700 disabled:opacity-60 disabled:hover:bg-green-600 flex items-center justify-center" disabled>Send</button>
                </form>
            </div>
        </div>
        </div>

            <script>
                ;(function () {
                    function onReady() {
                    var root = document.getElementById('receptionMessageRoot')
                    var errorBox = document.getElementById('receptionMessagesError')
                    var refreshBtn = document.getElementById('receptionMessagesRefresh')
                    var conversationList = document.getElementById('receptionConversationList')
                    var messageList = document.getElementById('receptionMessageList')
                    var titleEl = document.getElementById('receptionConversationTitle')
                    var metaEl = document.getElementById('receptionConversationMeta')
                    var chatAvatarWrap = document.getElementById('receptionChatAvatar')
                    var chatHeaderIdentity = document.getElementById('receptionChatHeaderIdentity')
                    var searchInput = document.getElementById('receptionMessagesSearch')
                    var searchBtn = document.getElementById('receptionMessagesSearchBtn')
                    var sendForm = document.getElementById('receptionSendMessageForm')
                    var quickMessageToggle = document.getElementById('receptionQuickMessageToggle')
                    var quickMessageMenu = document.getElementById('receptionQuickMessageMenu')
                    var messageText = document.getElementById('receptionMessageText')
                    var sendBtn = document.getElementById('receptionSendMessageBtn')
                    var loadMoreBtn = document.getElementById('receptionLoadMoreBtn')
                    var loadMoreWrap = document.getElementById('receptionLoadMoreConvos')

                    var conversations = []
                    var selectedConversation = null
                    var searchQuery = ''
                    var conversationsPage = 1
                    var conversationsLastPage = 1
                    var messagePage = 1
                    var hasMoreMessages = false
                    var allLoadedMessages = []

                    if (root && root.dataset.initialized === '1') {
                        return
                    }

                    if (root) {
                        root.dataset.initialized = '1'
                    }

                    // ── Utility ──

                    function showError(message) {
                        if (message && typeof showToast === 'function') showToast(message, 'error')
                    }

                    function escapeHtml(input) {
                        var s = String(input == null ? '' : input)
                        return s
                            .replace(/&/g, '&amp;')
                            .replace(/</g, '&lt;')
                            .replace(/>/g, '&gt;')
                            .replace(/"/g, '&quot;')
                            .replace(/'/g, '&#039;')
                    }

                    function escapeAttr(input) {
                        return String(input == null ? '' : input)
                            .replace(/&/g, '&amp;')
                            .replace(/"/g, '&quot;')
                            .replace(/'/g, '&#39;')
                            .replace(/</g, '&lt;')
                            .replace(/>/g, '&gt;')
                    }

                    function nameForUser(user) {
                        if (!user) return ''
                        var parts = [user.firstname, user.middlename, user.lastname].filter(function (v) { return String(v || '').trim() !== '' })
                        var name = parts.join(' ').trim()
                        if (!name) name = String(user.email || '').trim()
                        if (!name) name = 'Patient'
                        return name
                    }

                    // Message timestamps read as "27 September, 3:45 PM" - the
                    // day and month spelled out, with a 12-hour clock.
                    var MESSAGE_MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December']

                    function formatMessageTimestamp(value) {
                        if (!value) return ''
                        var d = new Date(value)
                        if (isNaN(d.getTime())) return ''
                        var hour = d.getHours()
                        var suffix = hour >= 12 ? 'PM' : 'AM'
                        var hour12 = hour % 12
                        if (hour12 === 0) hour12 = 12
                        var minutes = String(d.getMinutes()).padStart(2, '0')
                        return d.getDate() + ' ' + MESSAGE_MONTHS[d.getMonth()] + ', ' + hour12 + ':' + minutes + ' ' + suffix
                    }

                    // A patient without a conversation yet has no id to key on,
                    // so the list is keyed by whatever identifies the row.
                    function patientIdOf(item) {
                        if (!item || !item.user) return null
                        var pid = item.user.user_id != null ? item.user.user_id : item.user.id
                        return pid != null ? String(pid) : null
                    }

                    function chatKey(item) {
                        if (!item) return ''
                        if (item.conversation_id != null) return 'c-' + item.conversation_id
                        var pid = patientIdOf(item)
                        return pid ? 'p-' + pid : ''
                    }

                    function chatKeyOfElement(el) {
                        if (!el) return ''
                        var key = el.getAttribute('data-chat-key')
                        if (key) return key
                        var convoId = el.getAttribute('data-conversation-id')
                        return convoId ? 'c-' + convoId : ''
                    }

                    function truncateText(text, maxLen) {
                        if (!text) return ''
                        var s = String(text).trim()
                        if (s.length <= maxLen) return s
                        return s.substring(0, maxLen).replace(/\s+\S*$/, '') + '…'
                    }

                    function closeQuickMessageMenu() {
                        if (quickMessageMenu) quickMessageMenu.classList.add('hidden')
                    }

                    function syncConversationAfterOutgoingMessage(message) {
                        if (!selectedConversation || !message) return

                        // Match the selected entry itself first - the send path
                        // may have just created its conversation, so comparing
                        // ids would find the wrong row (or none at all).
                        var convo = conversations.find(function (item) {
                            return item === selectedConversation
                        })

                        if (!convo && selectedConversation.conversation_id) {
                            var conversationId = String(selectedConversation.conversation_id)
                            convo = conversations.find(function (item) {
                                return String(item.conversation_id) === conversationId
                            })
                        }

                        if (!convo) return

                        convo.latest_message = message
                        convo.updated_at = message.created_at || new Date().toISOString()
                        convo.messages_count = parseInt(convo.messages_count || 0, 10) + 1
                        convo.unread_count = 0

                        selectedConversation = convo

                        // Update the preview text in-place - no reordering, no flicker
                        if (conversationList) {
                            // A patient with no chat yet was rendered under a
                            // patient key, so fall back to that when the
                            // conversation key is not on screen.
                            var btn = conversationList.querySelector('button[data-chat-key="' + escapeAttr(chatKey(convo)) + '"]')
                            if (!btn) {
                                var pid = patientIdOf(convo)
                                if (pid) {
                                    btn = conversationList.querySelector('button[data-chat-key="' + escapeAttr('p-' + pid) + '"]')
                                }
                            }
                            if (btn) {
                                // The row keeps matching the entry in memory, so
                                // re-key it now that the conversation exists.
                                btn.setAttribute('data-chat-key', chatKey(convo))
                                btn.setAttribute('data-conversation-id', convo.conversation_id != null ? String(convo.conversation_id) : '')

                                var previewEl = btn.querySelector('.receptionConversationPreview')
                                if (previewEl) {
                                    var senderPrefix = message.sender === 'user'
                                        ? escapeHtml(nameForUser(convo.user))
                                        : 'System/Recept'
                                    var text = truncateText(message.message_text || '', 60)
                                    previewEl.innerHTML = '<span class="text-slate-500">' + escapeHtml(senderPrefix) + ':</span> ' + escapeHtml(text)
                                }
                            }
                        }
                    }

                    function lastMessagePreview(convo) {
                        if (!convo.latest_message) {
                            return '<span class="text-slate-400">No messages yet</span>'
                        }
                        var msg = convo.latest_message
                        var senderPrefix = msg.sender === 'user'
                            ? escapeHtml(nameForUser(convo.user))
                            : 'System/Recept'
                        var text = truncateText(msg.message_text || '', 60)
                        return '<span class="text-slate-500">' + escapeHtml(senderPrefix) + ':</span> ' + escapeHtml(text)
                    }

                    function profileAvatarHtml(user) {
                        var url = user && user.prof_path_url ? String(user.prof_path_url).trim() : ''
                        if (url) {
                            return '<img src="' + escapeAttr(url) + '" alt="" class="w-8 h-8 rounded-full object-cover border border-slate-200 bg-white flex-shrink-0">'
                        }
                        return '<div class="w-8 h-8 rounded-full border border-slate-200 bg-slate-50 text-slate-400 flex items-center justify-center flex-shrink-0">' +
                            '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                                '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>' +
                                '<circle cx="12" cy="7" r="4"/>' +
                            '</svg>' +
                        '</div>'
                    }

                    // The list arrives already filtered by the search term (the
                    // "Search chat" button sends it to the API); "Load more"
                    // pulls the next API page, so everything loaded is rendered.
                    function hasMoreConversations() {
                        return conversationsPage < conversationsLastPage
                    }

                    function extractConversationItems(payload) {
                        if (Array.isArray(payload)) return payload
                        if (payload && Array.isArray(payload.data)) return payload.data
                        return []
                    }

                    function hasLoadedMessage(messageId) {
                        if (!messageId) return false
                        return allLoadedMessages.some(function (item) {
                            return String(item && item.message_id) === String(messageId)
                        })
                    }

                    function moveConversationToTop(conversationId) {
                        if (!conversationId) return

                        var existingIdx = conversations.findIndex(function (item) {
                            return String(item.conversation_id) === String(conversationId)
                        })

                        if (existingIdx > 0) {
                            var moved = conversations.splice(existingIdx, 1)[0]
                            conversations.unshift(moved)
                        }
                    }

                    function markConversationReadSilently(conversationId) {
                        if (!conversationId) return

                        apiFetch("{{ url('/api/conversations') }}/" + encodeURIComponent(conversationId) + "/messages?per_page=1&page=1&mark_read=1", {
                            method: 'GET'
                        }).catch(function () {})
                    }

                    // ── Selection ──

                    function setSelectedConversation(convo) {
                        selectedConversation = convo || null
                        if (!selectedConversation) {
                            if (titleEl) titleEl.textContent = 'Select a conversation'
                            if (metaEl) metaEl.textContent = ''
                            if (chatAvatarWrap) { chatAvatarWrap.classList.add('hidden') }
                            if (chatHeaderIdentity) chatHeaderIdentity.disabled = true
                            if (quickMessageToggle) quickMessageToggle.disabled = true
                            closeQuickMessageMenu()
                            if (messageText) messageText.disabled = true
                            if (sendBtn) sendBtn.disabled = true
                            if (messageList) messageList.innerHTML = ''
                            return
                        }

                        var patientName = nameForUser(selectedConversation.user)

                        if (titleEl) titleEl.textContent = patientName
                        // Show email or last active meta instead of "Conversation #X"
                        var metaParts = []
                        if (selectedConversation.user && selectedConversation.user.email) {
                            metaParts.push(escapeHtml(selectedConversation.user.email))
                        }
                        if (selectedConversation.updated_at) {
                            var d = new Date(selectedConversation.updated_at)
                            if (!isNaN(d.getTime())) {
                                metaParts.push('Last activity: ' + d.toLocaleDateString())
                            }
                        }
                        if (metaEl) metaEl.textContent = metaParts.join(' · ')

                        // Set avatar in message card header
                        if (chatAvatarWrap) {
                            var user = selectedConversation.user
                            var picUrl = user && user.prof_path_url ? String(user.prof_path_url).trim() : ''
                            if (picUrl) {
                                chatAvatarWrap.innerHTML = '<img src="' + escapeAttr(picUrl) + '" alt="" class="w-8 h-8 rounded-full object-cover border border-slate-200 bg-white">'
                            } else {
                                chatAvatarWrap.innerHTML = '<div class="w-8 h-8 rounded-full border border-slate-200 bg-slate-50 text-slate-400 flex items-center justify-center">' +
                                    '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                                        '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/>' +
                                        '<circle cx="12" cy="7" r="4"/>' +
                                    '</svg>' +
                                '</div>'
                            }
                            chatAvatarWrap.classList.remove('hidden')
                        }

                        if (messageText) messageText.disabled = false
                        if (quickMessageToggle) quickMessageToggle.disabled = false
                        if (sendBtn) sendBtn.disabled = false
                        // The header identity only opens a profile for a real
                        // patient account.
                        if (chatHeaderIdentity) {
                            chatHeaderIdentity.disabled = !(selectedConversation.user && selectedConversation.user.user_id != null)
                        }

                        if (selectedConversation.conversation_id) {
                            loadMessages(selectedConversation.conversation_id)
                        } else {
                            // Registered patient with no chat yet - the
                            // conversation row is created on the first send.
                            allLoadedMessages = []
                            hasMoreMessages = false
                            if (messageList) {
                                messageList.innerHTML = '<div class="text-[0.78rem] text-slate-400">No messages yet. Send the first message to start this conversation.</div>'
                            }
                        }
                    }

                    // ── Render conversation list ──

                    function renderConversations() {
                        if (!conversationList) return
                        var items = conversations

                        if (!items.length) {
                            conversationList.innerHTML = '<div class="p-4 text-[0.78rem] text-slate-400">' +
                                (searchQuery ? 'No patients match your search.' : 'No patients yet.') +
                                '</div>'
                            if (loadMoreWrap) loadMoreWrap.classList.add('hidden')
                            return
                        }

                        var html = ''
                        items.forEach(function (c) {
                            var patientName = escapeHtml(nameForUser(c.user))
                            var previewHtml = lastMessagePreview(c)
                            var key = chatKey(c)
                            var isActive = selectedConversation && chatKey(selectedConversation) === key
                            var unreadCount = c.unread_count != null ? parseInt(c.unread_count, 10) : 0

                            html += '<button type="button" class="w-full text-left px-4 py-3 border-b border-line hover:bg-slate-50 transition-colors ' + (isActive ? 'bg-slate-50' : '') + '" data-chat-key="' + escapeAttr(key) + '" data-conversation-id="' + (c.conversation_id != null ? c.conversation_id : '') + '">' +
                                '<div class="flex items-start gap-3">' +
                                    profileAvatarHtml(c.user) +
                                    '<div class="flex-1 min-w-0">' +
                                        '<div class="flex items-center justify-between gap-2">' +
                                            '<div class="text-[0.8rem] font-semibold text-slate-800 truncate">' + patientName + '</div>' +
                                            (unreadCount > 0 ? '<div class="flex items-center gap-1"><span class="inline-flex items-center justify-center min-w-[18px] h-[18px] rounded-full bg-red-500 text-white text-[0.6rem] font-bold px-1">' + unreadCount + '</span></div>' : '') +
                                        '</div>' +
                                        '<div class="receptionConversationPreview text-[0.7rem] mt-0.5 truncate">' + previewHtml + '</div>' +
                                    '</div>' +
                                '</div>' +
                            '</button>'
                        })
                        conversationList.innerHTML = html

                        // Re-bind click events
                        var buttons = conversationList.querySelectorAll('button[data-chat-key]')
                        buttons.forEach(function (btn) {
                            btn.addEventListener('click', function () {
                                var key = chatKeyOfElement(this)
                                var convo = conversations.find(function (x) { return chatKey(x) === key })
                                setSelectedConversation(convo || null)
                                renderConversations()
                            })
                        })

                        // Show/hide load more
                        if (loadMoreWrap) {
                            if (hasMoreConversations()) {
                                loadMoreWrap.classList.remove('hidden')
                            } else {
                                loadMoreWrap.classList.add('hidden')
                            }
                        }
                    }

                    // ── Load conversations ──

                    var loadingConversations = false
                    // selectKey is a chat key (see chatKey()) so a patient who
                    // has no conversation yet can be re-selected after a reload.
                    function loadConversations(selectKey, page, append) {
                        if (loadingConversations) return
                        loadingConversations = true
                        page = page || 1
                        showError('')
                        if (!append && conversationList) conversationList.innerHTML = '<div class="p-4 text-[0.78rem] text-slate-400">Loading…</div>'

                        var endpoint = "{{ url('/api/conversations') }}?per_page=50&page=" + page
                        if (searchQuery) endpoint += '&search=' + encodeURIComponent(searchQuery)

                        apiFetch(endpoint, { method: 'GET' })
                            .then(function (response) {
                                return response.text().then(function (text) {
                                    var data = null
                                    try { data = text ? JSON.parse(text) : null } catch (e) {}
                                    return { ok: response.ok, status: response.status, data: data }
                                })
                            })
                            .then(function (result) {
                                if (!result.ok) {
                                    showError('Failed to load conversations.')
                                    if (conversationList) conversationList.innerHTML = ''
                                    loadingConversations = false
                                    return
                                }
                                var payload = result.data
                                var items = Array.isArray(payload.data) ? payload.data : (Array.isArray(payload) ? payload : [])
                                conversationsPage = parseInt(payload.current_page, 10) || page
                                conversationsLastPage = parseInt(payload.last_page, 10) || 1
                                conversations = append ? conversations.concat(items) : items

                                if (!append) {
                                    if (selectKey) {
                                        var picked = conversations.find(function (x) { return chatKey(x) === selectKey })
                                        selectedConversation = picked || null
                                    } else if (selectedConversation && !conversations.some(function (x) { return chatKey(x) === chatKey(selectedConversation) })) {
                                        // The open chat is not part of the new
                                        // result set (e.g. a search) - drop it.
                                        selectedConversation = null
                                    }
                                }

                                renderConversations()

                                if (!append) {
                                    setSelectedConversation(selectedConversation)
                                }

                                loadingConversations = false
                            })
                            .catch(function () {
                                showError('Network error while loading conversations.')
                                if (conversationList) conversationList.innerHTML = ''
                                loadingConversations = false
                            })
                    }

                    // ── Append a single message bubble to avoid flicker from full re-render ──

                    function appendMessageBubble(message) {
                        if (!messageList || !message) return
                        var isPatient = message.sender === 'user'
                        var bubbleClass = isPatient ? 'bg-slate-100 text-slate-800' : 'bg-green-600 text-white'
                        var alignClass = isPatient ? 'justify-start' : 'justify-end'
                        var senderName = isPatient ? 'Patient' : 'Receptionist/System'
                        var timeLabel = formatMessageTimestamp(message.created_at)
                        var div = document.createElement('div')
                        div.className = 'flex ' + alignClass
                        div.innerHTML = '<div class="max-w-[85%] rounded-2xl px-3 py-2 ' + bubbleClass + '">' +
                            '<div class="text-[0.68rem] opacity-80 mb-1">' + escapeHtml(senderName) + '</div>' +
                            '<div class="text-[0.8rem] whitespace-pre-wrap break-words">' + escapeHtml(message.message_text || '') + '</div>' +
                            (timeLabel ? '<div class="text-[0.62rem] opacity-70 mt-1 text-right">' + escapeHtml(timeLabel) + '</div>' : '') +
                        '</div>'
                        messageList.appendChild(div)
                    }

                    // ── Scroll to bottom of messages reliably ──

                    function scrollMessagesToBottom() {
                        if (!messageList) return
                        requestAnimationFrame(function () {
                            messageList.scrollTop = messageList.scrollHeight
                        })
                    }

                    // ── Load messages with pagination ──

                    function loadMessages(conversationId, page, skipLoading) {
                        page = page || 1
                        if (!messageList || !conversationId) return

                        if (page === 1 && !skipLoading) {
                            messageList.innerHTML = '<div class="text-[0.78rem] text-slate-400">Loading messages…</div>'
                            allLoadedMessages = []
                        }

                        apiFetch("{{ url('/api/conversations') }}/" + encodeURIComponent(conversationId) + "/messages?per_page=10&page=" + page + "&mark_read=1", { method: 'GET' })
                            .then(function (response) {
                                return response.text().then(function (text) {
                                    var data = null
                                    try { data = text ? JSON.parse(text) : null } catch (e) {}
                                    return { ok: response.ok, status: response.status, data: data }
                                })
                            })
                            .then(function (result) {
                                if (!result.ok) {
                                    if (page === 1) messageList.innerHTML = '<div class="text-[0.78rem] text-red-500">Failed to load messages.</div>'
                                    return
                                }
                                var payload = result.data
                                // API returns newest-first; reverse to display oldest at top
                                var items = Array.isArray(payload.data) ? payload.data.slice().reverse() : []

                                if (page === 1) {
                                    allLoadedMessages = items
                                } else {
                                    // Prepend older messages above current ones
                                    allLoadedMessages = items.concat(allLoadedMessages)
                                }

                                hasMoreMessages = payload.current_page < payload.last_page
                                messagePage = page

                                // Skip full re-render during background sync (avoids flicker)
                                if (!skipLoading) {
                                    renderAllMessages(allLoadedMessages, hasMoreMessages, conversationId)
                                }

                                // Scroll to bottom only on first load
                                if (page === 1) {
                                    scrollMessagesToBottom()
                                }

                                // Mark conversation as read locally
                                var convo = conversations.find(function (x) { return String(x.conversation_id) === String(conversationId) })
                                if (convo) {
                                    convo.unread_count = 0
                                    if (!skipLoading) {
                                        renderConversations()
                                    }
                                }
                            })
                            .catch(function () {
                                if (page === 1) messageList.innerHTML = '<div class="text-[0.78rem] text-red-500">Network error while loading messages.</div>'
                            })
                    }

                    function renderAllMessages(messages, hasMore, conversationId) {
                        if (!messages.length) {
                            messageList.innerHTML = '<div class="text-[0.78rem] text-slate-400">No messages yet.</div>'
                            return
                        }

                        var html = ''

                        // "Load older messages" button at the top
                        if (hasMore) {
                            html += '<div class="text-center py-1">' +
                                '<button type="button" class="receptionLoadMoreMessages text-[0.7rem] font-semibold text-green-600 hover:text-green-700 transition-colors">Load older messages</button>' +
                            '</div>'
                        }

                        messages.forEach(function (m) {
                            var isPatient = m.sender === 'user'
                            var bubbleClass = isPatient ? 'bg-slate-100 text-slate-800' : 'bg-green-600 text-white'
                            var alignClass = isPatient ? 'justify-start' : 'justify-end'
                            var senderName = isPatient ? 'Patient' : 'Receptionist/System'
                            var timeLabel = formatMessageTimestamp(m.created_at)
                            html += '<div class="flex ' + alignClass + '">' +
                                '<div class="max-w-[85%] rounded-2xl px-3 py-2 ' + bubbleClass + '">' +
                                    '<div class="text-[0.68rem] opacity-80 mb-1">' + escapeHtml(senderName) + '</div>' +
                                    '<div class="text-[0.8rem] whitespace-pre-wrap break-words">' + escapeHtml(m.message_text || '') + '</div>' +
                                    (timeLabel ? '<div class="text-[0.62rem] opacity-70 mt-1 text-right">' + escapeHtml(timeLabel) + '</div>' : '') +
                                '</div>' +
                            '</div>'
                        })

                        messageList.innerHTML = html

                        // Bind load more button
                        messageList.querySelectorAll('.receptionLoadMoreMessages').forEach(function (btn) {
                            btn.addEventListener('click', function () {
                                loadMessages(conversationId, messagePage + 1)
                            })
                        })
                    }

                    // ── Search ──
                    // The bar holds the term and "Search chat" applies it: the
                    // term goes to the API, which returns the matching patients
                    // (not only the ones already loaded).

                    function applySearch() {
                        searchQuery = searchInput ? String(searchInput.value || '').trim() : ''
                        loadConversations(null, 1, false)
                    }

                    if (searchBtn) {
                        searchBtn.addEventListener('click', applySearch)
                    }

                    if (searchInput) {
                        searchInput.addEventListener('keydown', function (e) {
                            if (e.key !== 'Enter') return
                            e.preventDefault()
                            applySearch()
                        })
                    }

                    // ── Load More button ──
                    // Pulls the next API page of patients.

                    if (loadMoreBtn) {
                        loadMoreBtn.addEventListener('click', function () {
                            if (!hasMoreConversations()) return
                            loadConversations(null, conversationsPage + 1, true)
                        })
                    }

                    // ── Refresh button - refreshes both panels simultaneously ──

                    if (refreshBtn) {
                        refreshBtn.addEventListener('click', function () {
                            var key = selectedConversation ? chatKey(selectedConversation) : null
                            var convoId = selectedConversation ? selectedConversation.conversation_id : null
                            loadConversations(key)
                            if (convoId) loadMessages(convoId)
                        })
                    }

                    // ── Chat header identity ──
                    // The avatar + name in the conversation header open the
                    // patient's full profile. Registered once; the conversation
                    // is read at click time.
                    if (chatHeaderIdentity) {
                        chatHeaderIdentity.addEventListener('click', function () {
                            var user = selectedConversation ? selectedConversation.user : null
                            if (!user || user.user_id == null) return
                            if (typeof window.openLinkedUserProfile === 'function') {
                                window.openLinkedUserProfile('patient', user, user.user_id)
                            }
                        })
                    }

                    if (quickMessageToggle && quickMessageMenu) {
                        quickMessageToggle.addEventListener('click', function (e) {
                            e.stopPropagation()
                            if (quickMessageToggle.disabled) return
                            quickMessageMenu.classList.toggle('hidden')
                        })

                        quickMessageMenu.querySelectorAll('.receptionQuickMessageOption').forEach(function (btn) {
                            btn.addEventListener('click', function () {
                                if (!messageText || messageText.disabled) return
                                var value = String(this.getAttribute('data-message') || '').trim()
                                if (!value) return
                                var current = String(messageText.value || '').trim()
                                messageText.value = current ? (current + '\n' + value) : value
                                messageText.focus()
                                closeQuickMessageMenu()
                            })
                        })

                        if (!window.__receptionMessageClickBound) {
                            window.__receptionMessageClickBound = true
                            document.addEventListener('click', function (e) {
                            if (!quickMessageMenu.contains(e.target) && !quickMessageToggle.contains(e.target)) {
                                closeQuickMessageMenu()
                            }
                            })
                        }
                    }

                    // ── Conversation on demand ──
                    // Registered patients are listed before they have a chat, so
                    // the conversation row is created the first time something is
                    // actually sent to them.

                    function ensureConversation(convo) {
                        if (convo && convo.conversation_id) {
                            return Promise.resolve(convo.conversation_id)
                        }

                        var patientId = patientIdOf(convo)
                        if (!patientId) {
                            var missing = new Error('This patient has no messaging account.')
                            missing.handled = true
                            return Promise.reject(missing)
                        }

                        return apiFetch("{{ url('/api/conversations') }}", {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json' },
                            body: JSON.stringify({ patient_id: parseInt(patientId, 10) })
                        }).then(function (response) {
                            return response.json().then(function (data) {
                                if (!response.ok || !data || !data.conversation_id) {
                                    var failed = new Error('Failed to start a conversation for this patient.')
                                    failed.handled = true
                                    throw failed
                                }

                                convo.conversation_id = data.conversation_id
                                return data.conversation_id
                            })
                        })
                    }

                    // ── Send form ──

                    if (sendForm) {
                        sendForm.addEventListener('submit', function (e) {
                            e.preventDefault()
                            showError('')
                            if (!selectedConversation) return
                            var text = messageText ? String(messageText.value || '').trim() : ''
                            if (!text) return

                            if (sendBtn) sendBtn.disabled = true

                            ensureConversation(selectedConversation)
                                .then(function (conversationId) {
                                    return apiFetch("{{ url('/api/conversations') }}/" + encodeURIComponent(conversationId) + "/messages", {
                                        method: 'POST',
                                        headers: { 'Content-Type': 'application/json' },
                                        body: JSON.stringify({ message_text: text })
                                    })
                                })
                                .then(function (response) {
                                    return response.json().then(function (data) {
                                        return { ok: response.ok, status: response.status, data: data }
                                    }).catch(function (jsonErr) {
                                        try { console.error('[Send] JSON parse error:', jsonErr, 'status:', response.status) } catch (_) {}
                                        return { ok: false, status: response.status, data: null, parseError: true }
                                    })
                                })
                                .then(function (result) {
                                    if (!result.ok) {
                                        var errMsg = 'Failed to send message.'
                                        if (result.parseError) {
                                            errMsg = 'Failed to parse server response (status ' + result.status + '). Check server logs.'
                                        } else if (result.data && result.data.message) {
                                            errMsg = result.data.message
                                        }
                                        showError(errMsg)
                                        return
                                    }
                                    if (messageText) messageText.value = ''
                                    // Local-only update - no fetch, no flicker. Reverb handles sync.
                                    try {
                                        syncConversationAfterOutgoingMessage(result.data)
                                        allLoadedMessages.push(result.data)
                                        appendMessageBubble(result.data)
                                        scrollMessagesToBottom()
                                    } catch (e) {
                                        try { console.error('[Send] Optimistic update error:', e) } catch (_) {}
                                        // Fallback: load messages normally on error
                                        loadMessages(selectedConversation.conversation_id, 1, false)
                                    }
                                })
                                .catch(function (err) {
                                    try { console.error('[Send] Catch error:', err) } catch (_) {}
                                    if (err && err.handled) {
                                        showError(err.message)
                                        return
                                    }
                                    var detail = ''
                                    if (err && err.message) detail = err.message
                                    showError('Network error while sending message.' + (detail ? ' (' + detail + ')' : ''))
                                })
                                .finally(function () {
                                    if (sendBtn) sendBtn.disabled = false
                                })
                        })
                    }

                    // ── Initial load (only if authenticated) ──

                    // Same key the rest of the dashboards read - `user_data` is
                    // never written, so gating on it left the list empty until
                    // something else triggered a load.
                    var _cachedUserId = null
                    try { _cachedUserId = window.localStorage ? window.localStorage.getItem('current_user_id') : null } catch (_) {}

                    if (_cachedUserId) {
                        loadConversations()
                    } else {
                        // localStorage can be cleared between visits; the session
                        // cookie still identifies the signed-in user.
                        apiFetch("{{ url('/api/me') }}", { method: 'GET' })
                            .then(function (response) { return response.ok ? response.json() : null })
                            .then(function (me) { if (me && me.user_id) loadConversations() })
                            .catch(function () {})
                    }

                    // ── Targeted conversation update via Reverb (no flicker) ──

                    function fetchAndPatchConversation(conversationWithUserId, activeConversationId, incomingMessage) {
                        // Scoped to the patient that wrote in - the inbox lists
                        // every patient, so pulling the whole list would be both
                        // slower and pointless.
                        apiFetch("{{ url('/api/conversations') }}?patient_id=" + encodeURIComponent(conversationWithUserId) + "&per_page=1", { method: 'GET' })
                            .then(function (response) {
                                return response.text().then(function (text) {
                                    var data = null
                                    try { data = text ? JSON.parse(text) : null } catch (e) {}
                                    return { ok: response.ok, status: response.status, data: data }
                                })
                            })
                            .then(function (result) {
                                if (!result.ok || !result.data) return
                                var items = extractConversationItems(result.data)

                                // Find the affected conversation
                                var affected = items.find(function (c) {
                                    return c.user && String(c.user.user_id || c.user.id) === String(conversationWithUserId)
                                })
                                if (!affected) return

                                // Update in-memory array. Matched by patient so a
                                // row that had no conversation yet is replaced
                                // instead of being listed twice.
                                var affectedPatient = patientIdOf(affected)
                                var affectedKey = chatKey(affected)
                                var existingIdx = conversations.findIndex(function (c) {
                                    if (affectedPatient && patientIdOf(c) === affectedPatient) return true
                                    return chatKey(c) === affectedKey
                                })

                                if (existingIdx >= 0) {
                                    conversations[existingIdx] = affected
                                } else {
                                    conversations.unshift(affected)
                                }

                                moveConversationToTop(affected.conversation_id)

                                if (selectedConversation && affectedPatient && patientIdOf(selectedConversation) === affectedPatient) {
                                    selectedConversation = affected
                                }

                                renderConversations()

                                if (
                                    incomingMessage &&
                                    activeConversationId &&
                                    String(activeConversationId) === String(affected.conversation_id) &&
                                    !hasLoadedMessage(incomingMessage.message_id)
                                ) {
                                    allLoadedMessages.push(incomingMessage)
                                    appendMessageBubble(incomingMessage)
                                    scrollMessagesToBottom()
                                    if (incomingMessage.sender === 'user') {
                                        markConversationReadSilently(affected.conversation_id)
                                    }
                                }
                            })
                            .catch(function () {})
                    }

                    function handleRealtimeMessageEvent(eventPayload) {
                        if (!eventPayload) return

                        var activeConversationId = selectedConversation ? String(selectedConversation.conversation_id) : null
                        var conversationId = eventPayload.conversation_id != null ? String(eventPayload.conversation_id) : null
                        var patientId = eventPayload.patient_id != null ? String(eventPayload.patient_id) : null
                        var incomingMessage = eventPayload.message || null

                        var convo = conversations.find(function (item) {
                            if (conversationId && String(item.conversation_id) === conversationId) return true
                            return patientId && item.user && String(item.user.user_id || item.user.id) === patientId
                        })

                        if (!convo) {
                            if (patientId) {
                                fetchAndPatchConversation(patientId, activeConversationId, incomingMessage)
                            }
                            return
                        }

                        // The row was listed before the patient had a chat (no
                        // conversation id yet); now that one exists, adopt it so
                        // the entry is addressed by conversation from here on.
                        if (!convo.conversation_id && conversationId) {
                            convo.conversation_id = conversationId
                        }

                        if (incomingMessage) {
                            convo.latest_message = incomingMessage
                            convo.updated_at = incomingMessage.created_at || eventPayload.timestamp || new Date().toISOString()

                            if (activeConversationId && String(convo.conversation_id) === activeConversationId) {
                                convo.unread_count = 0

                                if (!hasLoadedMessage(incomingMessage.message_id)) {
                                    allLoadedMessages.push(incomingMessage)
                                    appendMessageBubble(incomingMessage)
                                    scrollMessagesToBottom()
                                }

                                if (incomingMessage.sender === 'user') {
                                    markConversationReadSilently(convo.conversation_id)
                                }
                            } else if (incomingMessage.sender === 'user') {
                                convo.unread_count = parseInt(convo.unread_count || 0, 10) + 1
                            }
                        }

                        if (selectedConversation && String(selectedConversation.conversation_id) === String(convo.conversation_id)) {
                            selectedConversation = convo
                        }

                        moveConversationToTop(convo.conversation_id)
                        renderConversations()
                    }

                    function updateNotificationBadge() {
                        // Lightweight unread badge update without re-rendering the list
                        apiFetch("{{ url('/api/conversations') }}?per_page=1", { method: 'GET' })
                            .then(function (response) {
                                return response.text().then(function (text) {
                                    var data = null
                                    try { data = text ? JSON.parse(text) : null } catch (e) {}
                                    return { ok: response.ok, status: response.status, data: data }
                                })
                            })
                            .then(function (result) {
                                if (!result.ok || !result.data) return
                                var items = extractConversationItems(result.data)
                                var totalUnread = 0
                                items.forEach(function (c) {
                                    var uc = c.unread_count != null ? parseInt(c.unread_count, 10) : 0
                                    if (uc > 0) totalUnread += uc
                                })
                                if (totalUnread > 0) {
                                    // Update a badge element if one exists in the page header
                                    var badge = document.getElementById('receptionUnreadBadge')
                                    if (badge) {
                                        badge.textContent = totalUnread > 99 ? '99+' : String(totalUnread)
                                        badge.classList.remove('hidden')
                                    }
                                } else {
                                    var badge = document.getElementById('receptionUnreadBadge')
                                    if (badge) badge.classList.add('hidden')
                                }
                            })
                            .catch(function () {})
                    }

                    // ── Reverb listener for real-time messages ──

                    function subscribeReceptionRealtime(userId) {
                        if (!userId) return
                        if (typeof window.Echo === 'undefined' || !window.Echo) return

                        // Subscribe to message channel for surgical updates (no flicker)
                        window.Echo.private('messages.' + userId)
                            .listen('.message.new', function (e) {
                                handleRealtimeMessageEvent(e)
                            });

                        // Keep notification channel for general notification awareness
                        window.Echo.private('notifications.' + userId)
                            .listen('.notification.new', function (e) {
                                // Only update unread badge count - no full list re-render
                                updateNotificationBadge()
                            });
                    }

                    // Nothing ever writes a `user_data` key, so reading one left
                    // `userId` null and the page never subscribed - new patient
                    // messages only showed up after a manual reload. Login stores
                    // `current_user_id`; /api/me covers a cleared localStorage.
                    var cachedReceptionUserId = null
                    try { cachedReceptionUserId = window.localStorage ? window.localStorage.getItem('current_user_id') : null; } catch (_) {}

                    if (cachedReceptionUserId) {
                        subscribeReceptionRealtime(cachedReceptionUserId)
                    } else {
                        apiFetch("{{ url('/api/me') }}", { method: 'GET' })
                            .then(function (response) { return response.ok ? response.json() : null })
                            .then(function (me) { subscribeReceptionRealtime(me && me.user_id ? me.user_id : null) })
                            .catch(function () {})
                    }
                }
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', onReady)
                } else {
                    onReady()
                }
            })()
            </script>
