<?php
include __DIR__ . '/../../bootstrap.php';

// Ambil pengaturan tema (untuk warna latar, dll)
$themeSettings = $Settings->getAllThemeSettings();

// Hanya Owner yang boleh mengakses halaman ini
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Owner') {
    header('Location: ../login.php');
    exit;
}

$user_id = $_SESSION['user_id'];
$currentUser = $UserRepo->findById($user_id);

if (!$currentUser) {
    http_response_code(404);
    exit('User not found.');
}

// Siapkan CSRF token (selaras dengan halaman lain seperti menu.php)
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(16)); }
$csrf = $_SESSION['csrf'];

$flash = null;
$error = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF untuk SEMUA aksi POST di halaman ini
    if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(400);
        exit('Invalid CSRF token');
    }

    // Update profile picture
    if (isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
        try {
            $newImagePath = Upload::image('profile_picture', __DIR__ . '/../uploads');
            if ($newImagePath && $UserRepo->updateProfilePicture($user_id, $newImagePath)) {
                $flash = 'Foto profil berhasil diperbarui.';
                $currentUser = $UserRepo->findById($user_id); // Refresh user data
            } else {
                $error = 'Gagal memperbarui foto profil di database.';
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }

    // Delete profile picture
    if (isset($_POST['delete_profile_picture'])) {
        if ($UserRepo->updateProfilePicture($user_id, null)) {
            $flash = 'Foto profil berhasil dihapus.';
            $currentUser = $UserRepo->findById($user_id); // Refresh user data
        } else {
            $error = 'Gagal menghapus foto profil.';
        }
    }

    // Update company logo
    if (isset($_FILES['company_logo']) && $_FILES['company_logo']['error'] === UPLOAD_ERR_OK) {
        try {
            $newLogoPath = Upload::image('company_logo', __DIR__ . '/../uploads');
            if ($newLogoPath) {
                $Settings->set('company_logo', $newLogoPath);
                $flash = 'Logo perusahaan berhasil diperbarui.';
            } else {
                $error = 'Gagal mengunggah logo perusahaan.';
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }

    // Update store name
    if (isset($_POST['update_store_name'])) {
        $store_name = $_POST['store_name'] ?? '';
        $Settings->set('store_name', $store_name);
        $AuditLogRepo->log($user_id, 'store_name_updated', 'settings', null, 'Nama perusahaan diperbarui', ['store_name' => $store_name]);
        $flash = 'Nama perusahaan berhasil diperbarui.';
    }

    // Update profile data
    if (isset($_POST['update_profile'])) {
        $name = $_POST['name'] ?? $currentUser['name'];
        $username = $_POST['username'] ?? $currentUser['username'];
        $email = $_POST['email'] ?? $currentUser['email'];

        try {
            if ($UserRepo->updateProfile($user_id, $name, $username, $email)) {
                $flash = 'Profil berhasil diperbarui.';
                $_SESSION['user_name'] = $name; // Update session
                $currentUser = $UserRepo->findById($user_id); // Refresh user data
                $AuditLogRepo->log($user_id, 'profile_updated', 'user', $user_id, 'Profil owner diperbarui');
            } else {
                $error = 'Gagal memperbarui profil.';
            }
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }

    // Change password
    if (isset($_POST['change_password'])) {
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($new_password === $confirm_password) {
            if (strlen($new_password) < 8) {
                $error = 'Password minimal 8 karakter.';
            } else {
                if ($UserRepo->changePassword($user_id, $new_password)) {
                    $flash = 'Password berhasil diubah.';
                    $AuditLogRepo->log($user_id, 'password_changed', 'user', $user_id, 'Password owner diubah');
                } else {
                    $error = 'Gagal mengubah password.';
                }
            }
        } else {
            $error = 'Password baru tidak cocok.';
        }
    }
}

$companyLogo = $Settings->get('company_logo');
$store_name = $Settings->get('store_name', 'Hiforative');

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <title>Admin • Profil & Pengaturan</title>
    <!-- Penting: tautkan stylesheet tema agar HALAMAN INI mengikut theme seperti contoh menu.php -->
    <link rel="stylesheet" href="../tema/style.php">
    <style>
        .card {
            background-color: var(--card-bg-color, white);
            border-radius: 1rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            padding: 1.5rem;
        }
    </style>
</head>
<body class="min-h-screen">
    <div class="ui-layout flex">
        <?php include 'sidebar.php'; ?>
        <div id="main-content" class="ui-page flex-1 transition-all duration-300 ease-in-out ml-48 relative z-30">
            <!-- Tombol Fullscreen di pojok kanan atas -->
            <button id="fullscreen-toggle-btn" class="ui-floating-button fixed top-4 right-4 z-50 hover:bg-gray-700 transition">
                <i class="fas fa-expand"></i>
            </button>

            <div class="mb-8">
                <p class="text-xs font-semibold uppercase tracking-[0.35em] text-slate-500">Profile Settings</p>
                <h1 class="ui-heading text-3xl font-black mt-2">Profil & Pengaturan</h1>
                <p class="ui-subheading mt-2 text-sm">Kelola identitas admin, logo usaha, dan data profil dengan tampilan yang lebih rapi dan aman.</p>
            </div>

            <?php if ($flash): ?>
                <div class="mb-4 px-4 py-3 rounded-xl bg-green-100 text-green-800"><?= htmlspecialchars($flash) ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="mb-4 px-4 py-3 rounded-xl bg-red-100 text-red-800"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Left Column: Profile, Logo, and Store Name -->
                <div class="md:col-span-1 space-y-6">
                    <!-- Profile Picture Card -->
                    <div class="ui-surface p-6 text-center">
                        <h2 class="text-lg font-semibold mb-4">Foto Profil</h2>
                        <img src="<?= htmlspecialchars($currentUser['profile_picture'] ? '../' . $currentUser['profile_picture'] : 'https://via.placeholder.com/150') ?>" alt="Foto Profil" class="w-32 h-32 rounded-full object-cover mx-auto mb-4">
                        <div class="flex justify-center gap-2">
                            <form method="post" enctype="multipart/form-data">
                                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                <label for="profile_picture" class="cursor-pointer font-bold py-2 px-4 rounded-xl inline-flex items-center" style="background-color: var(--secondary-color); color: var(--button-text-color);">
                                    <i class="fas fa-upload mr-2"></i>
                                    <span>Pilih File</span>
                                </label>
                                <input id="profile_picture" name="profile_picture" type="file" accept="image/*" class="hidden" onchange="this.form.submit()">
                            </form>
                            <form method="post">
                                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                                <input type="hidden" name="delete_profile_picture" value="1">
                                <button type="submit" class="font-bold py-2 px-4 rounded-xl inline-flex items-center bg-red-500 text-white">
                                    <i class="fas fa-trash-alt mr-2"></i>
                                    <span>Hapus</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Company Logo Card -->
                    <div class="ui-surface p-6 text-center">
                        <h2 class="text-lg font-semibold mb-4">Logo Perusahaan</h2>
                        <img src="<?= htmlspecialchars($companyLogo ? '../' . $companyLogo : 'https://via.placeholder.com/200x100') ?>" alt="Logo Perusahaan" class="w-auto h-24 object-contain mx-auto mb-4">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="csrf" value="<?= $csrf ?>">
                            <label for="company_logo" class="cursor-pointer font-bold py-2 px-4 rounded-xl inline-flex items-center" style="background-color: var(--secondary-color); color: var(--button-text-color);">
                                <i class="fas fa-upload mr-2"></i>
                                <span>Pilih Logo</span>
                            </label>
                            <input id="company_logo" name="company_logo" type="file" accept="image/*" class="hidden" onchange="this.form.submit()">
                        </form>
                    </div>

                    <!-- Store Name Card -->
                    <div class="ui-surface p-6">
                        <h2 class="text-lg font-semibold mb-4">Nama Perusahaan</h2>
                        <form method="post">
                            <input type="hidden" name="csrf" value="<?= $csrf ?>">
                            <input type="hidden" name="update_store_name" value="1">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm mb-1">Nama Perusahaan</label>
                                    <input type="text" name="store_name" value="<?= htmlspecialchars($store_name) ?>" class="ui-input">
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="ui-btn-primary">Simpan Nama</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Right Column: Details & Password -->
                <div class="md:col-span-2 space-y-6">
                    <!-- Profile Details Card -->
                    <div class="ui-surface p-6">
                        <h2 class="text-lg font-semibold mb-4">Detail Profil</h2>
                        <form method="post">
                            <input type="hidden" name="csrf" value="<?= $csrf ?>">
                            <input type="hidden" name="update_profile" value="1">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm mb-1">Nama</label>
                                    <input type="text" name="name" value="<?= htmlspecialchars($currentUser['name']) ?>" class="ui-input">
                                </div>
                                <div>
                                    <label class="block text-sm mb-1">Username</label>
                                    <input type="text" name="username" value="<?= htmlspecialchars($currentUser['username']) ?>" class="ui-input">
                                </div>
                                <div>
                                    <label class="block text-sm mb-1">Email</label>
                                    <input type="email" name="email" value="<?= htmlspecialchars($currentUser['email']) ?>" class="ui-input">
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="ui-btn-primary">Simpan Perubahan</button>
                                </div>
                            </div>
                        </form>
                    </div>

                    <!-- Change Password Card -->
                    <div class="ui-surface p-6">
                        <h2 class="text-lg font-semibold mb-4">Ubah Password</h2>
                        <form method="post">
                            <input type="hidden" name="csrf" value="<?= $csrf ?>">
                            <input type="hidden" name="change_password" value="1">
                            <div class="space-y-4">
                                <div>
                                    <label class="block text-sm mb-1">Password Baru</label>
                                    <input type="password" name="new_password" class="ui-input" required>
                                </div>
                                <div>
                                    <label class="block text-sm mb-1">Konfirmasi Password Baru</label>
                                    <input type="password" name="confirm_password" class="ui-input" required>
                                </div>
                                <div class="flex justify-end">
                                    <button type="submit" class="ui-btn-primary">Ubah Password</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="../js/fullscreen_toggle.js"></script>
    <script src="../js/global_sidebar_toggle.js"></script>
</body>
</html>
