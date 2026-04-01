<?php
class Upload {
    public static function image(string $fieldName, string $destDir): ?string {
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) return null;
        $f = $_FILES[$fieldName];

        // Validate file size
        if ($f['size'] > 3 * 1024 * 1024) { // 3MB
            throw new RuntimeException('Image too large (max 3MB)');
        }

        // Validate MIME type
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $f['tmp_name']);
        finfo_close($finfo);
        $allowed = [
            'image/jpeg' => '.jpg',
            'image/png' => '.png',
            'image/webp' => '.webp'
        ];
        if (!isset($allowed[$mime])) {
            throw new RuntimeException('Invalid image type');
        }

        // Generate unique filename
        $basename = bin2hex(random_bytes(8)) . $allowed[$mime];

        // Move uploaded file to a temporary location for processing
        $tempPath = $f['tmp_name'];

        // Image processing (resize and crop to square)
        $targetWidth = 150; // Target width for profile picture
        $targetHeight = 150; // Target height for profile picture

        $imageBinary = null;
        if (self::canProcessWithGd($mime)) {
            [$width, $height] = getimagesize($tempPath);
            $sourceImage = null;

            switch ($mime) {
                case 'image/jpeg':
                    $sourceImage = imagecreatefromjpeg($tempPath);
                    break;
                case 'image/png':
                    $sourceImage = imagecreatefrompng($tempPath);
                    break;
                case 'image/webp':
                    $sourceImage = imagecreatefromwebp($tempPath);
                    break;
                default:
                    throw new RuntimeException('Unsupported image format for processing.');
            }

            if (!$sourceImage) {
                throw new RuntimeException('Failed to load image for processing.');
            }

            // Calculate crop dimensions to make it square (center crop)
            $cropWidth = $width;
            $cropHeight = $height;
            $offsetX = 0;
            $offsetY = 0;

            if ($width > $height) {
                $cropWidth = $height;
                $offsetX = ($width - $height) / 2;
            } elseif ($height > $width) {
                $cropHeight = $width;
                $offsetY = ($height - $width) / 2;
            }

            // Create a new true color image with the target dimensions
            $newImage = imagecreatetruecolor($targetWidth, $targetHeight);

            // Preserve transparency for PNG and WebP
            if ($mime === 'image/png' || $mime === 'image/webp') {
                imagealphablending($newImage, false);
                imagesavealpha($newImage, true);
                $transparent = imagecolorallocatealpha($newImage, 255, 255, 255, 127);
                imagefilledrectangle($newImage, 0, 0, $targetWidth, $targetHeight, $transparent);
            }

            // Resample and crop the image
            imagecopyresampled(
                $newImage,
                $sourceImage,
                0,
                0,
                $offsetX,
                $offsetY,
                $targetWidth,
                $targetHeight,
                $cropWidth,
                $cropHeight
            );

            $imageBinary = self::renderImageBinary($newImage, $mime);

            imagedestroy($sourceImage);
            imagedestroy($newImage);
        } else {
            $imageBinary = file_get_contents($tempPath);
        }

        if ($imageBinary === null) {
            throw new RuntimeException('Failed to save processed image');
        }

        if (defined('DB_DRIVER') && in_array(strtolower((string)DB_DRIVER), ['pgsql', 'postgres', 'postgresql'], true)) {
            return self::storeInDatabase($basename, $mime, $imageBinary);
        }

        // Ensure destination directory exists
        if (!is_dir($destDir)) { mkdir($destDir, 0775, true); }
        $dest = rtrim($destDir, '/') . '/' . $basename;
        if (file_put_contents($dest, $imageBinary) === false) {
            throw new RuntimeException('Failed to write image to uploads directory');
        }

        return 'uploads/' . $basename; // relative public path
    }

    private static function renderImageBinary(GdImage $image, string $mime): ?string
    {
        ob_start();
        $saveSuccess = false;
        switch ($mime) {
            case 'image/jpeg':
                $saveSuccess = imagejpeg($image, null, 90);
                break;
            case 'image/png':
                $saveSuccess = imagepng($image, null, 9);
                break;
            case 'image/webp':
                $saveSuccess = imagewebp($image, null, 90);
                break;
        }

        $binary = ob_get_clean();
        if (!$saveSuccess || $binary === false) {
            return null;
        }

        return $binary;
    }

    private static function canProcessWithGd(string $mime): bool
    {
        return match ($mime) {
            'image/jpeg' => function_exists('imagecreatefromjpeg'),
            'image/png' => function_exists('imagecreatefrompng'),
            'image/webp' => function_exists('imagecreatefromwebp'),
            default => false,
        };
    }

    private static function storeInDatabase(string $basename, string $mime, string $binary): string
    {
        $db = Db::get();
        $assetKey = $basename;
        $stmt = $db->prepare(
            "INSERT INTO uploaded_assets (asset_key, mime_type, content, created_at)
             VALUES (:asset_key, :mime_type, :content, :created_at)"
        );
        $stmt->bindValue(':asset_key', $assetKey);
        $stmt->bindValue(':mime_type', $mime);
        $stmt->bindValue(':content', $binary, PDO::PARAM_LOB);
        $stmt->bindValue(':created_at', Db::currentTimestamp());
        $stmt->execute();

        return 'media.php?path=' . rawurlencode($assetKey);
    }
}
