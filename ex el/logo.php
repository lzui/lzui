<?php
// Logo configuration for the Excel Editor system
// This file contains all logo-related settings and functions

// Logo settings
$logo_config = [
    'app_name' => 'Excel Editor',
    'logo_text' => '📊 Excel Editor',
    'subtitle' => 'Professional Spreadsheet System',
    'favicon' => '📊',
    'brand_color' => '#3498db',
    'logo_size' => 'large' // small, medium, large
];

function getLogo($size = 'medium') {
    global $logo_config;
    
    $sizes = [
        'small' => '1.2rem',
        'medium' => '1.5rem', 
        'large' => '2rem'
    ];
    
    $font_size = $sizes[$size] ?? $sizes['medium'];
    
    return [
        'text' => $logo_config['logo_text'],
        'size' => $font_size,
        'color' => $logo_config['brand_color']
    ];
}

function renderLogo($size = 'medium', $with_subtitle = false) {
    global $logo_config;
    $logo = getLogo($size);
    
    $html = '<div class="logo-container" style="display: flex; align-items: center; gap: 10px;">';
    $html .= '<span style="font-size: ' . $logo['size'] . '; color: ' . $logo['color'] . '; font-weight: 700;">';
    $html .= htmlspecialchars($logo['text']);
    $html .= '</span>';
    
    if ($with_subtitle) {
        $html .= '<span style="color: #6c757d; font-size: 0.9rem; font-weight: 400;">';
        $html .= htmlspecialchars($logo_config['subtitle']);
        $html .= '</span>';
    }
    
    $html .= '</div>';
    
    return $html;
}

function getAppName() {
    global $logo_config;
    return $logo_config['app_name'];
}

function getFavicon() {
    global $logo_config;
    return $logo_config['favicon'];
}
?>
