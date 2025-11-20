<?php
// templates/element/confirm_modal.php
?>
<div id="appConfirmModal" class="modal-overlay confirm-skin" style="display:none;">
    <div class="modal-content confirm-card" role="dialog" aria-modal="true"
         aria-labelledby="confirmTitle" aria-describedby="appConfirmText">

        <div class="confirm-hero">
            <img src="<?= $this->Url->image('icons/delete-bin.png') ?>" alt="" class="confirm-icon">
        </div>

        <h3 id="confirmTitle" class="confirm-title"><?= __('Delete Note?') ?></h3>
        <p id="appConfirmText" class="confirm-sub">
            <?= __('Your note will be permanently deleted and cannot be recovered.') ?>
        </p>

        <div class="confirm-actions">
            <!-- add id -->
            <button type="button"
                    class="btn pill btn-outline"
                    id="appConfirmCancel"
                    data-close-modal="appConfirmModal">
                <?= __('Cancel') ?>
            </button>

            <button type="button"
                    class="btn pill btn-danger"
                    id="appConfirmOk">
                <?= __('Confirm') ?>
            </button>


        </div>
    </div>
</div>

<style>

    :root{
        --btn-brown-bg:    #6b5535;
        --btn-brown-text:  #ffffff;
        --btn-brown-ol:    #6b5535;
        --btn-brown-ol-bg: #f4efe7;
        --btn-radius-pill: 9999px;
    }
    /* Soft pink vignette */
    .modal-overlay.confirm-skin{
        position:fixed; inset:0; display:flex; align-items:center; justify-content:center;
        background: radial-gradient(120% 120% at 50% 0%, rgba(239,68,68,0.08), rgba(239,68,68,0.04) 40%, rgba(239,68,68,0.02) 70%, rgba(0,0,0,0.06) 100%);
        z-index:1100;
    }
    .modal-content.confirm-card{
        width:min(560px, 94vw);
        background:#fff;
        border-radius:24px;
        border:1px solid #ffe2e2;
        box-shadow:0 14px 40px rgba(0,0,0,.12);
        padding:38px 32px 26px;
        position:relative;
    }
    .modal-close{
        position:absolute; top:12px; right:14px;
        border:0; background:transparent; font-size:22px; line-height:1;
        color:#a1a1aa; cursor:pointer;
    }
    .confirm-hero{display:flex; justify-content:center; margin-top:4px; margin-bottom:12px;}
    .confirm-icon{width:96px; height:auto; display:block;}
    .confirm-title{ margin:4px 0 6px; text-align:center; font-size:22px; font-weight:700; color:#1f2937; }
    .confirm-sub{ margin:0 auto; max-width:40ch; text-align:center; color:#6b7280; font-size:15px; line-height:1.5; }
    .confirm-actions{ display:flex; gap:16px; justify-content:center; margin-top:24px; } /* centered row */
    .pill{ border-radius: var(--btn-radius-pill); }
    /* --- Confirm modal buttons --- */
    .confirm-skin .confirm-actions .btn {
        display: inline-flex !important;
        width: auto !important;
        min-width: 110px;
        padding: 10px 26px;
        font-size: 14px;
        font-weight: 600;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        border-radius: var(--btn-radius-pill);
        /* NEW: kill the rf-btn fixed height/border */
        height: auto !important;
        border-width: 1px !important;
        box-sizing: border-box;
    }


    /* Cancel – white pill with light border */
    .confirm-skin .btn-outline{
        background: #ffffff;
        color: #4b5563;
        border: 1px solid #e5e7eb;
    }

    /* Confirm – brown pill */
    .confirm-skin .btn-danger{
        background: var(--btn-brown-bg);
        color: var(--btn-brown-text);
        border: 1px solid var(--btn-brown-ol);
    }

    .confirm-skin .btn-danger:hover{
        filter: brightness(0.95);
    }

</style>
