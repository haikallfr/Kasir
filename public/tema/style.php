<?php
header('Content-Type: text/css');

// Include bootstrap to get access to the Settings class
include __DIR__ . '/../../bootstrap.php';

$themeSettings = $Settings->getAllThemeSettings();

// Define default colors if not set in the database
$defaultColors = [
    'primary_color' => '#4A90E2',
    'primary_color_light' => 'rgba(74, 144, 226, 0.1)', // Example light version
    'secondary_color' => '#50E3C2',
    'secondary_color_light' => 'rgba(80, 227, 194, 0.1)', // Example light version
    'text_color' => '#333333',
    'background_color' => '#F5F5F5',
    'card_bg_color' => '#FFFFFF',
    'sidebar_bg_color' => '#FFFFFF',
    'sidebar_text_color' => '#333333',
    'button_bg_color' => '#4A90E2',
    'button_text_color' => '#FFFFFF',
    'sidebar_button_bg_color' => '#4A90E2',
    'sidebar_item_active_bg_color' => '#e2e8f0',
    'sidebar_item_active_text_color' => '#000000',
];

// Merge default colors with database settings
$colors = array_merge($defaultColors, $themeSettings);

if (!empty($colors['card_background_color']) && empty($colors['card_bg_color'])) {
    $colors['card_bg_color'] = $colors['card_background_color'];
}

?>

:root {
    --primary-color: <?= $colors['primary_color'] ?>;
    --primary-color-light: <?= $colors['primary_color_light'] ?>;
    --secondary-color: <?= $colors['secondary_color'] ?>;
    --secondary-color-light: <?= $colors['secondary_color_light'] ?>;
    --text-color: <?= $colors['text_color'] ?>;
    --background-color: <?= $colors['background_color'] ?>;
    --card-bg-color: <?= $colors['card_bg_color'] ?>;
    --sidebar-bg-color: <?= $colors['sidebar_bg_color'] ?>;
    --sidebar-text-color: <?= $colors['sidebar_text_color'] ?>;
    --button-bg-color: <?= $colors['button_bg_color'] ?>;
    --button-text-color: <?= $colors['button_text_color'] ?>;
    --sidebar-button-bg-color: <?= $colors['sidebar_button_bg_color'] ?>;
    --sidebar-item-active-bg_color: <?= $colors['sidebar_item_active_bg_color'] ?>;
    --sidebar-item-active-text_color: <?= $colors['sidebar_item_active_text_color'] ?>;
    --sidebar-item-active-bg-color: <?= $colors['sidebar_item_active_bg_color'] ?>;
    --sidebar-item-active-text-color: <?= $colors['sidebar_item_active_text_color'] ?>;
    --page-border-color: rgba(148, 163, 184, 0.18);
    --page-shadow: 0 24px 60px rgba(15, 23, 42, 0.12);
    --card-shadow: 0 18px 40px rgba(15, 23, 42, 0.08);
    --soft-shadow: 0 10px 30px rgba(15, 23, 42, 0.06);
    --sidebar-width: 12rem;
}

* {
    box-sizing: border-box;
}

html {
    overflow-x: hidden;
}

body {
    min-height: 100vh;
    color: var(--text-color) !important;
    background:
        radial-gradient(circle at top left, color-mix(in srgb, var(--primary-color) 18%, transparent) 0%, transparent 30%),
        radial-gradient(circle at top right, color-mix(in srgb, var(--secondary-color) 16%, transparent) 0%, transparent 28%),
        linear-gradient(180deg, #f8fbff 0%, var(--background-color) 42%, #eef4f8 100%) !important;
    font-feature-settings: "cv02", "cv03", "cv04", "cv11";
}

::selection {
    background: color-mix(in srgb, var(--primary-color) 20%, white);
}

.ui-layout {
    position: relative;
}

.ui-page {
    padding: 1.5rem;
}

.ui-heading {
    color: var(--text-color);
    letter-spacing: -0.025em;
}

.ui-subheading {
    color: color-mix(in srgb, var(--text-color) 70%, white);
}

.ui-surface,
.ui-card,
.card {
    background: linear-gradient(180deg, rgba(255, 255, 255, 0.92), rgba(255, 255, 255, 0.85));
    border: 1px solid var(--page-border-color);
    box-shadow: var(--card-shadow);
    backdrop-filter: blur(14px);
}

.ui-surface {
    border-radius: 1.5rem;
}

.ui-card,
.card {
    border-radius: 1.25rem;
}

.ui-muted-card {
    background: rgba(255, 255, 255, 0.62);
    border: 1px solid rgba(148, 163, 184, 0.14);
    box-shadow: var(--soft-shadow);
    border-radius: 1rem;
}

.ui-divider {
    border-color: rgba(148, 163, 184, 0.18);
}

.ui-input,
.ui-select,
.ui-textarea {
    width: 100%;
    border-radius: 0.95rem;
    border: 1px solid rgba(148, 163, 184, 0.28);
    background: rgba(255, 255, 255, 0.96);
    padding: 0.8rem 0.95rem;
    color: var(--text-color);
    transition: border-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8);
}

.ui-input:focus,
.ui-select:focus,
.ui-textarea:focus {
    outline: none;
    border-color: color-mix(in srgb, var(--primary-color) 45%, white);
    box-shadow: 0 0 0 4px color-mix(in srgb, var(--primary-color) 16%, transparent);
}

.ui-btn,
.ui-btn-primary,
.ui-btn-secondary,
.ui-btn-danger,
.btn-primary,
.btn-secondary,
.btn-danger {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    border-radius: 0.95rem;
    padding: 0.8rem 1rem;
    font-weight: 600;
    letter-spacing: -0.01em;
    transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
    box-shadow: 0 14px 30px rgba(15, 23, 42, 0.12);
}

.ui-btn:hover,
.ui-btn-primary:hover,
.ui-btn-secondary:hover,
.ui-btn-danger:hover,
.btn-primary:hover,
.btn-secondary:hover,
.btn-danger:hover {
    transform: translateY(-1px);
    filter: brightness(0.98);
}

.ui-btn-primary,
.btn-primary {
    background: linear-gradient(135deg, color-mix(in srgb, var(--button-bg-color) 88%, white), var(--primary-color));
    color: var(--button-text-color);
}

.ui-btn-secondary,
.btn-secondary {
    background: linear-gradient(135deg, color-mix(in srgb, var(--secondary-color) 88%, white), var(--secondary-color));
    color: #ffffff;
}

.ui-btn-danger,
.btn-danger {
    background: linear-gradient(135deg, #f87171, #ef4444);
    color: #ffffff;
}

.ui-btn-ghost {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    border-radius: 0.95rem;
    padding: 0.8rem 1rem;
    font-weight: 600;
    background: rgba(255, 255, 255, 0.72);
    color: var(--text-color);
    border: 1px solid rgba(148, 163, 184, 0.18);
}

.ui-badge {
    display: inline-flex;
    align-items: center;
    border-radius: 9999px;
    padding: 0.35rem 0.7rem;
    font-size: 0.75rem;
    font-weight: 700;
    letter-spacing: 0.01em;
}

.ui-table-wrap {
    overflow: hidden;
    border-radius: 1.5rem;
    border: 1px solid rgba(148, 163, 184, 0.18);
    background: rgba(255, 255, 255, 0.86);
    box-shadow: var(--card-shadow);
}

.ui-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}

.ui-table thead {
    background: linear-gradient(180deg, rgba(248, 250, 252, 0.96), rgba(241, 245, 249, 0.9));
}

.ui-table th {
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: color-mix(in srgb, var(--text-color) 72%, white);
}

.ui-table td,
.ui-table th {
    padding: 1rem 1.1rem;
}

.ui-table tbody tr {
    transition: background-color 0.2s ease;
}

.ui-table tbody tr:hover {
    background: rgba(248, 250, 252, 0.88);
}

.ui-floating-button {
    border-radius: 9999px;
    padding: 0.8rem;
    background: rgba(15, 23, 42, 0.88);
    color: #fff;
    box-shadow: 0 20px 40px rgba(15, 23, 42, 0.28);
    backdrop-filter: blur(10px);
}

.ui-sidebar {
    background:
        linear-gradient(180deg, color-mix(in srgb, var(--sidebar-bg-color) 92%, white), color-mix(in srgb, var(--sidebar-bg-color) 84%, #e2e8f0));
    color: var(--sidebar-text-color);
    border-right: 1px solid rgba(148, 163, 184, 0.14);
    box-shadow: 18px 0 45px rgba(15, 23, 42, 0.12);
    backdrop-filter: blur(16px);
}

.ui-sidebar-panel {
    border: 1px solid rgba(255, 255, 255, 0.2);
    background: rgba(255, 255, 255, 0.08);
    border-radius: 1.25rem;
}

.ui-sidebar .nav-link {
    border-radius: 1rem;
    padding: 0.9rem 1rem;
    font-weight: 600;
}

.ui-sidebar .nav-link:hover {
    transform: translateX(2px);
}

.ui-sidebar .btn-sidebar {
    border-radius: 1rem;
    padding: 0.85rem 1rem;
    font-weight: 600;
}

.ui-auth-shell {
    position: relative;
    overflow: hidden;
}

.ui-auth-shell::before {
    content: "";
    position: absolute;
    inset: 0;
    background:
        radial-gradient(circle at top left, color-mix(in srgb, var(--primary-color) 20%, transparent) 0%, transparent 34%),
        radial-gradient(circle at bottom right, color-mix(in srgb, var(--secondary-color) 18%, transparent) 0%, transparent 28%);
    pointer-events: none;
}

.ui-auth-card {
    position: relative;
    border-radius: 1.75rem;
    border: 1px solid rgba(255, 255, 255, 0.58);
    background: rgba(255, 255, 255, 0.82);
    box-shadow: var(--page-shadow);
    backdrop-filter: blur(18px);
}

.ui-auth-title {
    color: var(--text-color);
    font-size: 1.9rem;
    font-weight: 800;
    letter-spacing: -0.04em;
}

.ui-kpi {
    position: relative;
    overflow: hidden;
}

.ui-kpi::after {
    content: "";
    position: absolute;
    inset: auto -20% -45% auto;
    width: 8rem;
    height: 8rem;
    border-radius: 9999px;
    background: color-mix(in srgb, var(--primary-color) 12%, transparent);
}

.ui-chip {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    padding: 0.72rem 1rem;
    border-radius: 9999px;
    border: 1px solid rgba(148, 163, 184, 0.18);
    background: rgba(255, 255, 255, 0.9);
    color: var(--text-color);
    font-weight: 600;
    box-shadow: var(--soft-shadow);
}

.ui-chip--active {
    background: linear-gradient(135deg, color-mix(in srgb, var(--primary-color) 84%, white), var(--primary-color));
    color: #fff;
    border-color: transparent;
}

a {
    color: inherit;
}

.active-sidebar-item {
    background-color: var(--sidebar-item-active-bg-color);
    color: var(--sidebar-item-active-text-color);
}

@media (max-width: 1024px) {
    .ui-page {
        padding: 1rem;
    }
}
