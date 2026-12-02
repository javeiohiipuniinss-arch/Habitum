<?php
/**
 * Shared Document Footer & System Notification Overlay
 * Optional:
 *   $isAppPage (bool)
 *   $pageScripts (array of relative JS paths)
 */

$isAppPage = $isAppPage ?? false;
$pageScripts = $pageScripts ?? [];
?>
<?php if ($isAppPage): ?>
</main>
</div>
<?php endif; ?>

<div id="system-toast-container" class="system-toast-container" aria-live="polite"></div>

<div id="system-modal" class="system-modal" hidden role="dialog" aria-modal="true" aria-labelledby="system-modal-title">
    <div class="system-modal-backdrop" data-close-modal></div>
    <div class="system-modal-card glass-panel">
        <div class="system-modal-badge">SYSTEM NOTIFICATION</div>
        <h2 id="system-modal-title" class="system-modal-title">ALERT</h2>
        <div id="system-modal-body" class="system-modal-body"></div>
        <div class="system-modal-actions">
            <button type="button" class="btn btn-primary" data-close-modal>Acknowledge</button>
        </div>
    </div>
</div>

<script src="assets/js/main.js"></script>
<?php foreach ($pageScripts as $script): ?>
    <script src="<?= e($script) ?>"></script>
<?php endforeach; ?>
</body>
</html>
