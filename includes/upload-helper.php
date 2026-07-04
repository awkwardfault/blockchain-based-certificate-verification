<?php
/**
 * Handle a single image file upload.
 *
 * @param string $fieldName  The <input type="file" name="..."> field name.
 * @param string $subfolder  Subfolder under /assets/uploads/ (e.g. 'faculty', 'gallery').
 * @param string|null $existing  Existing stored path to fall back to if no new file is uploaded.
 * @return array ['path' => string|null, 'error' => string|null]
 *               'path' is a site-relative URL path (e.g. /assets/uploads/faculty/xxx.jpg) or null.
 */
function handleImageUpload(string $fieldName, string $subfolder, ?string $existing = null): array {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => $existing, 'error' => null];
    }
    $file = $_FILES[$fieldName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['path' => $existing, 'error' => 'Upload failed (error code ' . $file['error'] . ').'];
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        return ['path' => $existing, 'error' => 'Image must be smaller than 5MB.'];
    }
    $allowedTypes = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!isset($allowedTypes[$mime])) {
        return ['path' => $existing, 'error' => 'Only JPG, PNG, WEBP, or GIF images are allowed.'];
    }
    $ext       = $allowedTypes[$mime];
    $filename  = bin2hex(random_bytes(8)) . '.' . $ext;
    $uploadDir = __DIR__ . '/../assets/uploads/' . $subfolder . '/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    $destPath  = $uploadDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['path' => $existing, 'error' => 'Failed to save uploaded image.'];
    }
    if ($existing && str_starts_with($existing, '/assets/uploads/')) {
        $oldPath = __DIR__ . '/..' . $existing;
        if (is_file($oldPath)) @unlink($oldPath);
    }
    return ['path' => '/assets/uploads/' . $subfolder . '/' . $filename, 'error' => null];
}

/**
 * Handle a PDF or document file upload.
 * Returns ['path'=>string, 'name'=>string, 'error'=>string|null]
 */
function handleFileUpload(string $fieldName, string $subfolder, ?string $existing = null): array {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['path' => $existing, 'name' => null, 'error' => null];
    }
    $file = $_FILES[$fieldName];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['path' => $existing, 'name' => null, 'error' => 'Upload failed (error code ' . $file['error'] . ').'];
    }
    if ($file['size'] > 10 * 1024 * 1024) {
        return ['path' => $existing, 'name' => null, 'error' => 'File must be smaller than 10MB.'];
    }
    $allowedMimes = [
        'application/pdf'  => 'pdf',
        'application/msword' => 'doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
    ];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);
    if (!isset($allowedMimes[$mime])) {
        return ['path' => $existing, 'name' => null, 'error' => 'Only PDF, DOC, or DOCX files are allowed.'];
    }
    $ext       = $allowedMimes[$mime];
    $origName  = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file['name']);
    $filename  = bin2hex(random_bytes(6)) . '_' . $origName;
    $uploadDir = __DIR__ . '/../assets/uploads/' . $subfolder . '/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $filename)) {
        return ['path' => $existing, 'name' => null, 'error' => 'Failed to save file.'];
    }
    if ($existing && str_starts_with($existing, '/assets/uploads/')) {
        $oldPath = __DIR__ . '/..' . $existing;
        if (is_file($oldPath)) @unlink($oldPath);
    }
    return ['path' => '/assets/uploads/' . $subfolder . '/' . $filename, 'name' => $file['name'], 'error' => null];
}
