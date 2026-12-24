<?php
/**
 * KF Digitals 2.0 - Image Upload Endpoint
 * Used by template-editor.js (POST multipart: image=<file>, field=<fieldName>)
 * Returns {success, url} where url is the public path under /uploads/.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

init_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed'], 405);
}

// Any authenticated dashboard user may upload images for template editing.
require_auth_api();

if (empty($_FILES['image']) || !is_uploaded_file($_FILES['image']['tmp_name'])) {
    json_response(['success' => false, 'message' => 'No image uploaded'], 400);
}

$file = $_FILES['image'];

if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    json_response(['success' => false, 'message' => 'Upload failed (code ' . (int) $file['error'] . ')'], 400);
}

if ($file['size'] > MAX_UPLOAD_SIZE) {
    json_response(['success' => false, 'message' => 'Image exceeds ' . (MAX_UPLOAD_SIZE / 1048576) . 'MB limit'], 400);
}

// Validate real MIME type (not client-supplied).
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime  = $finfo->file($file['tmp_name']);
if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
    json_response(['success' => false, 'message' => 'Unsupported image type (' . $mime . ')'], 400);
}

$ext = match ($mime) {
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/gif'  => 'gif',
    'image/webp' => 'webp',
    default      => 'bin',
};

$uploadDir = rtrim(UPLOADS_PATH, '/');
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
    error_log('upload.php: cannot create upload dir ' . $uploadDir);
    json_response(['success' => false, 'message' => 'Storage unavailable'], 500);
}

$filename = bin2hex(random_bytes(16)) . '.' . $ext;
$target   = $uploadDir . '/' . $filename;

if (!move_uploaded_file($file['tmp_name'], $target)) {
    error_log('upload.php: move_uploaded_file failed -> ' . $target);
    json_response(['success' => false, 'message' => 'Could not store image'], 500);
}

@chmod($target, 0644);

// Return the web path. UPLOADS_PATH maps to public/uploads in the CI4 build.
$url = '/uploads/' . $filename;
json_response(['success' => true, 'url' => $url, 'filename' => $filename]);
