<?php
function uploadKTP($file) {
    $target_dir = "../uploads/ktp/";
    $max_size = 2 * 1024 * 1024; // Maksimal 2MB
    
    // 1. Validasi error upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return "Error upload file.";
    }

    // 2. Validasi ukuran
    if ($file['size'] > $max_size) {
        return "Ukuran file terlalu besar. Maks 2MB.";
    }

    // 3. Validasi ketat MIME Type menggunakan finfo
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime_type = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowed_mimes = ['image/jpeg', 'image/png'];
    if (!in_array($mime_type, $allowed_mimes)) {
        return "Format file tidak aman. Hanya izinkan JPG/PNG asli.";
    }

    // 4. Randomize nama file untuk mencegah eksekusi shell/malware
    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $new_filename = "KTP_" . uniqid() . "_" . bin2hex(random_bytes(5)) . "." . $ext;
    
    $target_path = $target_dir . $new_filename;

    if (move_uploaded_file($file['tmp_name'], $target_path)) {
        return $new_filename; // Simpan nama ini ke database
    }
    
    return "Gagal menyimpan file.";
}
?>