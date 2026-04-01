<?php
require_once __DIR__ . '/../../bootstrap.php';
enforceCashierFlow(basename(__FILE__), $ShiftRepo);

// =====================
// Theme Templates
// =====================
$themeTemplates = [
    'soft_pink_black' => [
        'name' => 'Soft Pink and Black',
        'colors' => [
            'primary_color'                  => '#FFC0CB',
            'secondary_color'                => '#800080',
            'text_color'                     => '#000000',
            'background_color'               => '#FFC0CB',
            'page_background_color'          => '#FFF0F5',
            'button_bg_color'                => '#000000',
            'button_text_color'              => '#FFF0F5',
            'card_bg_color'                  => '#FFFFFF',
            'sidebar_bg_color'               => '#FFFFFF',
            'sidebar_text_color'             => '#111827',
            'sidebar_button_bg_color'        => '#FFC0CB',
            'sidebar_item_active_bg_color'   => '#FFC0CB',
            'sidebar_item_active_text_color' => '#FFFFFF',
        ]
    ],

    'vintage_green' => [
        'name' => 'Vintage Green',
        'colors' => [
            'primary_color'                  => '#6B8E23',   // olive
            'secondary_color'                => '#A0522D',   // sienna
            'text_color'                     => '#36454F',
            'background_color'               => '#F5F5DC',   // beige
            'page_background_color'          => '#E0FFE0',
            'button_bg_color'                => '#6B8E23',
            'button_text_color'              => '#FFFFFF',
            'card_bg_color'                  => '#FFFFFF',
            'sidebar_bg_color'               => '#F0FFF0',   // honeydew
            'sidebar_text_color'             => '#1F2937',
            'sidebar_button_bg_color'        => '#6B8E23',
            'sidebar_item_active_bg_color'   => '#3F6212',
            'sidebar_item_active_text_color' => '#FFFFFF',
        ]
    ],

    'maroon' => [
        'name' => 'Maroon',
        'colors' => [
            'primary_color'                  => '#800000',
            'secondary_color'                => '#A52A2A',
            'text_color'                     => '#9CA3AF',
            'background_color'               => '#360000',
            'page_background_color'          => '#400000',
            'button_bg_color'                => '#A52A2A',
            'button_text_color'              => '#FFFFFF',
            'card_bg_color'                  => '#FFFFFF',
            'sidebar_bg_color'               => '#500000',
            'sidebar_text_color'             => '#FFFFFF',
            'sidebar_button_bg_color'        => '#A52A2A',
            'sidebar_item_active_bg_color'   => '#7F1D1D',
            'sidebar_item_active_text_color' => '#FFFFFF',
        ]
    ],

    'ocean_breeze' => [
        'name' => 'Ocean Breeze',
        'colors' => [
            'primary_color'                  => '#0EA5E9',   // sky-500
            'secondary_color'                => '#14B8A6',   // teal-500
            'text_color'                     => '#0F172A',   // slate-900
            'background_color'               => '#FFFFFF',
            'page_background_color'          => '#F1F5F9',   // slate-100
            'button_bg_color'                => '#0EA5E9',
            'button_text_color'              => '#FFFFFF',
            'card_bg_color'                  => '#FFFFFF',
            'sidebar_bg_color'               => '#E0F2FE',   // sky-100
            'sidebar_text_color'             => '#0F172A',
            'sidebar_button_bg_color'        => '#0EA5E9',
            'sidebar_item_active_bg_color'   => '#0284C7',   // sky-600
            'sidebar_item_active_text_color' => '#FFFFFF',
        ]
    ],

    'midnight_slate' => [
        'name' => 'Midnight Slate',
        'colors' => [
            'primary_color'                  => '#6366F1',   // indigo-500
            'secondary_color'                => '#22D3EE',   // cyan-400
            'text_color'                     => '#687ACC',   // gray-200
            'background_color'               => '#111827',   // gray-900
            'page_background_color'          => '#0F172A',   // slate-900
            'button_bg_color'                => '#374151',   // gray-700
            'button_text_color'              => '#E5E7EB',
            'card_bg_color'                  => '#1F2937',
            'sidebar_bg_color'               => '#0B1220',   // dark navy
            'sidebar_text_color'             => '#E5E7EB',
            'sidebar_button_bg_color'        => '#6366F1',
            'sidebar_item_active_bg_color'   => '#1F2937',   // gray-800
            'sidebar_item_active_text_color' => '#FFFFFF',
        ]
    ],

    'royal_plum' => [
        'name' => 'Royal Plum',
        'colors' => [
            'primary_color'                  => '#7C3AED',   // violet-600
            'secondary_color'                => '#F472B6',   // pink-400
            'text_color'                     => '#111827',   // gray-900
            'background_color'               => '#FFFFFF',
            'page_background_color'          => '#F5F3FF',   // violet-50
            'button_bg_color'                => '#7C3AED',
            'button_text_color'              => '#FFFFFF',
            'card_bg_color'                  => '#FFFFFF',
            'sidebar_bg_color'               => '#F3E8FF',   // violet-100
            'sidebar_text_color'             => '#111827',
            'sidebar_button_bg_color'        => '#7C3AED',
            'sidebar_item_active_bg_color'   => '#6D28D9',   // violet-700
            'sidebar_item_active_text_color' => '#FFFFFF',
        ]
    ],
  
    'nordic_ice' => [
        'name' => 'Nordic Ice',
        'colors' => [
            'primary_color'                  => '#0EA5E9',   // sky-500
            'secondary_color'                => '#64748B',   // slate-500
            'text_color'                     => '#0F172A',   // slate-900
            'background_color'               => '#FFFFFF',
            'page_background_color'          => '#F1F5F9',   // slate-100
            'button_bg_color'                => '#0EA5E9',
            'button_text_color'              => '#FFFFFF',
            'card_bg_color'                  => '#FFFFFF',
            'sidebar_bg_color'               => '#E2E8F0',   // slate-200
            'sidebar_text_color'             => '#0F172A',
            'sidebar_button_bg_color'        => '#0EA5E9',
            'sidebar_item_active_bg_color'   => '#1E293B',   // slate-800
            'sidebar_item_active_text_color' => '#FFFFFF',
        ]
    ],

    'coffee_cream' => [
        'name' => 'Coffee & Cream',
        'colors' => [
            'primary_color'                  => '#8B5E34',   // coffee
            'secondary_color'                => '#D4A373',   // latte
            'text_color'                     => '#1F2937',   // gray-800
            'background_color'               => '#FFFFFF',
            'page_background_color'          => '#FAF3E7',   // cream
            'button_bg_color'                => '#8B5E34',
            'button_text_color'              => '#FFFFFF',
            'card_bg_color'                  => '#FFFFFF',
            'sidebar_bg_color'               => '#FFF7ED',   // warm-50
            'sidebar_text_color'             => '#1F2937',
            'sidebar_button_bg_color'        => '#8B5E34',
            'sidebar_item_active_bg_color'   => '#7C4A2A',
            'sidebar_item_active_text_color' => '#FFFFFF',
        ]
    ],

    'charcoal_rose' => [
        'name' => 'Charcoal Rose',
        'colors' => [
            'primary_color'                  => '#F43F5E',   // rose-500
            'secondary_color'                => '#10B981',   // emerald-500
            'text_color'                     => '#A27C7C',
            'background_color'               => '#0B0F14',   // charcoal
            'page_background_color'          => '#0F141B',
            'button_bg_color'                => '#1F2937',
            'button_text_color'              => '#E5E7EB',
            'card_bg_color'                  => '#111827',
            'sidebar_bg_color'               => '#0B0F14',
            'sidebar_text_color'             => '#E5E7EB',
            'sidebar_button_bg_color'        => '#F43F5E',
            'sidebar_item_active_bg_color'   => '#1F2937',
            'sidebar_item_active_text_color' => '#FFFFFF',
        ]
    ],

    'citrus_fresh' => [
        'name' => 'Citrus Fresh',
        'colors' => [
            'primary_color'                  => '#F59E0B',   // amber-500
            'secondary_color'                => '#10B981',   // emerald-500
            'text_color'                     => '#1F2937',   // gray-800
            'background_color'               => '#FFFFFF',
            'page_background_color'          => '#FFFBEB',   // amber-50
            'button_bg_color'                => '#F59E0B',
            'button_text_color'              => '#111827',
            'card_bg_color'                  => '#FFFFFF',
            'sidebar_bg_color'               => '#FFF7ED',   // orange-50
            'sidebar_text_color'             => '#1F2937',
            'sidebar_button_bg_color'        => '#F59E0B',
            'sidebar_item_active_bg_color'   => '#D97706',   // amber-600
            'sidebar_item_active_text_color' => '#111827',
        ]
    ],
];

// =====================
// Auth
// =====================
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['Owner', 'Kasir'])) {
    header('Location: ../login.php');
    exit();
}

// =====================
// Load settings
// =====================
$themeSettings = $Settings->getAllThemeSettings();

// =====================
// Save
// =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Simpan semua warna yang di-post
    foreach ($_POST as $key => $value) {
        if (strpos($key, '_color') !== false) {
            $Settings->setThemeSetting($key, $value);
        }
    }
    // Simpan key tema agar tetap terpilih setelah reload
    if (isset($_POST['theme_template'])) {
        $Settings->setThemeSetting('theme_template', $_POST['theme_template']);
    }

    $_SESSION['success_message'] = 'Theme settings updated successfully!';
    header('Location: theme_settings.php');
    exit();
}

$pageTitle         = "Theme Settings";
$selectedThemeKey  = $themeSettings['theme_template'] ?? '';
$selectedThemeName = $selectedThemeKey && isset($themeTemplates[$selectedThemeKey])
    ? $themeTemplates[$selectedThemeKey]['name']
    : '—';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Kasir • <?= $pageTitle ?></title>
    <link rel="stylesheet" href="../tema/style.php">
    <style>
        .card {
            background-color: white;
            border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            padding: 1.5rem;
        }
        .card-custom-bg { background-color: <?= htmlspecialchars($themeSettings['background_color'] ?? '#ffffff') ?>; }
        html, body { overflow-x: hidden; }

        /* Pendekkan input color (tidak full width) */
        .color-input {
            width: 11rem;      /* ~176px */
            height: 2.5rem;
            padding: 0;
            display: inline-block;
        }
        @media (min-width: 1024px) {
            .color-input { width: 12rem; }
        }
    </style>
</head>
<body class="min-h-screen">
    <div class="flex">
        <?php include 'kasir_sidebar.php'; ?>
        <div id="main-content" class="flex-1 min-w-0 p-6 transition-all duration-300 ease-in-out" style="background-color: <?= htmlspecialchars($themeSettings['page_background_color'] ?? '#F5F5F5') ?>;">
            <!-- Tombol Fullscreen -->
            <button id="fullscreen-toggle-btn" class="fixed top-4 right-4 z-50 p-2 rounded-md bg-gray-800 text-white hover:bg-gray-700 transition">
                <i class="fas fa-expand"></i>
            </button>

            <h1 class="text-3xl font-bold mb-6" style="color: var(--text-color);"><?= htmlspecialchars($pageTitle) ?></h1>

            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success card mb-4">
                    <?= $_SESSION['success_message']; ?>
                    <?php unset($_SESSION['success_message']); ?>
                </div>
            <?php endif; ?>

            <div class="card card-custom-bg">
                <form method="POST">
                    <!-- Pilihan Template -->
                    <div class="form-group mb-5">
                        <label for="theme_template" class="block font-medium text-gray-700">Pilih Template Tema:</label>
                        <select id="theme_template" name="theme_template" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 sm:text-sm rounded-md">
                            <option value="">-- Pilih Template --</option>
                            <?php foreach ($themeTemplates as $key => $template): ?>
                                <option value="<?= $key ?>" <?= $key === $selectedThemeKey ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($template['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <!-- Teks tema yang dipilih (persist setelah reload) -->
                        <div class="mt-2 text-sm">
                            <span class="font-medium text-gray-700">Tema dipilih:</span>
                            <span id="selected_theme_label" class="inline-block ml-2 px-2 py-1 rounded-md bg-gray-100 text-gray-800">
                                <?= htmlspecialchars($selectedThemeName) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Dua kolom: Page Settings (kiri) & Sidebar Settings (kanan) -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- KIRI: Page Settings -->
                        <div>
                            <h2 class="text-2xl font-semibold text-gray-700 mb-4">Page Settings</h2>

                            <div class="form-group row mb-3">
                                <label for="primary_color" class="col-form-label block mb-1">Primary Color:</label>
                                <input type="color" class="form-control form-control-color color-input" id="primary_color" name="primary_color" value="<?= htmlspecialchars($themeSettings['primary_color'] ?? '#007bff') ?>">
                            </div>

                            <div class="form-group row mb-3">
                                <label for="secondary_color" class="col-form-label block mb-1">Secondary Color:</label>
                                <input type="color" class="form-control form-control-color color-input" id="secondary_color" name="secondary_color" value="<?= htmlspecialchars($themeSettings['secondary_color'] ?? '#6c757d') ?>">
                            </div>

                            <div class="form-group row mb-3">
                                <label for="text_color" class="col-form-label block mb-1">Text Color:</label>
                                <input type="color" class="form-control form-control-color color-input" id="text_color" name="text_color" value="<?= htmlspecialchars($themeSettings['text_color'] ?? '#212529') ?>">
                            </div>

                            <div class="form-group row mb-3">
                                <label for="background_color" class="col-form-label block mb-1">Background Color:</label>
                                <input type="color" class="form-control form-control-color color-input" id="background_color" name="background_color" value="<?= htmlspecialchars($themeSettings['background_color'] ?? '#f8f9fa') ?>">
                            </div>

                            <div class="form-group row mb-3">
                                <label for="page_background_color" class="col-form-label block mb-1">Page Background Color:</label>
                                <input type="color" class="form-control form-control-color color-input" id="page_background_color" name="page_background_color" value="<?= htmlspecialchars($themeSettings['page_background_color'] ?? '#F0F2F5') ?>">
                            </div>

                            <div class="form-group row mb-3">
                                <label for="button_bg_color" class="col-form-label block mb-1">Button Background Color:</label>
                                <input type="color" class="form-control form-control-color color-input" id="button_bg_color" name="button_bg_color" value="<?= htmlspecialchars($themeSettings['button_bg_color'] ?? '#007bff') ?>">
                            </div>

                            <div class="form-group row mb-3">
                                <label for="button_text_color" class="col-form-label block mb-1">Button Text Color:</label>
                                <input type="color" class="form-control form-control-color color-input" id="button_text_color" name="button_text_color" value="<?= htmlspecialchars($themeSettings['button_text_color'] ?? '#ffffff') ?>">
                            </div>
                        </div>

                        <!-- KANAN: Sidebar Settings -->
                        <div>
                            <h2 class="text-2xl font-semibold text-gray-700 mb-4">Sidebar Settings</h2>

                            <div class="form-group row mb-3">
                                <label for="sidebar_bg_color" class="col-form-label block mb-1">Sidebar Background Color:</label>
                                <input type="color" class="form-control form-control-color color-input" id="sidebar_bg_color" name="sidebar_bg_color" value="<?= htmlspecialchars($themeSettings['sidebar_bg_color'] ?? '#343a40') ?>">
                            </div>

                            <div class="form-group row mb-3">
                                <label for="sidebar_text_color" class="col-form-label block mb-1">Sidebar Text Color:</label>
                                <input type="color" class="form-control form-control-color color-input" id="sidebar_text_color" name="sidebar_text_color" value="<?= htmlspecialchars($themeSettings['sidebar_text_color'] ?? '#ffffff') ?>">
                            </div>

                            <div class="form-group row mb-3">
                                <label for="sidebar_button_bg_color" class="col-form-label block mb-1">Sidebar Button Background Color:</label>
                                <input type="color" class="form-control form-control-color color-input" id="sidebar_button_bg_color" name="sidebar_button_bg_color" value="<?= htmlspecialchars($themeSettings['sidebar_button_bg_color'] ?? '#4A90E2') ?>">
                            </div>

                            <div class="form-group row mb-3">
                                <label for="sidebar_item_active_bg_color" class="col-form-label block mb-1">Sidebar Item Active Background Color:</label>
                                <input type="color" class="form-control form-control-color color-input" id="sidebar_item_active_bg_color" name="sidebar_item_active_bg_color" value="<?= htmlspecialchars($themeSettings['sidebar_item_active_bg_color'] ?? '#e2e8f0') ?>">
                            </div>

                            <div class="form-group row mb-3">
                                <label for="sidebar_item_active_text_color" class="col-form-label block mb-1">Sidebar Item Active Text Color:</label>
                                <input type="color" class="form-control form-control-color color-input" id="sidebar_item_active_text_color" name="sidebar_item_active_text_color" value="<?= htmlspecialchars($themeSettings['sidebar_item_active_text_color'] ?? '#000000') ?>">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="mt-4 btn btn-primary px-4 py-2 rounded-xl bg-blue-600 text-white hover:bg-blue-700">Save Theme Settings</button>
                </form>
            </div>
        </div>
    </div>

    <script src="../js/fullscreen_toggle.js"></script>
    <script>
        const themeTemplates = <?= json_encode($themeTemplates) ?>;

        document.addEventListener('DOMContentLoaded', function() {
            const themeTemplateSelect = document.getElementById('theme_template');
            const selectedThemeLabel  = document.getElementById('selected_theme_label');

            function updateSelectedThemeLabel(key) {
                if (key && themeTemplates[key]) {
                    selectedThemeLabel.textContent = themeTemplates[key].name;
                } else {
                    selectedThemeLabel.textContent = '—';
                }
            }

            // Saat user memilih template, isi semua input warna + update label
            themeTemplateSelect.addEventListener('change', function() {
                const key = this.value;

                if (key && themeTemplates[key]) {
                    const colors = themeTemplates[key].colors;
                    for (const colorName in colors) {
                        const inputEl = document.getElementById(colorName);
                        if (inputEl) inputEl.value = colors[colorName];
                    }
                }
                updateSelectedThemeLabel(key);
            });

            // Set label sesuai tema tersimpan (agar tidak hilang setelah reload)
            updateSelectedThemeLabel(themeTemplateSelect.value);
        });
    </script>
    <script src="../js/global_sidebar_toggle.js"></script>
</body>
</html>
