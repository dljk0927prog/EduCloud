<?php
if (defined('SETTINGS_MODAL_INCLUDED')) {
    return;
}
define('SETTINGS_MODAL_INCLUDED', true);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    return;
}

if (!isset($conn)) {
    include_once 'db.php';
}
if (!class_exists('Language')) {
    include_once 'languages.php';
}

$settings_modal_theme = 'light';
$theme_res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($theme_res && ($theme_row = $theme_res->fetch_assoc())) {
    $settings_modal_theme = $theme_row['setting_value'];
}

$settings_modal_lang = Language::getCurrentLang();
$settings_modal_is_admin = ($_SESSION['user']['role'] ?? '') === 'admin';
$settings_modal_bg = '';

if ($settings_modal_is_admin) {
    $bg_res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'background_image'");
    if ($bg_res && ($bg_row = $bg_res->fetch_assoc())) {
        $settings_modal_bg = $bg_row['setting_value'];
    }
}

$settings_modal_langs = Language::getAvailableLanguages();
?>

<style>
#settingsModal.settings-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(10px);
    z-index: 10050;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

#settingsModal.settings-modal-overlay.show {
    display: flex;
}

#settingsModal .settings-modal-panel {
    background: var(--card-bg, #fff);
    border-radius: 18px;
    width: 100%;
    max-width: 520px;
    max-height: 90vh;
    overflow-y: auto;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
    border: 2px solid var(--border-color, #e0e0e0);
}

#settingsModal .settings-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 24px;
    border-bottom: 2px solid var(--border-color, #e0e0e0);
}

#settingsModal .settings-modal-title {
    margin: 0;
    font-size: 1.25rem;
    color: var(--text-primary, #333);
}

#settingsModal .settings-modal-close {
    background: none;
    border: none;
    font-size: 28px;
    line-height: 1;
    cursor: pointer;
    color: var(--text-secondary, #666);
}

#settingsModal .settings-content {
    padding: 20px 24px;
}

#settingsModal .setting-section {
    margin-bottom: 28px;
    padding-bottom: 20px;
    border-bottom: 2px solid var(--border-color, #e0e0e0);
}

#settingsModal .setting-section:last-child {
    margin-bottom: 0;
    padding-bottom: 0;
    border-bottom: none;
}

#settingsModal .setting-title {
    margin: 0 0 16px;
    font-size: 1.05rem;
    color: var(--text-primary, #333);
}

#settingsModal .setting-options {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

#settingsModal .setting-option {
    display: flex;
    align-items: center;
    cursor: pointer;
    padding: 14px 16px;
    border: 2px solid var(--border-color, #e0e0e0);
    border-radius: 12px;
    background: var(--card-bg, #fff);
    transition: all 0.2s ease;
}

#settingsModal .setting-option:hover {
    border-color: var(--accent-color, #4e9af1);
    transform: translateY(-1px);
}

#settingsModal .setting-option input[type="radio"] {
    margin-right: 14px;
    accent-color: var(--accent-color, #4e9af1);
}

#settingsModal .option-text {
    font-size: 15px;
    color: var(--text-primary, #333);
}

#settingsModal .bg-form input[type="file"],
#settingsModal .bg-form input[type="text"] {
    width: 100%;
    padding: 10px 12px;
    margin: 8px 0;
    border: 1px solid var(--border-color, #e0e0e0);
    border-radius: 8px;
    background: var(--input-bg, #fff);
    color: var(--text-primary, #333);
    box-sizing: border-box;
}

#settingsModal .bg-form-or {
    text-align: center;
    margin: 8px 0;
    color: var(--text-secondary, #666);
    font-size: 14px;
}

#settingsModal .bg-preview {
    margin-top: 12px;
}

#settingsModal .bg-preview img {
    max-width: 100%;
    border-radius: 10px;
    border: 1px solid var(--border-color, #e0e0e0);
}

#settingsModal .settings-modal-footer {
    padding: 0 24px 20px;
}

#settingsModal .settings-close-btn {
    width: 100%;
    padding: 12px;
    border: none;
    border-radius: 10px;
    background: linear-gradient(135deg, #667eea, #764ba2);
    color: #fff;
    font-weight: 600;
    cursor: pointer;
}

.settings-toast {
    position: fixed;
    top: 20px;
    right: 20px;
    background: var(--card-bg, #fff);
    border: 2px solid var(--border-color, #e0e0e0);
    border-radius: 12px;
    padding: 14px 18px;
    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.15);
    z-index: 10060;
    transform: translateX(120%);
    transition: transform 0.3s ease;
    max-width: 320px;
}

.settings-toast.show {
    transform: translateX(0);
}

.settings-toast.success { border-color: #4caf50; }
.settings-toast.error { border-color: #f44336; }
</style>

<div id="settingsModal" class="settings-modal-overlay" aria-hidden="true">
    <div class="settings-modal-panel" onclick="event.stopPropagation()">
        <div class="settings-modal-header">
            <h3 class="settings-modal-title">⚙️ <?php echo Language::get('settings'); ?></h3>
            <button type="button" class="settings-modal-close" onclick="closeSettingsModal()" aria-label="<?php echo Language::get('close'); ?>">&times;</button>
        </div>

        <div class="settings-content">
            <div class="setting-section">
                <h4 class="setting-title">🎨 <?php echo Language::get('theme_settings'); ?></h4>
                <div class="setting-options">
                    <label class="setting-option">
                        <input type="radio" name="settings_modal_theme" value="light" <?php echo $settings_modal_theme === 'light' ? 'checked' : ''; ?> onchange="SettingsModal.setTheme('light')">
                        <span class="option-text">☀️ <?php echo Language::get('light_theme'); ?></span>
                    </label>
                    <label class="setting-option">
                        <input type="radio" name="settings_modal_theme" value="dark" <?php echo $settings_modal_theme === 'dark' ? 'checked' : ''; ?> onchange="SettingsModal.setTheme('dark')">
                        <span class="option-text">🌙 <?php echo Language::get('dark_theme'); ?></span>
                    </label>
                </div>
            </div>

            <div class="setting-section">
                <h4 class="setting-title">🌐 <?php echo Language::get('language_settings'); ?></h4>
                <div class="setting-options">
                    <?php foreach ($settings_modal_langs as $lang_code): ?>
                    <label class="setting-option">
                        <input type="radio" name="settings_modal_language" value="<?php echo htmlspecialchars($lang_code); ?>" <?php echo $settings_modal_lang === $lang_code ? 'checked' : ''; ?> onchange="SettingsModal.setLanguage('<?php echo htmlspecialchars($lang_code); ?>')">
                        <span class="option-text"><?php echo $lang_code === 'zh' ? '🇨🇳' : '🇺🇸'; ?> <?php echo htmlspecialchars(Language::getLanguageName($lang_code)); ?></span>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ($settings_modal_is_admin): ?>
            <div class="setting-section">
                <h4 class="setting-title">🖼️ <?php echo Language::get('background_settings'); ?></h4>
                <form class="bg-form" id="settingsBgForm" onsubmit="return SettingsModal.saveBackground(event)">
                    <label><?php echo Language::get('upload_image'); ?></label>
                    <input type="file" name="bg_image" accept="image/*">
                    <div class="bg-form-or"><?php echo Language::get('or'); ?></div>
                    <label><?php echo Language::get('image_url'); ?></label>
                    <input type="text" name="image_url" placeholder="https://..." value="<?php echo htmlspecialchars($settings_modal_bg); ?>">
                    <button type="submit" class="settings-close-btn" style="margin-top:12px;"><?php echo Language::get('save_settings'); ?></button>
                </form>
                <?php if (!empty($settings_modal_bg)): ?>
                <div class="bg-preview" id="settingsBgPreview">
                    <img src="<?php echo htmlspecialchars($settings_modal_bg); ?>" alt="<?php echo Language::get('current_background'); ?>">
                </div>
                <?php else: ?>
                <div class="bg-preview" id="settingsBgPreview" style="display:none;"></div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <div class="settings-modal-footer">
            <button type="button" class="settings-close-btn" onclick="closeSettingsModal()"><?php echo Language::get('close'); ?></button>
        </div>
    </div>
</div>

<script>
window.SettingsModal = window.SettingsModal || {
    toast(message, type) {
        const toast = document.createElement('div');
        toast.className = 'settings-toast ' + (type || 'success');
        toast.textContent = message;
        document.body.appendChild(toast);
        requestAnimationFrame(() => toast.classList.add('show'));
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }, 2800);
    },

    async setTheme(theme) {
        try {
            const response = await fetch('save_theme.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ theme })
            });
            if (!response.ok) throw new Error('failed');
            document.documentElement.setAttribute('data-theme', theme);
            document.body.setAttribute('data-theme', theme);
            localStorage.setItem('theme', theme);
            this.toast('<?php echo addslashes(Language::get('theme_changed_successfully')); ?>', 'success');
        } catch (e) {
            this.toast('<?php echo addslashes(Language::get('invalid_theme_selection')); ?>', 'error');
        }
    },

    async setLanguage(lang) {
        try {
            const response = await fetch('change_language.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'language=' + encodeURIComponent(lang)
            });
            const data = await response.json();
            if (data.success) {
                document.cookie = 'language=' + lang + '; path=/; max-age=31536000';
                this.toast('<?php echo addslashes(Language::get('language_changed_successfully')); ?>', 'success');
                setTimeout(() => location.reload(), 800);
            } else {
                throw new Error(data.message || 'failed');
            }
        } catch (e) {
            this.toast('<?php echo addslashes(Language::get('invalid_language_selection')); ?>', 'error');
        }
    },

    async saveBackground(event) {
        event.preventDefault();
        const form = document.getElementById('settingsBgForm');
        const formData = new FormData(form);
        const hasFile = formData.get('bg_image') && formData.get('bg_image').name;
        const hasUrl = (formData.get('image_url') || '').trim();
        if (!hasFile && !hasUrl) {
            this.toast('<?php echo addslashes(Language::get('upload_failed')); ?>', 'error');
            return false;
        }
        try {
            const response = await fetch('save_background.php', { method: 'POST', body: formData });
            const data = await response.json();
            if (data.success) {
                this.toast(data.message || '<?php echo addslashes(Language::get('background_saved')); ?>', 'success');
                const preview = document.getElementById('settingsBgPreview');
                if (preview && data.image_url) {
                    preview.style.display = 'block';
                    preview.innerHTML = '<img src="' + data.image_url.replace(/"/g, '&quot;') + '" alt="">';
                }
            } else {
                throw new Error(data.message || 'failed');
            }
        } catch (e) {
            this.toast('<?php echo addslashes(Language::get('upload_failed')); ?>', 'error');
        }
        return false;
    },

    init() {
        if (this._initialized) return;
        this._initialized = true;
        const modal = document.getElementById('settingsModal');
        if (!modal) return;
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeSettingsModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modal.classList.contains('show')) {
                closeSettingsModal();
            }
        });
    }
};

function openSettingsModal() {
    const modal = document.getElementById('settingsModal');
    if (!modal) {
        console.error('settingsModal element not found');
        return;
    }
    modal.classList.add('show');
    modal.style.display = 'flex';
    modal.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
}

function closeSettingsModal() {
    const modal = document.getElementById('settingsModal');
    if (!modal) return;
    modal.classList.remove('show');
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = 'auto';
}

if (typeof window.closeModal === 'function') {
    const originalCloseModal = window.closeModal;
    window.closeModal = function(modalId) {
        if (modalId === 'settingsModal') {
            closeSettingsModal();
            return;
        }
        originalCloseModal(modalId);
    };
}

document.addEventListener('DOMContentLoaded', () => SettingsModal.init());
</script>
