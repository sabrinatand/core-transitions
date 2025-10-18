<div id="appConfirmModal" class="modal-overlay confirm-skin" style="display:none;">
    <div class="modal-content confirm-card" role="dialog" aria-modal="true"
         aria-labelledby="confirmTitle" aria-describedby="appConfirmText">
        <button type="button" class="modal-close" data-close-modal="appConfirmModal" aria-label="<?= __('Close') ?>">×</button>

        <div class="confirm-hero">
            <img src="<?= $this->Url->image('icons/delete-bin.png') ?>" alt="" class="confirm-icon">
        </div>

        <h3 id="confirmTitle" class="confirm-title"><?= __('Delete Note?') ?></h3>

        <!-- Keep this ID – your JS can still set different messages -->
        <p id="appConfirmText" class="confirm-sub">
            <?= __('Your note will be permanently deleted and cannot be recovered.') ?>
        </p>

        <div class="confirm-actions">
            <button type="button" class="btn pill btn-outline" data-close-modal="appConfirmModal">
                <?= __('Cancel') ?>
            </button>
            <button type="button" class="btn pill btn-danger" id="appConfirmOk">
                <?= __('Delete') ?>
            </button>
        </div>
    </div>
</div>



<style>
    /* Soft pink vignette like the mock */
    .modal-overlay.confirm-skin{
        position:fixed; inset:0; display:flex; align-items:center; justify-content:center;
        background: radial-gradient(120% 120% at 50% 0%, rgba(239,68,68,0.08), rgba(239,68,68,0.04) 40%, rgba(239,68,68,0.02) 70%, rgba(0,0,0,0.06) 100%);
        z-index:1100;
    }

    /* Card */
    .modal-content.confirm-card{
        width:min(560px, 94vw);
        background:#fff;
        border-radius:24px;
        border:1px solid #ffe2e2;
        box-shadow:0 14px 40px rgba(0,0,0,.12);
        padding:38px 32px 26px;
        position:relative;
    }

    /* Close (subtle) */
    .modal-close{
        position:absolute; top:12px; right:14px;
        border:0; background:transparent; font-size:22px; line-height:1;
        color:#a1a1aa; cursor:pointer;
    }

    /* Icon + title + subtext */
    .confirm-hero{display:flex; justify-content:center; margin-top:4px; margin-bottom:12px;}
    .confirm-icon{width:96px; height:auto; display:block;}

    .confirm-title{
        margin:4px 0 6px; text-align:center;
        font-size:22px; font-weight:700; color:#1f2937;
    }
    .confirm-sub{
        margin:0 auto; max-width:40ch; text-align:center;
        color:#6b7280; font-size:15px; line-height:1.5;
    }

    /* Buttons (pill style) */
    .confirm-actions{
        display:flex;
        gap:16px;
        justify-content:center;
        margin-top:24px;
    }

    .btn{font-weight:600; border:2px solid transparent; padding:12px 22px; cursor:pointer;}
    .pill{border-radius:14px;}

    .btn-outline{
        background:#fff; color:#ef4444; border-color:#fca5a5;
    }
    .btn-outline:hover{background:#fff7f7;}

    .btn-danger{
        background:#ef4444; color:#fff; border-color:#ef4444;
    }
    .btn-danger:hover{filter:brightness(0.96);}
    .btn:focus{outline:2px solid rgba(239,68,68,.35); outline-offset:2px;}

</style>
<script>
    // Open with per-action content, then show (your existing show/hide code can stay)
    function openConfirmModal({
                                  title = '<?= __('Please confirm') ?>',
                                  message = '',
                                  okLabel = '<?= __('OK') ?>',
                                  icon = '<?= $this->Url->image('delete-bin.png') ?>',
                                  okClass = 'btn-danger' // or 'btn-primary' etc.
                              } = {}) {
        const modal   = document.getElementById('appConfirmModal');
        modal.querySelector('#confirmTitle').textContent = title;
        modal.querySelector('#appConfirmText').textContent = message;
        modal.querySelector('.confirm-icon').src = icon;

        const okBtn = document.getElementById('appConfirmOk');
        okBtn.textContent = okLabel;
        okBtn.className = 'btn ' + okClass;

        modal.style.display = 'flex';
    }

    // Close handlers (reuse your own if already present)
    document.addEventListener('click', (e) => {
        const target = e.target.closest('[data-close-modal="appConfirmModal"]');
        if (target) document.getElementById('appConfirmModal').style.display = 'none';
    });
</script>
