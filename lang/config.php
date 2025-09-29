<?php
// Language configuration
define('DEFAULT_LANGUAGE', 'id');
define('AVAILABLE_LANGUAGES', ['id', 'en']);

// Function to get the current language
function getCurrentLanguage() {
    // Check if language is set in session
    if (isset($_SESSION['lang']) && in_array($_SESSION['lang'], AVAILABLE_LANGUAGES)) {
        return $_SESSION['lang'];
    }
    // Check if language is set in cookie
    if (isset($_COOKIE['lang']) && in_array($_COOKIE['lang'], AVAILABLE_LANGUAGES)) {
        return $_COOKIE['lang'];
    }
    // Return default language
    return DEFAULT_LANGUAGE;
}

// Function to load language translations
function loadLanguage($lang) {
    $translations = [];
    
    $langFile = __DIR__ . '/translations/' . $lang . '.php';
    if (file_exists($langFile)) {
        $translations = include $langFile;
    }
    
    return $translations;
}

// Function to get translated text
function __($key, $replacements = []) {
    static $translations = null;
    static $lang = null;
    
    // Load translations if not already loaded
    if ($translations === null) {
        $lang = getCurrentLanguage();
        $translations = loadLanguage($lang);
    }
    
    // Get translation
    $text = isset($translations[$key]) ? $translations[$key] : $key;
    
    // Replace placeholders
    foreach ($replacements as $placeholder => $value) {
        $text = str_replace('{' . $placeholder . '}', $value, $text);
    }
    
    return $text;
}
?>