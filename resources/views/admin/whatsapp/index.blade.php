@extends('admin.layouts.app')

@section('content')
<div class="page-heading d-flex justify-content-between align-items-center flex-wrap gap-2">
    <h3 class="mb-0"><i class="bi bi-whatsapp text-success"></i> WhatsApp — Boîte de réception</h3>
    <div class="d-flex align-items-center gap-2">
        <div class="text-muted small text-end">
            @if(! settings('whatsapp.meta_phone_number_id'))
                <span class="text-danger"><i class="bi bi-exclamation-triangle"></i> Credentials Meta non configurées — <a href="{{ route('admin.settings.group', 'whatsapp') }}">configurer</a>.</span>
            @else
                Fenêtre libre : 24h après le dernier msg reçu. Sinon → template.
            @endif
        </div>
        <a href="{{ route('admin.whatsapp.templates.index') }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-text"></i> Modèles
        </a>
        <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#newWaChatModal">
            <i class="bi bi-plus-lg"></i> Nouvelle discussion
        </button>
    </div>
</div>

@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

<div class="page-content">
<div class="card">
<div class="card-body p-0">

<div class="row g-0" style="min-height: 70vh;">

    {{-- ─────────────────────── Liste conversations ─────────────────────── --}}
    <div class="col-12 col-md-4 border-end" style="max-height: 75vh; overflow-y: auto;">
        <div class="p-2 border-bottom bg-light">
            <div class="input-group input-group-sm">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" class="form-control" id="waConvSearch" value="{{ $q }}" placeholder="Nom ou numéro…" autocomplete="off">
                <button type="button" class="btn btn-outline-secondary d-none" id="waConvSearchClear" title="Effacer">
                    <i class="bi bi-x"></i>
                </button>
            </div>
        </div>
        <script>
        (function () {
            var input = document.getElementById('waConvSearch');
            var clear = document.getElementById('waConvSearchClear');
            if (!input) return;
            function filter() {
                var term = input.value.trim().toLowerCase();
                clear.classList.toggle('d-none', term === '');
                var rows = document.querySelectorAll('.wa-conv');
                var visible = 0;
                rows.forEach(function (row) {
                    var hay = (row.getAttribute('data-search') || '').toLowerCase();
                    var hit = term === '' || hay.indexOf(term) !== -1;
                    row.style.display = hit ? '' : 'none';
                    if (hit) visible++;
                });
                var empty = document.getElementById('waConvEmpty');
                if (empty) empty.style.display = (visible === 0 && rows.length) ? '' : 'none';
            }
            input.addEventListener('input', filter);
            clear.addEventListener('click', function () { input.value = ''; filter(); input.focus(); });
            filter();
        })();
        </script>

        @forelse($conversations as $c)
            @php
                $lm       = $c->latestMessage;
                $isOut    = $lm && $lm->direction === 'out';
                $previewText = trim((string) ($lm->body ?? ''));
                if ($previewText === '' && $lm && $lm->media_mime) {
                    $previewText = str_starts_with($lm->media_mime, 'image/') ? 'Photo'
                        : (str_starts_with($lm->media_mime, 'video/') ? 'Vidéo'
                        : (str_starts_with($lm->media_mime, 'audio/') ? 'Message vocal'
                        : 'Fichier'));
                }
                $mediaIcon = null;
                if ($lm && $lm->media_mime) {
                    $mediaIcon = str_starts_with($lm->media_mime, 'image/') ? 'bi-camera-fill'
                        : (str_starts_with($lm->media_mime, 'video/') ? 'bi-camera-video-fill'
                        : (str_starts_with($lm->media_mime, 'audio/') ? 'bi-mic-fill'
                        : 'bi-paperclip'));
                }
                $name    = $c->display_name ?: $c->wa_phone;
                $initial = mb_strtoupper(mb_substr(ltrim($name, '+ '), 0, 1));
                $isActive = $active && $active->id === $c->id;
            @endphp
            <a href="{{ route('admin.whatsapp.show', $c) }}"
               class="wa-conv d-flex align-items-center text-decoration-none text-reset border-bottom px-3 py-2 gap-3 {{ $isActive ? 'bg-light' : '' }}"
               data-search="{{ ($c->display_name ?? '') . ' ' . $c->wa_phone }}"
               style="min-height: 72px;">
                <div class="flex-shrink-0 d-flex align-items-center justify-content-center rounded-circle text-white fw-semibold"
                     style="width:48px;height:48px;background:#25D366;font-size:1.1rem;">
                    {{ $initial ?: '#' }}
                </div>
                <div class="flex-grow-1 min-w-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="fw-semibold text-truncate" style="min-width:0;">
                            {{ $name }}
                        </div>
                        <div class="small flex-shrink-0 ms-2 {{ $c->unread_count > 0 ? 'text-success fw-semibold' : 'text-muted' }}">
                            {{ $c->last_message_at?->diffForHumans(null, true) }}
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mt-1">
                        <div class="text-muted small text-truncate d-flex align-items-center gap-1" style="min-width:0;">
                            @if($isOut && $lm)
                                @switch($lm->status)
                                    @case('sent')      <i class="bi bi-check flex-shrink-0"></i> @break
                                    @case('delivered') <i class="bi bi-check-all flex-shrink-0"></i> @break
                                    @case('read')      <i class="bi bi-check-all text-primary flex-shrink-0"></i> @break
                                    @case('failed')    <i class="bi bi-exclamation-circle text-danger flex-shrink-0"></i> @break
                                    @default           <i class="bi bi-check flex-shrink-0"></i>
                                @endswitch
                            @endif
                            @if($mediaIcon)
                                <i class="bi {{ $mediaIcon }} flex-shrink-0"></i>
                            @endif
                            <span class="text-truncate">
                                {{ $previewText !== '' ? $previewText : $c->wa_phone }}
                            </span>
                        </div>
                        @if($c->unread_count > 0)
                            <span class="badge bg-success rounded-pill flex-shrink-0 ms-2">{{ $c->unread_count }}</span>
                        @endif
                    </div>
                </div>
            </a>
        @empty
            <div class="p-4 text-center text-muted">
                <i class="bi bi-whatsapp fs-1 d-block mb-2"></i>
                Aucune conversation.<br>
                <small>Les messages reçus sur votre numéro WhatsApp apparaîtront ici.</small>
            </div>
        @endforelse
        <div id="waConvEmpty" class="p-4 text-center text-muted" style="display:none;">
            <i class="bi bi-search fs-3 d-block mb-2"></i>
            <small>Aucune conversation ne correspond à votre recherche.</small>
        </div>

        <div class="p-2">{{ $conversations->links() }}</div>
    </div>

    {{-- ─────────────────────── Thread ─────────────────────── --}}
    <div class="col-12 col-md-8 d-flex flex-column" style="max-height: 75vh;">
        @if($active)
            <div class="p-3 border-bottom d-flex justify-content-between align-items-center">
                <div>
                    <div class="fw-semibold">{{ $active->display_name ?: $active->wa_phone }}</div>
                    <div class="text-muted small">{{ $active->wa_phone }}</div>
                </div>
                <div class="text-end">
                    @if($active->canSendFreeform())
                        <span class="badge bg-success">Fenêtre 24h ouverte</span>
                    @else
                        <span class="badge bg-warning text-dark">Hors 24h — template requis</span>
                    @endif
                </div>
            </div>

            <div class="flex-grow-1 p-3" style="overflow-y: auto; background: #efeae2;" id="wa-thread">
                @foreach($messages as $m)
                    <div class="d-flex mb-2 {{ $m->direction === 'out' ? 'justify-content-end' : 'justify-content-start' }}">
                        <div class="p-2 rounded shadow-sm" style="max-width: 70%; background: {{ $m->direction === 'out' ? '#dcf8c6' : '#fff' }};">
                            @if($m->media_path)
                                @php $mediaUrl = asset('storage/' . $m->media_path); @endphp
                                @if(str_starts_with((string) $m->media_mime, 'image/'))
                                    <a href="{{ $mediaUrl }}" target="_blank">
                                        <img src="{{ $mediaUrl }}" alt="image" style="max-width: 100%; max-height: 300px; border-radius: 6px; display: block;">
                                    </a>
                                @elseif(str_starts_with((string) $m->media_mime, 'video/'))
                                    <video controls style="max-width: 100%; max-height: 300px; border-radius: 6px; display: block;">
                                        <source src="{{ $mediaUrl }}" type="{{ $m->media_mime }}">
                                    </video>
                                @elseif(str_starts_with((string) $m->media_mime, 'audio/'))
                                    <audio controls style="max-width: 100%; display: block;">
                                        <source src="{{ $mediaUrl }}" type="{{ $m->media_mime }}">
                                    </audio>
                                @else
                                    <a href="{{ $mediaUrl }}" target="_blank" class="d-inline-flex align-items-center gap-2 text-decoration-none">
                                        <i class="bi bi-file-earmark fs-4"></i>
                                        <span>Télécharger le fichier</span>
                                    </a>
                                @endif
                            @endif
                            <div style="white-space: pre-wrap; word-break: break-word; @if($m->direction === 'out' && $m->status === 'failed') opacity:.55; @endif">{{ $m->body }}</div>
                            @if($m->direction === 'out' && $m->status === 'failed' && $m->error)
                                <div class="mt-2 p-2 rounded small"
                                     style="background:#fff3f3;border:1px solid #f5c2c7;color:#842029;white-space:pre-wrap;word-break:break-word;">
                                    <strong><i class="bi bi-exclamation-triangle"></i> Non livré :</strong>
                                    {{ $m->error }}
                                </div>
                            @endif
                            <div class="text-muted small mt-1 d-flex gap-2 justify-content-end align-items-center">
                                <span>{{ $m->sent_at?->format('d/m H:i') }}</span>
                                @if($m->direction === 'out')
                                    @switch($m->status)
                                        @case('sent')      <i class="bi bi-check" title="Envoyé"></i> @break
                                        @case('delivered') <i class="bi bi-check-all" title="Reçu"></i> @break
                                        @case('read')      <i class="bi bi-check-all text-primary" title="Lu"></i> @break
                                        @case('failed')    <i class="bi bi-exclamation-circle text-danger" title="{{ $m->error }}"></i> @break
                                    @endswitch
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="p-3 border-top bg-white">
                @if($active->canSendFreeform())
                    <form method="POST" action="{{ route('admin.whatsapp.reply', $active) }}"
                          enctype="multipart/form-data" id="waReplyForm">
                        @csrf
                        <input type="hidden" name="voice" id="waVoiceFlag" value="0">

                        {{-- Media preview (chosen file / recorded audio). --}}
                        <div id="waMediaPreview" class="mb-2 d-none border rounded p-2 d-flex align-items-center gap-2 bg-light">
                            <i class="bi bi-paperclip"></i>
                            <span class="small text-truncate flex-grow-1" id="waMediaName"></span>
                            <button type="button" class="btn btn-sm btn-outline-danger" id="waMediaClear" title="Retirer">
                                <i class="bi bi-x-lg"></i>
                            </button>
                        </div>

                        {{-- Live recorder state. --}}
                        <div id="waRecState" class="mb-2 d-none border rounded p-2 d-flex align-items-center gap-2" style="background:#fde8e8;">
                            <i class="bi bi-record-circle-fill text-danger"></i>
                            <span class="small">Enregistrement… <span id="waRecTimer">0:00</span></span>
                            <div class="ms-auto d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="waRecCancel">
                                    <i class="bi bi-x-lg"></i> Annuler
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success" id="waRecStop">
                                    <i class="bi bi-stop-fill"></i> Arrêter
                                </button>
                                <button type="button" class="btn btn-sm btn-success" id="waRecSend">
                                    <i class="bi bi-send"></i> Envoyer
                                </button>
                            </div>
                        </div>

                        <div class="d-flex align-items-center gap-2 position-relative">
                            <button type="button" class="btn btn-light border d-inline-flex align-items-center justify-content-center"
                                    id="waEmojiBtn" title="Emoji" style="width:40px;height:40px;">
                                <i class="bi bi-emoji-smile"></i>
                            </button>
                            <button type="button" class="btn btn-light border d-inline-flex align-items-center justify-content-center"
                                    id="waFileBtn" title="Joindre un fichier" style="width:40px;height:40px;">
                                <i class="bi bi-paperclip"></i>
                            </button>
                            <input type="file" name="media" id="waFileInput" class="d-none"
                                   accept="image/*,audio/*,video/*,application/pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.txt,.zip">

                            <textarea name="body" id="waBody" class="form-control" rows="1" maxlength="4096"
                                      placeholder="Votre réponse…"
                                      style="height:40px;min-height:40px;max-height:140px;resize:none;overflow-y:auto;"></textarea>

                            <button type="button" class="btn btn-light border d-inline-flex align-items-center justify-content-center"
                                    id="waMicBtn" title="Message vocal" style="width:40px;height:40px;">
                                <i class="bi bi-mic-fill"></i>
                            </button>
                            <button class="btn btn-success d-inline-flex align-items-center justify-content-center"
                                    type="submit" id="waSendBtn" style="width:40px;height:40px;">
                                <i class="bi bi-send"></i>
                            </button>

                            {{-- Emoji panel. --}}
                            <div id="waEmojiPanel" class="d-none position-absolute shadow bg-white border rounded p-2"
                                 style="bottom: 110%; left: 0; width: 300px; max-height: 240px; overflow-y: auto; z-index: 1050;"></div>
                        </div>
                    </form>

                    <script>
                    (function () {
                        var form     = document.getElementById('waReplyForm');
                        if (!form) return;
                        var body     = document.getElementById('waBody');
                        var fileBtn  = document.getElementById('waFileBtn');
                        var fileIn   = document.getElementById('waFileInput');
                        var prev     = document.getElementById('waMediaPreview');
                        var prevName = document.getElementById('waMediaName');
                        var prevClr  = document.getElementById('waMediaClear');
                        var voiceFlag= document.getElementById('waVoiceFlag');

                        fileBtn.addEventListener('click', function () { fileIn.click(); });
                        fileIn.addEventListener('change', function () {
                            if (fileIn.files && fileIn.files[0]) {
                                prevName.textContent = fileIn.files[0].name + ' (' + Math.round(fileIn.files[0].size/1024) + ' Ko)';
                                prev.classList.remove('d-none');
                                voiceFlag.value = '0';
                            }
                        });
                        prevClr.addEventListener('click', function () {
                            fileIn.value = '';
                            prev.classList.add('d-none');
                            voiceFlag.value = '0';
                        });

                        /* ─── Emoji picker ─── */
                        var emojiBtn   = document.getElementById('waEmojiBtn');
                        var emojiPanel = document.getElementById('waEmojiPanel');
                        var EMOJIS = [
                            '😀','😃','😄','😁','😆','😅','😂','🤣','🙂','🙃','😉','😊','😇','🥰','😍','🤩',
                            '😘','😗','😚','😙','😋','😛','😜','🤪','😝','🤑','🤗','🤭','🤫','🤔','🤐','🤨',
                            '😐','😑','😶','😏','😒','🙄','😬','🤥','😌','😔','😪','🤤','😴','😷','🤒','🤕',
                            '🤢','🤮','🥵','🥶','🥴','😵','🤯','🤠','🥳','😎','🤓','🧐','😕','😟','🙁','☹️',
                            '😮','😯','😲','😳','🥺','😦','😧','😨','😰','😥','😢','😭','😱','😖','😣','😞',
                            '😓','😩','😫','🥱','😤','😡','😠','🤬','👍','👎','👌','✌️','🤞','🤟','🤘','🤙',
                            '👈','👉','👆','👇','☝️','✋','🤚','🖐️','🖖','👋','🤝','🙏','💪','🦵','🦶','👀',
                            '❤️','🧡','💛','💚','💙','💜','🖤','🤍','🤎','💔','❣️','💕','💞','💓','💗','💖',
                            '💘','💝','🔥','✨','🎉','🎊','🎁','🏆','⭐','🌟','💯','✅','❌','⚠️','📞','📱',
                            '🚗','🚙','🏎️','🛻','🚚','🚛','🛵','🏍️','🚲','⛽','🅿️','🔧','🔨','🛠️','🗓️','📍'
                        ];
                        emojiPanel.innerHTML = EMOJIS.map(function (e) {
                            return '<button type="button" class="btn btn-sm p-1 wa-emoji" style="font-size:1.2rem;line-height:1;">' + e + '</button>';
                        }).join('');
                        emojiBtn.addEventListener('click', function (ev) {
                            ev.stopPropagation();
                            emojiPanel.classList.toggle('d-none');
                        });
                        document.addEventListener('click', function (ev) {
                            if (!emojiPanel.contains(ev.target) && ev.target !== emojiBtn && !emojiBtn.contains(ev.target)) {
                                emojiPanel.classList.add('d-none');
                            }
                        });
                        emojiPanel.addEventListener('click', function (ev) {
                            var b = ev.target.closest('.wa-emoji');
                            if (!b) return;
                            var start = body.selectionStart || body.value.length;
                            var end   = body.selectionEnd   || body.value.length;
                            body.value = body.value.slice(0, start) + b.textContent + body.value.slice(end);
                            var pos = start + b.textContent.length;
                            body.focus();
                            body.setSelectionRange(pos, pos);
                        });

                        /* ─── Voice recorder (MediaRecorder) ─── */
                        var micBtn    = document.getElementById('waMicBtn');
                        var recState  = document.getElementById('waRecState');
                        var recTimer  = document.getElementById('waRecTimer');
                        var recStop   = document.getElementById('waRecStop');
                        var recCancel = document.getElementById('waRecCancel');
                        var recSend   = document.getElementById('waRecSend');
                        var mediaRec  = null, chunks = [], timerId = null, startedAt = 0, stream = null;
                        var sendOnStop = false;

                        function fmt(s) {
                            var m = Math.floor(s / 60), r = s % 60;
                            return m + ':' + (r < 10 ? '0' + r : r);
                        }
                        function cleanup() {
                            if (timerId) { clearInterval(timerId); timerId = null; }
                            if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); }
                            stream = null;
                            recState.classList.add('d-none');
                        }

                        micBtn.addEventListener('click', async function () {
                            if (!navigator.mediaDevices || !window.MediaRecorder) {
                                alert("Votre navigateur ne supporte pas l'enregistrement audio.");
                                return;
                            }
                            try {
                                stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                            } catch (err) {
                                alert("Impossible d'accéder au micro : " + (err && err.message || err));
                                return;
                            }
                            // Prefer OGG/Opus (what WhatsApp accepts); fall back to WebM/Opus.
                            var mime = '';
                            if (window.MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported('audio/ogg;codecs=opus')) {
                                mime = 'audio/ogg;codecs=opus';
                            } else if (window.MediaRecorder.isTypeSupported && MediaRecorder.isTypeSupported('audio/webm;codecs=opus')) {
                                mime = 'audio/webm;codecs=opus';
                            }
                            chunks = [];
                            mediaRec = mime ? new MediaRecorder(stream, { mimeType: mime }) : new MediaRecorder(stream);
                            mediaRec.ondataavailable = function (e) { if (e.data && e.data.size) chunks.push(e.data); };
                            mediaRec.onstop = function () {
                                var blob = new Blob(chunks, { type: mediaRec.mimeType || 'audio/webm' });
                                var ext  = (mediaRec.mimeType || '').indexOf('ogg') !== -1 ? 'ogg' : 'webm';
                                var name = 'voice-' + Date.now() + '.' + ext;
                                var file = new File([blob], name, { type: blob.type });
                                var dt   = new DataTransfer();
                                dt.items.add(file);
                                fileIn.files = dt.files;
                                prevName.textContent = 'Message vocal (' + Math.round(blob.size/1024) + ' Ko)';
                                prev.classList.remove('d-none');
                                voiceFlag.value = '1';
                                cleanup();
                                if (sendOnStop) {
                                    sendOnStop = false;
                                    form.submit();
                                }
                            };
                            startedAt = Date.now();
                            recTimer.textContent = '0:00';
                            timerId = setInterval(function () {
                                recTimer.textContent = fmt(Math.floor((Date.now() - startedAt) / 1000));
                            }, 500);
                            recState.classList.remove('d-none');
                            mediaRec.start();
                        });

                        recStop.addEventListener('click', function () {
                            if (mediaRec && mediaRec.state !== 'inactive') mediaRec.stop();
                        });
                        recSend.addEventListener('click', function () {
                            if (mediaRec && mediaRec.state !== 'inactive') {
                                sendOnStop = true;
                                mediaRec.stop();
                            }
                        });
                        recCancel.addEventListener('click', function () {
                            chunks = [];
                            if (mediaRec && mediaRec.state !== 'inactive') {
                                mediaRec.onstop = null;
                                mediaRec.stop();
                            }
                            if (stream) stream.getTracks().forEach(function (t) { t.stop(); });
                            stream = null;
                            if (timerId) clearInterval(timerId); timerId = null;
                            recState.classList.add('d-none');
                        });

                        /* ─── Auto-grow textarea + Enter to send, Shift+Enter for newline ─── */
                        function autogrow() {
                            body.style.height = '40px';
                            var h = Math.min(body.scrollHeight, 140);
                            body.style.height = h + 'px';
                        }
                        body.addEventListener('input', autogrow);
                        body.addEventListener('keydown', function (ev) {
                            if (ev.key === 'Enter' && !ev.shiftKey) {
                                ev.preventDefault();
                                if (body.value.trim() || (fileIn.files && fileIn.files.length)) {
                                    form.submit();
                                }
                            }
                        });

                        /* ─── Submit guard: need body OR media ─── */
                        form.addEventListener('submit', function (ev) {
                            if (!body.value.trim() && !(fileIn.files && fileIn.files.length)) {
                                ev.preventDefault();
                                body.focus();
                            }
                        });
                    })();
                    </script>
                @else
                    <div class="alert alert-warning mb-2 small d-flex align-items-start gap-2">
                        <i class="bi bi-clock-history mt-1"></i>
                        <div class="flex-grow-1">
                            Plus de 24h depuis le dernier message du client. Meta n'autorise que l'envoi d'un
                            <strong>template approuvé</strong> pour rouvrir la conversation.
                        </div>
                    </div>
                    <button type="button" class="btn btn-success w-100" data-bs-toggle="modal" data-bs-target="#sendTemplateModal">
                        <i class="bi bi-file-earmark-text"></i> Choisir un template &amp; envoyer
                    </button>
                @endif
            </div>
        @else
            <div class="d-flex align-items-center justify-content-center flex-grow-1 text-muted">
                <div class="text-center">
                    <i class="bi bi-chat-dots fs-1"></i>
                    <p class="mt-2">Sélectionnez une conversation</p>
                </div>
            </div>
        @endif
    </div>
</div>

</div>
</div>
</div>

{{-- ─────────────────────── Modal "Nouvelle discussion" ─────────────────────── --}}
<div class="modal fade" id="newWaChatModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" method="POST" action="{{ route('admin.whatsapp.start') }}" id="waStartForm">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-whatsapp text-success"></i> Nouvelle discussion WhatsApp</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info small mb-3">
                    <i class="bi bi-info-circle"></i>
                    Un premier contact est par définition <strong>hors fenêtre 24h</strong>. Meta exige l'utilisation
                    d'un <strong>template approuvé</strong> pour entamer la conversation. Les messages libres ne
                    seront disponibles qu'une fois que le client aura répondu.
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Numéro de téléphone <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" name="phone" required
                               placeholder="+212 6 12 34 56 78" inputmode="tel">
                        <div class="form-text">Format international (ex. +212 6…).</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nom (optionnel)</label>
                        <input type="text" class="form-control" name="display_name" maxlength="120" placeholder="Jean Dupont">
                    </div>
                </div>

                @if(empty($templates))
                    <div class="alert alert-warning mb-0">
                        Aucun template approuvé n'est disponible sur votre compte Meta.
                        <a href="{{ route('admin.whatsapp.templates.create') }}">Créez-en un</a> puis attendez l'approbation
                        avant de pouvoir initier une nouvelle conversation.
                    </div>
                @else
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Template <span class="text-danger">*</span></label>
                        <select class="form-select" id="waStartTplSelect" required>
                            <option value="">— Sélectionnez un template approuvé —</option>
                            @foreach($templates as $i => $t)
                                <option value="{{ $i }}"
                                        data-name="{{ $t['name'] }}"
                                        data-language="{{ $t['language'] }}"
                                        data-category="{{ $t['category'] }}"
                                        data-varcount="{{ $t['var_count'] }}"
                                        data-body="{{ $t['body'] }}">
                                    {{ $t['name'] }} — {{ $t['category'] }} · {{ $t['language'] }}@if($t['var_count']) · {{ $t['var_count'] }} variable(s) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <input type="hidden" name="template_name" id="waStartTplName">
                    <input type="hidden" name="language"      id="waStartTplLang">
                    <input type="hidden" name="preview"       id="waStartTplPreview">

                    <div id="waStartTplVariables"></div>

                    <div id="waStartTplPreviewWrap" class="mt-3" style="display:none;">
                        <label class="form-label fw-semibold">Aperçu</label>
                        <div class="p-3 rounded" style="background:#dcf8c6;border:1px solid #cce9b5;white-space:pre-wrap;word-break:break-word;" id="waStartTplPreviewBox"></div>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                @if(!empty($templates))
                    <button class="btn btn-success" id="waStartSendBtn" type="submit" disabled>
                        <i class="bi bi-send"></i> Envoyer le template
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>

@if(!empty($templates))
<script>
    (function () {
        var sel    = document.getElementById('waStartTplSelect');
        if (!sel) return;
        var vars   = document.getElementById('waStartTplVariables');
        var prevW  = document.getElementById('waStartTplPreviewWrap');
        var prevB  = document.getElementById('waStartTplPreviewBox');
        var hName  = document.getElementById('waStartTplName');
        var hLang  = document.getElementById('waStartTplLang');
        var hPrev  = document.getElementById('waStartTplPreview');
        var btn    = document.getElementById('waStartSendBtn');

        function render() {
            var opt = sel.options[sel.selectedIndex];
            if (!opt || !opt.value) {
                vars.innerHTML = '';
                prevW.style.display = 'none';
                btn.disabled = true;
                return;
            }
            var name = opt.getAttribute('data-name');
            var lang = opt.getAttribute('data-language');
            var body = opt.getAttribute('data-body') || '';
            var n    = parseInt(opt.getAttribute('data-varcount') || '0', 10);

            hName.value = name;
            hLang.value = lang;

            var OPEN = '{' + '{';
            var CLOSE = '}' + '}';
            var html = '';
            for (var i = 1; i <= n; i++) {
                html += '<div class="mb-2">' +
                            '<label class="form-label fw-semibold small mb-1">Variable ' + OPEN + i + CLOSE + ' <span class="text-danger">*</span></label>' +
                            '<input type="text" class="form-control wa-start-var" name="variables[' + (i - 1) + ']" data-idx="' + i + '" required maxlength="1000">' +
                        '</div>';
            }
            vars.innerHTML = html;

            var inputs = vars.querySelectorAll('.wa-start-var');
            function refresh() {
                var out = body;
                var filled = inputs.length === 0;
                inputs.forEach(function (inp) {
                    var idx = inp.getAttribute('data-idx');
                    var v = (inp.value || '').trim();
                    var placeholder = OPEN + idx + CLOSE;
                    out = out.split(placeholder).join(v || placeholder);
                    if (v) filled = true;
                    else   filled = false;
                });
                if (inputs.length === 0) filled = true;
                prevB.textContent = out;
                hPrev.value = out;
                prevW.style.display = '';
                btn.disabled = !filled;
            }
            inputs.forEach(function (inp) { inp.addEventListener('input', refresh); });
            refresh();
        }
        sel.addEventListener('change', render);
    })();
</script>
@endif

{{-- ─────────────────── Modal "Envoyer un template" ─────────────────── --}}
@if($active && ! $active->canSendFreeform())
<div class="modal fade" id="sendTemplateModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" method="POST" action="{{ route('admin.whatsapp.send-template', $active) }}" id="waTemplateForm">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-file-earmark-text text-success"></i> Choisir un template approuvé</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                @if(empty($templates))
                    <div class="alert alert-warning mb-0">
                        Aucun template approuvé n'est disponible sur votre compte Meta.
                        <a href="{{ route('admin.whatsapp.templates.create') }}">Créez-en un</a> puis attendez l'approbation.
                    </div>
                @else
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Template <span class="text-danger">*</span></label>
                        <select class="form-select" id="waTplSelect" required>
                            <option value="">— Sélectionnez un template —</option>
                            @foreach($templates as $i => $t)
                                <option value="{{ $i }}"
                                        data-name="{{ $t['name'] }}"
                                        data-language="{{ $t['language'] }}"
                                        data-category="{{ $t['category'] }}"
                                        data-varcount="{{ $t['var_count'] }}"
                                        data-body="{{ $t['body'] }}">
                                    {{ $t['name'] }} — {{ $t['category'] }} · {{ $t['language'] }}@if($t['var_count']) · {{ $t['var_count'] }} variable(s) @endif
                                </option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Hidden fields filled from JS. --}}
                    <input type="hidden" name="template_name" id="waTplName">
                    <input type="hidden" name="language"      id="waTplLang">
                    <input type="hidden" name="preview"       id="waTplPreview">

                    {{-- Dynamic variables. --}}
                    <div id="waTplVariables"></div>

                    {{-- Live preview. --}}
                    <div id="waTplPreviewWrap" class="mt-3" style="display:none;">
                        <label class="form-label fw-semibold">Aperçu</label>
                        <div class="p-3 rounded" style="background:#dcf8c6;border:1px solid #cce9b5;white-space:pre-wrap;word-break:break-word;" id="waTplPreviewBox"></div>
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                @if(!empty($templates))
                    <button class="btn btn-success" id="waTplSendBtn" disabled>
                        <i class="bi bi-send"></i> Envoyer
                    </button>
                @endif
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        var sel    = document.getElementById('waTplSelect');
        if (!sel) return;
        var vars   = document.getElementById('waTplVariables');
        var prevW  = document.getElementById('waTplPreviewWrap');
        var prevB  = document.getElementById('waTplPreviewBox');
        var hName  = document.getElementById('waTplName');
        var hLang  = document.getElementById('waTplLang');
        var hPrev  = document.getElementById('waTplPreview');
        var btn    = document.getElementById('waTplSendBtn');

        function render() {
            var opt = sel.options[sel.selectedIndex];
            if (!opt || !opt.value) {
                vars.innerHTML = '';
                prevW.style.display = 'none';
                btn.disabled = true;
                return;
            }
            var name = opt.getAttribute('data-name');
            var lang = opt.getAttribute('data-language');
            var body = opt.getAttribute('data-body') || '';
            var n    = parseInt(opt.getAttribute('data-varcount') || '0', 10);

            hName.value = name;
            hLang.value = lang;

            // Build inputs for @{{1}}…@{{N}}.
            var OPEN = '{' + '{';
            var CLOSE = '}' + '}';
            var html = '';
            for (var i = 1; i <= n; i++) {
                html += '<div class="mb-2">' +
                            '<label class="form-label fw-semibold small mb-1">Variable ' + OPEN + i + CLOSE + ' <span class="text-danger">*</span></label>' +
                            '<input type="text" class="form-control wa-var" name="variables[' + (i - 1) + ']" data-idx="' + i + '" required maxlength="1000">' +
                        '</div>';
            }
            vars.innerHTML = html;

            // Re-render preview as the user types.
            var inputs = vars.querySelectorAll('.wa-var');
            function refresh() {
                var out = body;
                var filled = inputs.length === 0;
                inputs.forEach(function (inp) {
                    var idx = inp.getAttribute('data-idx');
                    var v = (inp.value || '').trim();
                    var placeholder = OPEN + idx + CLOSE;
                    out = out.split(placeholder).join(v || placeholder);
                    if (v) filled = true;
                    else   filled = false;
                });
                if (inputs.length === 0) filled = true;
                prevB.textContent = out;
                hPrev.value = out;
                prevW.style.display = '';
                btn.disabled = !filled;
            }
            inputs.forEach(function (inp) { inp.addEventListener('input', refresh); });
            refresh();
        }
        sel.addEventListener('change', render);
    })();
</script>
@endif

<script>
    // Auto-scroll au bas du thread.
    (function () {
        var t = document.getElementById('wa-thread');
        if (t) t.scrollTop = t.scrollHeight;
    })();
    // Auto-refresh toutes les 20s si une conversation est ouverte.
    @if($active)
        setTimeout(function () { window.location.reload(); }, 20000);
    @endif
</script>
@endsection
