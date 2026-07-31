<?php
// 条件性启动会话，避免重复调用
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include 'db.php';
include_once 'languages.php';

// 获取当前主题设置
$current_theme = "light"; // 默认主题
$res = $conn->query("SELECT setting_value FROM settings WHERE setting_key = 'theme_mode'");
if ($res && $row = $res->fetch_assoc()) {
    $current_theme = $row['setting_value'];
}

// 检查是否显示语言切换器
if (!isset($show_language_switcher) || !$show_language_switcher) {
    return;
}

// 处理语言切换
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_language'])) {
    $new_lang = $_POST['language'];
    $available_langs = Language::getAvailableLanguages();
    
    if (in_array($new_lang, $available_langs)) {
        Language::setLanguage($new_lang);
        header("Location: " . $_SERVER['REQUEST_URI']);
        exit();
    }
}

$current_lang = Language::getCurrentLang();
$available_langs = Language::getAvailableLanguages();
?>

<style>
    .mini-language-switcher {
        position: fixed;
        top: 20px;
        left: 20px;
        z-index: 1000;
        font-family: 'Poppins', sans-serif;
    }

    .language-toggle {
        background: rgba(255, 255, 255, 0.9);
        backdrop-filter: blur(10px);
        border: 2px solid rgba(255, 255, 255, 0.3);
        border-radius: 25px;
        padding: 8px 12px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        font-weight: 600;
        color: #333;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
        min-width: 80px;
        justify-content: center;
    }

    .language-toggle:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(0, 0, 0, 0.15);
        background: rgba(255, 255, 255, 0.95);
    }

    .language-toggle .flag {
        font-size: 16px;
    }

    .language-toggle .text {
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .language-dropdown {
        position: absolute;
        top: 100%;
        left: 0;
        margin-top: 8px;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(15px);
        border: 1px solid rgba(255, 255, 255, 0.3);
        border-radius: 15px;
        padding: 8px;
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        opacity: 0;
        visibility: hidden;
        transform: translateY(-10px);
        transition: all 0.3s ease;
        min-width: 120px;
    }

    .mini-language-switcher:hover .language-dropdown {
        opacity: 1;
        visibility: visible;
        transform: translateY(0);
    }

    .language-option {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 12px;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.2s ease;
        font-size: 13px;
        color: #333;
        text-decoration: none;
    }

    .language-option:hover {
        background: rgba(78, 154, 241, 0.1);
        color: #4e9af1;
    }

    .language-option.selected {
        background: rgba(78, 154, 241, 0.15);
        color: #4e9af1;
        font-weight: 600;
    }

    .language-option .flag {
        font-size: 18px;
    }

    .language-option .name {
        font-weight: 500;
    }

    /* 深色主题适配 */
    [data-theme="dark"] .language-toggle {
        background: rgba(26, 26, 26, 0.9);
        border-color: rgba(255, 255, 255, 0.2);
        color: #fff;
    }

    [data-theme="dark"] .language-dropdown {
        background: rgba(26, 26, 26, 0.95);
        border-color: rgba(255, 255, 255, 0.2);
    }

    [data-theme="dark"] .language-option {
        color: #fff;
    }

    [data-theme="dark"] .language-option:hover {
        background: rgba(111, 203, 255, 0.2);
        color: #6fcbff;
    }

    [data-theme="dark"] .language-option.selected {
        background: rgba(111, 203, 255, 0.25);
        color: #6fcbff;
    }

    /* 移动端适配 */
    @media (max-width: 768px) {
        .mini-language-switcher {
            top: 15px;
            left: 15px;
        }
        
        .language-toggle {
            padding: 6px 10px;
            font-size: 12px;
            min-width: 70px;
        }
        
        .language-toggle .text {
            display: none;
        }
        
        .language-dropdown {
            min-width: 100px;
        }
    }
</style>

<div class="mini-language-switcher">
    <div class="language-toggle" onclick="toggleLanguageDropdown()">
        <span class="flag">
            <?php echo $current_lang === 'zh' ? '🇨🇳' : '🇺🇸'; ?>
        </span>
        <span class="text">
            <?php echo strtoupper($current_lang); ?>
        </span>
    </div>
    
    <div class="language-dropdown" id="languageDropdown">
        <?php foreach ($available_langs as $lang): ?>
            <a href="#" class="language-option <?php echo $lang === $current_lang ? 'selected' : ''; ?>" 
               onclick="changeLanguage('<?php echo $lang; ?>')">
                <span class="flag">
                    <?php echo $lang === 'zh' ? '🇨🇳' : '🇺🇸'; ?>
                </span>
                <span class="name">
                    <?php echo Language::getLanguageName($lang); ?>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<script>
function toggleLanguageDropdown() {
    const dropdown = document.getElementById('languageDropdown');
    dropdown.style.opacity = dropdown.style.opacity === '1' ? '0' : '1';
    dropdown.style.visibility = dropdown.style.visibility === 'visible' ? 'hidden' : 'visible';
    dropdown.style.transform = dropdown.style.transform === 'translateY(0px)' ? 'translateY(-10px)' : 'translateY(0px)';
}

function changeLanguage(lang) {
    // 创建表单并提交
    const form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    
    const input = document.createElement('input');
    input.type = 'hidden';
    input.name = 'language';
    input.value = lang;
    
    const submit = document.createElement('input');
    submit.type = 'hidden';
    submit.name = 'change_language';
    submit.value = '1';
    
    form.appendChild(input);
    form.appendChild(submit);
    document.body.appendChild(form);
    form.submit();
}

// 点击外部关闭下拉菜单
document.addEventListener('click', function(event) {
    const switcher = document.querySelector('.mini-language-switcher');
    if (!switcher.contains(event.target)) {
        const dropdown = document.getElementById('languageDropdown');
        dropdown.style.opacity = '0';
        dropdown.style.visibility = 'hidden';
        dropdown.style.transform = 'translateY(-10px)';
    }
});
</script> 