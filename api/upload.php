<?php
/* © 2026 Panxcz & Freebuff — File Upload Handler */

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ── Only POST allowed ── */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    api_json(array('status' => 'error', 'error_code' => 'METHOD_NOT_ALLOWED', 'message' => 'POST required'), 405);
}

/* ── Check auth (admin or license) ── */
$auth_mode = $_POST['auth_mode'] ?? 'admin';
$license_key = null;

if ($auth_mode === 'license') {
    $license_key = $_SERVER['HTTP_X_LICENSE_KEY'] ?? $_POST['license_key'] ?? '';
    if (empty($license_key)) {
        api_json(array('status' => 'error', 'error_code' => 'UNAUTHORIZED', 'message' => 'License key required'), 401);
    }
    if (!validate_license_format($license_key)) {
        api_json(array('status' => 'error', 'error_code' => 'INVALID_LICENSE', 'message' => 'Invalid license key format'), 401);
    }
} elseif ($auth_mode === 'admin') {
    if (empty($_SESSION['user_id'])) {
        api_json(array('status' => 'error', 'error_code' => 'UNAUTHORIZED', 'message' => 'Admin login required'), 401);
    }
}

/* ── Validate upload ── */
if (empty($_FILES['file'])) {
    api_json(array('status' => 'error', 'error_code' => 'BAD_REQUEST', 'message' => 'No file uploaded'), 400);
}

$file = $_FILES['file'];

// Check for upload errors
if ($file['error'] !== UPLOAD_ERR_OK) {
    $errors = array(
        UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload limit',
        UPLOAD_ERR_FORM_SIZE  => 'File exceeds form upload limit',
        UPLOAD_ERR_PARTIAL    => 'File only partially uploaded',
        UPLOAD_ERR_NO_FILE    => 'No file was uploaded',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
        UPLOAD_ERR_EXTENSION  => 'Upload blocked by extension',
    );
    $msg = isset($errors[$file['error']]) ? $errors[$file['error']] : 'Upload error #' . $file['error'];
    api_json(array('status' => 'error', 'error_code' => 'UPLOAD_ERROR', 'message' => $msg), 400);
}

/* ── File validation ── */
$max_size = 10 * 1024 * 1024; // 10MB default
$max_size_setting = get_setting('upload_max_size', '10485760');
$max_size = (int) $max_size_setting;

if ($file['size'] > $max_size) {
    api_json(array('status' => 'error', 'error_code' => 'FILE_TOO_LARGE', 'message' => 'File too large. Max: ' . round($max_size / 1024 / 1024, 1) . 'MB'), 400);
}

// Allowed extensions
$allowed_extensions = array(
    'jpg', 'jpeg', 'png', 'gif', 'webp', 'svg',  // images
    'json', 'txt', 'xml', 'csv',                    // text/data
    'pdf', 'doc', 'docx',                           // documents
    'zip', 'rar', '7z',                             // archives
    'apk', 'xapk', 'obb',                           // android
    'exe', 'dll',                                    // windows
    'ipa',                                           // ios
);

$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $allowed_extensions)) {
    api_json(array('status' => 'error', 'error_code' => 'INVALID_EXTENSION', 'message' => 'Extension not allowed: .' . $ext), 400);
}

// MIME type check
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowed_mimes = array(
    'image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/svg+xml',
    'application/json', 'text/plain', 'text/xml', 'text/csv',
    'application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'application/zip', 'application/x-rar-compressed', 'application/x-7z-compressed',
    'application/vnd.android.package-archive', 'application/octet-stream',
    'application/x-dosexec', 'application/x-msdownload',
);

// Allow if MIME not in blocked list (some files may have uncommon MIME)
$blocked_mimes = array('text/html', 'text/php', 'application/x-php');
if (in_array($mime, $blocked_mimes)) {
    api_json(array('status' => 'error', 'error_code' => 'INVALID_MIME', 'message' => 'MIME type not allowed: ' . $mime), 400);
}

/* ── Save file ── */
$upload_dir = BASE_PATH . '/uploads';
if (!is_dir($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

// Subdirectories by type
$subdir = 'files';
if (strpos($mime, 'image/') === 0) $subdir = 'images';
elseif (in_array($ext, array('apk', 'xapk', 'obb'))) $subdir = 'apps';
elseif (in_array($ext, array('json', 'txt', 'xml'))) $subdir = 'configs';
elseif (in_array($ext, array('zip', 'rar', '7z'))) $subdir = 'archives';

$target_dir = $upload_dir . '/' . $subdir;
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0755, true);
}

// Generate unique filename
$filename = bin2hex(random_bytes(8)) . '.' . $ext;
$filepath = $target_dir . '/' . $filename;
$relative_path = 'uploads/' . $subdir . '/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $filepath)) {
    api_json(array('status' => 'error', 'error_code' => 'UPLOAD_FAILED', 'message' => 'Failed to save file'), 500);
}

/* ── Log activity ── */
log_activity(
    $_SESSION['user_id'] ?? null,
    'file_upload',
    $file['name'],
    json_encode(array(
        'saved_as' => $filename,
        'size' => $file['size'],
        'mime' => $mime,
        'ext' => $ext,
    ))
);

/* ── Return URL ── */
$base_url = get_setting('upload_base_url', APP_URL);

api_json(array(
    'status'     => 'success',
    'message'    => 'File uploaded successfully',
    'filename'   => $filename,
    'original'   => $file['name'],
    'size'       => $file['size'],
    'mime'       => $mime,
    'extension'  => $ext,
    'path'       => $relative_path,
    'url'        => $base_url . '/' . $relative_path,
));
