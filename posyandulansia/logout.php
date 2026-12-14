<?php
/**
 * Mengakhiri sesi login pengguna secara aman.
 */

require_once __DIR__ . '/includes/auth.php';

logout_user();
start_secure_session();
set_flash('success', 'Anda telah berhasil keluar dari akun.');
redirect('index.php');
