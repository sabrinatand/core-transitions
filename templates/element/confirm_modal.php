// File: templates/element/confirm_modal.php
<div id="appConfirmModal" class="modal-overlay" style="display:none;">
  <div class="modal-content modal-sm">
    <header class="modal-header">
      <h3 style="margin:0;"><?= __('Please confirm') ?></h3>
<button type="button" class="modal-close" data-close-modal="appConfirmModal">×</button>
</header>
<div class="modal-body">
    <p id="appConfirmText" style="margin:0;"></p>
</div>
<footer class="modal-footer" style="display:flex;gap:10px;justify-content:flex-end;">
    <button type="button" class="btn rf-btn" data-close-modal="appConfirmModal"><?= __('Cancel') ?></button>
    <button type="button" class="btn rf-btn primary" id="appConfirmOk"><?= __('OK') ?></button>
</footer>
</div>
</div>

<style>
    /* minimal; reuse your styles if present */
    .modal-overlay{position:fixed;inset:0;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,.35);z-index:1100;}
    .modal-content{background:#fff;border-radius:12px;box-shadow:0 10px 30px rgba(0,0,0,.15);padding:16px;width:min(420px,92vw);}
    .modal-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;}
    .modal-close{background:transparent;border:0;font-size:20px;line-height:1;cursor:pointer;}
    .modal-footer{margin-top:12px;}
</style>
