<?php
// ==================== image uploads from the admin panel (stored in /uploads)

// Saves one uploaded image and returns its web path (e.g. "uploads/content/ab12.jpg").
// $file is one entry of $_FILES (name, tmp_name, error, size). Returns null when no file
// was chosen; throws RuntimeException with a message for the admin otherwise.
// Accepts JPG, PNG and WebP up to 4 MB.
function save_uploaded_image($file, $folder)
{
    if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
            ? 'The image is too large. Please upload one under 4 MB.'
            : 'The image could not be uploaded. Please try again.');
    }
    if ($file['size'] > 4 * 1024 * 1024) {
        throw new RuntimeException('The image is too large. Please upload one under 4 MB.');
    }
    $info = @getimagesize($file['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]])) {
        throw new RuntimeException('Please upload a JPG, PNG or WebP image.');
    }
    $folder = preg_replace('/[^a-z0-9-]/', '', $folder);
    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir) && !mkdir($dir, 0775, true)) {
        throw new RuntimeException('The uploads folder could not be created.');
    }
    $name = bin2hex(random_bytes(8)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('The image could not be saved.');
    }
    return 'uploads/' . $folder . '/' . $name;
}

// Removes an image that was uploaded through the admin. The site's own images in
// assets/ are never deleted.
function delete_uploaded_image($path)
{
    if (preg_match('~^uploads/[a-z0-9-]+/[a-f0-9]{16}\.(jpg|png|webp)$~', (string) $path)) {
        $full = __DIR__ . '/../' . $path;
        if (is_file($full)) {
            @unlink($full);
        }
    }
}
