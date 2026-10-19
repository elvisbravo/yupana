<?= $this->extend('layouts/main') ?>

<?= $this->section('styles') ?>
<style>
    .wa-app {
        --wa-bg: #ffffff;
        --wa-bar: #f0f2f5;
        --wa-line: #e9edef;
        --wa-wall: #efeae2;
        --wa-wall-dot: rgba(120, 110, 90, .10);
        --wa-in: #ffffff;
        --wa-out: #d9fdd3;
        --wa-text: #111b21;
        --wa-sub: #667781;
        --wa-green: #00a884;
        --wa-sel: #f0f2f5;
        --wa-pill: #f0f2f5;
        --wa-chip-on-bg: #d9fdd3;
        --wa-chip-on: #00644d;
        --wa-day: #ffffffd9;
        --wa-author: #0b6aa8;
        --wa-alert-bg: #fff7e0;
        --wa-alert: #7a5b00;
        height: calc(100vh - 100px);
        min-height: 520px;
        display: flex;
        flex-direction: column;
        border: 1px solid var(--wa-line);
        border-radius: 12px;
        overflow: hidden;
        background: var(--wa-bg);
        color: var(--wa-text);
    }

    [data-bs-theme="dark"] .wa-app {
        --wa-bg: #111b21;
        --wa-bar: #202c33;
        --wa-line: #222d34;
        --wa-wall: #0b141a;
        --wa-wall-dot: rgba(255, 255, 255, .035);
        --wa-in: #202c33;
        --wa-out: #005c4b;
        --wa-text: #e9edef;
        --wa-sub: #8696a0;
        --wa-sel: #2a3942;
        --wa-pill: #202c33;
        --wa-chip-on-bg: #103529;
        --wa-chip-on: #25d366;
        --wa-day: #182229d9;
        --wa-author: #53bdeb;
        --wa-alert-bg: #3a2f00;
        --wa-alert: #f0d98a;
    }

    .wa-alert {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 14px;
        font-size: 12.5px;
        background: var(--wa-alert-bg);
        color: var(--wa-alert);
        flex-shrink: 0;
    }

    .wa-alert.d-none { display: none !important; }

    .wa-body { display: flex; flex: 1; min-height: 0; }

    .chat-sidebar {
        width: 380px;
        min-width: 320px;
        border-right: 1px solid var(--wa-line);
        background: var(--wa-bg);
    }

    .wa-bar {
        background: var(--wa-bar);
        height: 56px;
        min-height: 56px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 0 14px;
    }

    .wa-title { font-size: 16px; font-weight: 600; }

    .wa-icons { margin-left: auto; display: flex; align-items: center; gap: 4px; }

    .wa-icon-btn {
        width: 36px;
        height: 36px;
        border: 0;
        background: transparent;
        color: var(--wa-sub);
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
    }

    .wa-icon-btn:hover:not(:disabled) { background: rgba(127, 127, 127, .15); }
    .wa-icon-btn.is-closed { color: var(--wa-green); }

    .wa-av {
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-weight: 600;
        flex-shrink: 0;
        width: 40px;
        height: 40px;
        font-size: 14px;
        background: #6b7c93;
    }

    .wa-av.lg { width: 49px; height: 49px; font-size: 16px; }

    .wa-search {
        margin: 8px 12px 4px;
        background: var(--wa-pill);
        border-radius: 8px;
        height: 36px;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 0 12px;
        color: var(--wa-sub);
    }

    .wa-search input {
        flex: 1;
        border: 0;
        outline: 0;
        background: transparent;
        color: var(--wa-text);
        font-size: 14px;
        min-width: 0;
    }

    .wa-chips { display: flex; gap: 6px; padding: 6px 12px 8px; margin: 0; list-style: none; }

    .wa-chips a {
        display: block;
        font-size: 13px;
        padding: 4px 12px;
        border-radius: 16px;
        background: var(--wa-pill);
        color: var(--wa-sub);
        text-decoration: none;
    }

    .wa-chips a.active { background: var(--wa-chip-on-bg); color: var(--wa-chip-on); font-weight: 500; }

    .wa-list { flex: 1; min-height: 0; }

    .wa-row {
        display: flex;
        gap: 12px;
        padding: 10px 14px;
        border-bottom: 1px solid var(--wa-line);
        cursor: pointer;
        color: var(--wa-text);
        text-decoration: none;
    }

    .wa-row:hover { background: var(--wa-sel); color: var(--wa-text); }
    .wa-row.active { background: var(--wa-sel); }
    .wa-row-main { min-width: 0; flex: 1; display: flex; flex-direction: column; justify-content: center; }
    .wa-row-l1, .wa-row-l2 { display: flex; justify-content: space-between; align-items: center; gap: 8px; }
    .wa-name { font-weight: 500; font-size: 15px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .wa-time { font-size: 12px; color: var(--wa-sub); flex-shrink: 0; }
    .wa-time.wa-unread { color: var(--wa-green); font-weight: 500; }
    .wa-preview { font-size: 13.5px; color: var(--wa-sub); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .wa-agent { font-size: 11px; color: var(--wa-sub); opacity: .85; margin-top: 1px; }

    .wa-badge {
        background: var(--wa-green);
        color: #fff;
        font-size: 12px;
        font-weight: 500;
        min-width: 20px;
        height: 20px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0 6px;
        flex-shrink: 0;
    }

    .wa-note { text-align: center; color: var(--wa-sub); font-size: 13px; padding: 28px 16px; }

    .chat-main { background: var(--wa-wall); min-width: 0; }

    .wa-head .wa-sub { font-size: 12.5px; color: var(--wa-sub); }

    .wa-head .wa-av:empty { visibility: hidden; }

    .chat-back-btn { display: none !important; }

    .wa-wall {
        flex: 1;
        min-height: 0;
        background-color: var(--wa-wall);
        background-image: radial-gradient(var(--wa-wall-dot) 1px, transparent 1px);
        background-size: 16px 16px;
    }

    .wa-msgs { display: flex; flex-direction: column; gap: 2px; padding: 14px 7% 16px; }

    .wa-empty {
        min-height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        color: var(--wa-sub);
        padding: 24px;
        gap: 6px;
    }

    .wa-empty .wa-empty-title { font-size: 24px; font-weight: 300; color: var(--wa-text); }

    .wa-day { align-self: center; margin: 8px 0 6px; }

    .wa-day span {
        display: inline-block;
        background: var(--wa-day);
        color: var(--wa-sub);
        font-size: 12px;
        padding: 4px 12px;
        border-radius: 8px;
        box-shadow: 0 1px .5px rgba(11, 20, 26, .13);
    }

    .wa-msg { display: flex; }
    .wa-msg.out { justify-content: flex-end; }
    .wa-msg.in { justify-content: flex-start; }

    .wa-bubble {
        max-width: min(72%, 560px);
        padding: 6px 9px 4px 9px;
        border-radius: 8px;
        box-shadow: 0 1px .5px rgba(11, 20, 26, .13);
        word-break: break-word;
        line-height: 1.4;
        font-size: 14.2px;
    }

    .wa-msg.in .wa-bubble { background: var(--wa-in); border-top-left-radius: 0; }
    .wa-msg.out .wa-bubble { background: var(--wa-out); border-top-right-radius: 0; }
    .wa-bubble .wa-autor { font-size: 12.5px; font-weight: 600; color: var(--wa-author); margin-bottom: 1px; }

    .wa-meta {
        float: right;
        margin: 6px 0 0 12px;
        font-size: 11px;
        color: var(--wa-sub);
        display: inline-flex;
        align-items: center;
        gap: 3px;
        line-height: 1;
    }

    .wa-bubble.sticker { background: transparent !important; box-shadow: none; padding: 0; }
    .wa-bubble.sticker .wa-meta { float: none; display: flex; justify-content: flex-end; }

    .chat-sticker { width: 150px; max-width: 150px; max-height: 150px; object-fit: contain; display: block; }
    .chat-media-img { max-width: 280px; max-height: 280px; border-radius: 6px; display: block; }

    .wa-file {
        display: flex;
        align-items: center;
        gap: 8px;
        background: rgba(127, 127, 127, .12);
        border-radius: 6px;
        padding: 8px 10px;
        margin-bottom: 3px;
        color: var(--wa-text);
        text-decoration: none;
    }

    .wa-tray {
        background: var(--wa-bar);
        padding: 10px 14px 4px;
        border-top: 1px solid var(--wa-line);
    }

    .wa-composer {
        background: var(--wa-bar);
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 8px 14px;
        flex-shrink: 0;
    }

    .wa-composer input[type="text"] {
        flex: 1;
        border: 0;
        outline: 0;
        background: var(--wa-bg);
        color: var(--wa-text);
        border-radius: 8px;
        height: 40px;
        padding: 0 14px;
        font-size: 15px;
        min-width: 0;
    }

    .wa-composer input[type="text"]:disabled { opacity: .6; }

    .wa-send {
        width: 40px;
        height: 40px;
        border: 0;
        border-radius: 50%;
        background: var(--wa-green);
        color: #fff;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        padding: 0;
    }

    .wa-send:disabled { opacity: .45; }

    .chat-drop-zone {
        position: absolute;
        inset: 0;
        z-index: 20;
        display: flex;
        align-items: center;
        justify-content: center;
        background: rgba(0, 168, 132, .10);
        border: 2px dashed var(--wa-green);
        color: var(--wa-green);
        pointer-events: none;
    }

    .chat-drop-zone.d-none { display: none !important; }

    .chat-adjunto { position: relative; width: 72px; }

    .chat-adjunto-thumb {
        width: 72px;
        height: 72px;
        border-radius: .5rem;
        object-fit: cover;
        display: flex;
        align-items: center;
        justify-content: center;
        background: var(--wa-bg);
    }

    .chat-adjunto-quitar {
        position: absolute;
        top: -6px;
        right: -6px;
        width: 20px;
        height: 20px;
        padding: 0;
        line-height: 1;
        border-radius: 50%;
    }

    @media (max-width: 767.98px) {
        .wa-app { height: calc(100vh - 90px); border-radius: 0; }
        .chat-sidebar { width: 100%; min-width: 0; }
        .chat-sidebar.chat-hide-mobile,
        .chat-main.chat-hide-mobile { display: none !important; }
        .chat-back-btn { display: inline-flex !important; }
        .wa-msgs { padding-left: 12px; padding-right: 12px; }
        .wa-bubble { max-width: 85%; }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<div class="wa-app">

    <div class="wa-alert d-none" id="chatInstanciaAlert" role="alert">
        <i data-lucide="wifi-off" style="width:15px;height:15px;"></i>
        <span id="chatInstanciaAlertText">WhatsApp local desconectado: los mensajes quedarán en cola hasta que se reconecte.</span>
    </div>

    <div class="wa-body">

        <!-- Lista de chats -->
        <div class="chat-sidebar d-flex flex-column" id="chatSidebar">
            <div class="wa-bar">
                <span class="wa-av" style="width:34px;height:34px;font-size:12px;"><?= esc(mb_strtoupper(mb_substr((string) session('nombres'), 0, 1) . mb_substr((string) session('apellidos'), 0, 1)) ?: 'U') ?></span>
                <span class="wa-title">Chats</span>
                <div class="wa-icons">
                    <button class="wa-icon-btn" type="button" id="chatNuevoBtn" title="Nuevo chat">
                        <i data-lucide="message-square-plus" style="width:20px;height:20px;"></i>
                    </button>
                </div>
            </div>
            <div class="wa-search">
                <i data-lucide="search" style="width:16px;height:16px;"></i>
                <input type="text" id="chatSearch" placeholder="Buscar o iniciar un chat" autocomplete="off">
            </div>
            <ul class="wa-chips" id="chatFilter">
                <li><a href="javascript:void(0);" class="active" data-filtro="todos">Todos</a></li>
                <li><a href="javascript:void(0);" data-filtro="mios">Míos</a></li>
                <li><a href="javascript:void(0);" data-filtro="sin_asignar">Sin asignar</a></li>
            </ul>
            <div class="wa-list" data-simplebar>
                <div id="chatContactList">
                    <div class="wa-note">Cargando chats...</div>
                </div>
            </div>
        </div>

        <!-- Conversación -->
        <div class="chat-main d-flex flex-column flex-grow-1 chat-hide-mobile position-relative" id="chatMain">
            <div class="chat-drop-zone d-none" id="chatDropZone">
                <div class="text-center">
                    <i data-lucide="upload" style="width:40px;height:40px;"></i>
                    <div class="fw-semibold mt-2">Suelta los archivos para adjuntarlos</div>
                </div>
            </div>

            <div class="wa-bar wa-head">
                <button class="wa-icon-btn chat-back-btn" id="chatBackBtn" type="button" title="Volver">
                    <i data-lucide="arrow-left" style="width:20px;height:20px;"></i>
                </button>
                <span class="wa-av" id="chatHeaderAvatar"></span>
                <div class="flex-grow-1 overflow-hidden">
                    <div class="fw-semibold text-truncate" id="chatHeaderName">&nbsp;</div>
                    <div class="wa-sub text-truncate" id="chatHeaderStatus">&nbsp;</div>
                </div>
                <div class="wa-icons d-none" id="chatHeaderActions">
                    <button class="wa-icon-btn" type="button" id="chatLecturasBtn" title="Visto por">
                        <i data-lucide="eye" style="width:19px;height:19px;"></i>
                    </button>
                    <?php if ($esSupervisor): ?>
                        <div class="dropdown">
                            <button class="wa-icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Asignar a">
                                <i data-lucide="arrow-left-right" style="width:19px;height:19px;"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end" id="chatTransferMenu" style="max-height:320px;overflow-y:auto;">
                                <li><h6 class="dropdown-header">Asignar chat a</h6></li>
                                <li><button type="button" class="dropdown-item" data-agente="">Sin asignar</button></li>
                                <?php foreach ($agentes as $a): ?>
                                    <li><button type="button" class="dropdown-item" data-agente="<?= (int) $a->id ?>"><?= esc($a->nombre) ?></button></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    <button class="wa-icon-btn" type="button" id="chatCerrarBtn" title="Cerrar chat">
                        <i data-lucide="check-circle" style="width:19px;height:19px;"></i>
                    </button>
                </div>
            </div>

            <div class="chat-messages-body wa-wall" data-simplebar>
                <div class="wa-empty" id="chatMessages">
                    <i data-lucide="message-circle" style="width:56px;height:56px;opacity:.45;"></i>
                    <div class="wa-empty-title">Chat WhatsApp</div>
                    <span class="fs-sm">Selecciona un chat para ver la conversación</span>
                </div>
            </div>

            <div class="wa-tray d-none" id="chatAdjuntos">
                <div class="d-flex flex-wrap gap-2" id="chatAdjuntosLista"></div>
                <div class="form-check form-check-sm mt-1 mb-0">
                    <input class="form-check-input" type="checkbox" id="chatComoDocumento">
                    <label class="form-check-label fs-xs" for="chatComoDocumento" style="color:var(--wa-sub);">Enviar como documento (sin compresión)</label>
                </div>
            </div>

            <div class="wa-composer">
                <button class="wa-icon-btn" type="button" id="chatAdjuntarBtn" title="Adjuntar archivos" disabled>
                    <i data-lucide="paperclip" style="width:21px;height:21px;"></i>
                </button>
                <input type="file" id="chatArchivoInput" multiple hidden>
                <input type="text" id="chatMessageInput" placeholder="Escribe un mensaje" maxlength="4096" disabled>
                <button class="wa-send" type="button" id="chatSendBtn" title="Enviar" disabled>
                    <i data-lucide="send" style="width:18px;height:18px;"></i>
                </button>
            </div>
        </div>

    </div>
</div>

<!-- Modal: nuevo chat -->
<div class="modal fade" id="chatNuevoModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Nuevo chat</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 position-relative">
                    <label class="form-label" for="chatNuevoCliente">Buscar cliente <span class="text-muted fs-xs">(opcional)</span></label>
                    <input type="text" class="form-control" id="chatNuevoCliente" placeholder="RUC o razón social" autocomplete="off">
                    <div class="list-group position-absolute w-100 shadow-sm d-none" id="chatNuevoClientes" style="z-index:10;max-height:220px;overflow-y:auto;"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="chatNuevoNumero">Número de WhatsApp</label>
                    <div class="input-group">
                        <span class="input-group-text">+</span>
                        <input type="tel" class="form-control" id="chatNuevoNumero" placeholder="51 987 654 321" maxlength="20" autocomplete="off">
                    </div>
                    <div class="form-text">Si escribes 9 dígitos se agrega el código de Perú (51).</div>
                </div>
                <div class="mb-0">
                    <label class="form-label" for="chatNuevoMensaje">Mensaje</label>
                    <textarea class="form-control" id="chatNuevoMensaje" rows="3" maxlength="4096" placeholder="Escribe el primer mensaje"></textarea>
                </div>
                <div class="alert alert-danger py-2 mt-3 mb-0 d-none" id="chatNuevoError"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary" id="chatNuevoEnviar">
                    <i data-lucide="send" class="me-1" style="width:16px;height:16px;"></i>Enviar
                </button>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="chatConfigData"><?= json_encode([
    'baseUrl'      => rtrim(base_url(), '/'),
    'usuarioId'    => $usuarioId,
    'esSupervisor' => $esSupervisor,
]) ?></script>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
    <script src="<?= base_url() ?>js/chat_web_whatsapp.js?v=2.0"></script>
<?= $this->endSection() ?>
