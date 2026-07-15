<?php
/**
 * includes/upload_helpers.php
 *
 * Validates and stores an uploaded employee photo. Checks are layered:
 * upload error code, file size, real MIME type (via finfo — not the
 * client-supplied one, which can be spoofed), and extension. Only after
 * all of those pass does the file get moved into /uploads/photos with a
 * freshly generated name (never the original filename, which could
 * contain path traversal characters or collide with another file).
 */

declare(strict_types=1);

/**
 * @return array{success: bool, filename?: string, error?: string}
 */
function handle_photo_upload(array $file): array
{
    // No file selected is not an error — photo is optional.
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'filename' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload failed (error code ' . $file['error'] . ').'];
    }

    if ($file['size'] > UPLOAD_MAX_BYTES) {
        $maxMb = round(UPLOAD_MAX_BYTES / 1024 / 1024, 1);
        return ['success' => false, 'error' => "Photo is too large. Maximum size is {$maxMb}MB."];
    }

    // Check the file's actual content type, not the client-supplied
    // Content-Type header (which is trivial to fake).
    $finfo    = new finfo(FILEINFO_MIME_TYPE);
    $realMime = $finfo->file($file['tmp_name']);

    if (!in_array($realMime, UPLOAD_ALLOWED_MIME, true)) {
        return ['success' => false, 'error' => 'Photo must be a JPEG, PNG, or WebP image.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, UPLOAD_ALLOWED_EXT, true)) {
        return ['success' => false, 'error' => 'Unrecognized file extension.'];
    }

    // Confirm it's actually a readable image (catches corrupted files
    // and anything that merely spoofed its MIME type at the byte level).
    if (@getimagesize($file['tmp_name']) === false) {
        return ['success' => false, 'error' => 'File does not appear to be a valid image.'];
    }

    // Generate a random filename — never trust or reuse the original.
    $filename = bin2hex(random_bytes(16)) . '.' . $ext;
    $destination = UPLOAD_PATH . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'error' => 'Could not save the uploaded photo.'];
    }

    chmod($destination, 0644);

    return ['success' => true, 'filename' => $filename];
}

/** Deletes a previously uploaded photo file, if it exists. Safe to call with null. */
function delete_photo_file(?string $filename): void
{
    if (!$filename) {
        return;
    }

    $path = UPLOAD_PATH . '/' . basename($filename); // basename() blocks path traversal
    if (is_file($path)) {
        unlink($path);
    }
}
