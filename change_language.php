<?php
session_start();
include_once 'languages.php';

// Add debugging
error_log("change_language.php called with POST data: " . print_r($_POST, true));
error_log("Session data: " . print_r($_SESSION, true));

header('Content-Type: application/json; charset=utf-8');

// Accept both 'lang' and 'language' parameters
$lang = null;
if (isset($_POST['lang'])) {
    $lang = trim($_POST['lang']);
} elseif (isset($_POST['language'])) {
    $lang = trim($_POST['language']);
}

error_log("Language parameter extracted: " . ($lang ?? 'null'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $lang !== null) {
    // 验证语言代码
    if (empty($lang) || !in_array($lang, Language::getAvailableLanguages())) {
        error_log("Invalid language code: " . $lang);
        echo json_encode([
            'success' => false, 
            'message' => 'Invalid language code',
            'available_languages' => Language::getAvailableLanguages()
        ]);
        exit;
    }
    
    try {
        error_log("Setting language to: " . $lang);
        // 设置语言
        Language::setLanguage($lang);
        
        error_log("Language set successfully. Current lang: " . Language::getCurrentLang());
        
        // 记录语言切换日志
        $log_message = date('Y-m-d H:i:s') . " - User switched to language: " . $lang . "\n";
        file_put_contents("debug_log.txt", $log_message, FILE_APPEND);
        
        echo json_encode([
            'success' => true, 
            'message' => 'Language changed successfully',
            'new_language' => $lang,
            'language_name' => Language::getLanguageName($lang)
        ]);
    } catch (Exception $e) {
        error_log("Exception in setLanguage: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'message' => 'Failed to change language: ' . $e->getMessage()
        ]);
    }
} else {
    error_log("Invalid request: method=" . $_SERVER['REQUEST_METHOD'] . ", lang=" . ($lang ?? 'null'));
    echo json_encode([
        'success' => false, 
        'message' => 'Invalid request method or missing language parameter',
        'method' => $_SERVER['REQUEST_METHOD'],
        'post_data' => $_POST
    ]);
}
?> 