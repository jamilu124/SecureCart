<?php

declare(strict_types=1);

/**
 * SecureCart Product Image Service
 *
 * Validates, processes, stores and deletes product images.
 */
final class ProductImage
{
    private const MAX_FILE_SIZE = 5 * 1024 * 1024;

    private const MAX_WIDTH = 6000;
    private const MAX_HEIGHT = 6000;
    private const MAX_PIXELS = 12000000;

    private const ALLOWED_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Upload, validate and re-encode a product image.
     *
     * @return string Stored relative image path.
     */
    public static function upload(array $file): string
    {
        if (
            !isset(
                $file['error'],
                $file['tmp_name'],
                $file['size']
            ) ||
            !is_int($file['error']) ||
            !is_string($file['tmp_name']) ||
            !is_int($file['size'])
        ) {
            throw new RuntimeException('Invalid image upload.');
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Image upload failed.');
        }

        $temporaryFile = $file['tmp_name'];

        if (
            $temporaryFile === '' ||
            !is_uploaded_file($temporaryFile) ||
            !is_file($temporaryFile)
        ) {
            throw new RuntimeException('Invalid uploaded file.');
        }

        $actualSize = filesize($temporaryFile);

        if (
            $actualSize === false ||
            $actualSize <= 0 ||
            $actualSize > self::MAX_FILE_SIZE
        ) {
            throw new RuntimeException(
                'Image must be no larger than 5 MB.'
            );
        }

        // Identify the actual file type.
        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $fileInfo->file($temporaryFile);

        if (
            !is_string($mimeType) ||
            !isset(self::ALLOWED_TYPES[$mimeType])
        ) {
            throw new RuntimeException(
                'Only JPEG, PNG and WebP images are allowed.'
            );
        }

        // Verify the image structure.
        $imageInfo = getimagesize($temporaryFile);

        if (
            $imageInfo === false ||
            !isset($imageInfo['mime'])
        ) {
            throw new RuntimeException('Invalid image file.');
        }

        $width = (int) $imageInfo[0];
        $height = (int) $imageInfo[1];

        if (
            $imageInfo['mime'] !== $mimeType ||
            $width < 1 ||
            $height < 1 ||
            $width > self::MAX_WIDTH ||
            $height > self::MAX_HEIGHT ||
            ($width * $height) > self::MAX_PIXELS
        ) {
            throw new RuntimeException(
                'Invalid image type or dimensions.'
            );
        }

        // Decode the image using GD.
        $imageData = file_get_contents($temporaryFile);

        if ($imageData === false) {
            throw new RuntimeException(
                'Unable to read the uploaded image.'
            );
        }

        $sourceImage = @imagecreatefromstring($imageData);

        unset($imageData);

        if ($sourceImage === false) {
            throw new RuntimeException(
                'The uploaded image could not be processed.'
            );
        }

        $destinationImage = null;
        $temporaryOutput = null;

        try {
            // Confirm decoded dimensions.
            if (
                imagesx($sourceImage) !== $width ||
                imagesy($sourceImage) !== $height
            ) {
                throw new RuntimeException(
                    'Image dimensions could not be verified.'
                );
            }

            $destinationImage = imagecreatetruecolor(
                $width,
                $height
            );

            if ($destinationImage === false) {
                throw new RuntimeException(
                    'Unable to process the image.'
                );
            }

            // Preserve transparency for PNG and WebP.
            if ($mimeType !== 'image/jpeg') {
                imagealphablending($destinationImage, false);
                imagesavealpha($destinationImage, true);

                $transparent = imagecolorallocatealpha(
                    $destinationImage,
                    0,
                    0,
                    0,
                    127
                );

                imagefill(
                    $destinationImage,
                    0,
                    0,
                    $transparent
                );
            } else {
                // JPEG does not support transparency.
                $white = imagecolorallocate(
                    $destinationImage,
                    255,
                    255,
                    255
                );

                imagefill(
                    $destinationImage,
                    0,
                    0,
                    $white
                );
            }

            if (!imagecopy(
                $destinationImage,
                $sourceImage,
                0,
                0,
                0,
                0,
                $width,
                $height
            )) {
                throw new RuntimeException(
                    'Unable to process the image.'
                );
            }

            $uploadDirectory = dirname(__DIR__, 2)
                . '/storage/uploads/products';

            $realDirectory = realpath($uploadDirectory);

            if (
                $realDirectory === false ||
                !is_dir($realDirectory) ||
                !is_writable($realDirectory) ||
                is_link($uploadDirectory)
            ) {
                throw new RuntimeException(
                    'Product image storage is unavailable.'
                );
            }

            $extension = self::ALLOWED_TYPES[$mimeType];

            $filename = bin2hex(random_bytes(32))
                . '.'
                . $extension;

            $destination = $realDirectory
                . DIRECTORY_SEPARATOR
                . $filename;

            // Create a temporary file inside the storage directory.
            $temporaryOutput = tempnam(
                $realDirectory,
                'securecart_'
            );

            if ($temporaryOutput === false) {
                throw new RuntimeException(
                    'Unable to prepare image storage.'
                );
            }

            // Re-encode the image into a clean file.
            $saved = false;

            if ($mimeType === 'image/jpeg') {
                $saved = imagejpeg(
                    $destinationImage,
                    $temporaryOutput,
                    85
                );
            } elseif ($mimeType === 'image/png') {
                $saved = imagepng(
                    $destinationImage,
                    $temporaryOutput,
                    6
                );
            } elseif ($mimeType === 'image/webp') {
                $saved = imagewebp(
                    $destinationImage,
                    $temporaryOutput,
                    85
                );
            }

            if (!$saved) {
                throw new RuntimeException(
                    'Unable to re-encode the product image.'
                );
            }

            if (!rename($temporaryOutput, $destination)) {
                throw new RuntimeException(
                    'Unable to save the processed image.'
                );
            }

            $temporaryOutput = null;

            return 'products/' . $filename;

        } finally {
            if ($sourceImage !== false) {
                imagedestroy($sourceImage);
            }

            if ($destinationImage !== null) {
                imagedestroy($destinationImage);
            }

            if (
                $temporaryOutput !== null &&
                is_file($temporaryOutput)
            ) {
                unlink($temporaryOutput);
            }
        }
    }

    /**
     * Delete a previously uploaded product image.
     */
    public static function delete(?string $storedPath): void
    {
        if ($storedPath === null || $storedPath === '') {
            return;
        }

        if (
            !preg_match(
                '/\Aproducts\/[a-f0-9]{64}\.(jpg|png|webp)\z/',
                $storedPath
            )
        ) {
            throw new RuntimeException(
                'Invalid product image path.'
            );
        }

        $uploadDirectory = dirname(__DIR__, 2)
            . '/storage/uploads/products';

        $realDirectory = realpath($uploadDirectory);

        if (
            $realDirectory === false ||
            !is_dir($realDirectory) ||
            is_link($uploadDirectory)
        ) {
            throw new RuntimeException(
                'Product image storage is unavailable.'
            );
        }

        $filename = basename($storedPath);

        $imagePath = $realDirectory
            . DIRECTORY_SEPARATOR
            . $filename;

        if (is_link($imagePath)) {
            throw new RuntimeException(
                'Invalid product image file.'
            );
        }

        if (is_file($imagePath) && !unlink($imagePath)) {
            throw new RuntimeException(
                'Unable to delete the product image.'
            );
        }
    }

    /**
     * Resolve a stored product image to a verified filesystem path.
     *
     * Returns null when the image does not exist or is invalid.
     */
    public static function getAbsolutePath(?string $storedPath): ?string
    {
        if (
            $storedPath === null ||
            !preg_match(
                '/\Aproducts\/[a-f0-9]{64}\.(jpg|png|webp)\z/',
                $storedPath
            )
        ) {
            return null;
        }

        $uploadDirectory = dirname(__DIR__, 2)
            . '/storage/uploads/products';

        if (is_link($uploadDirectory)) {
            return null;
        }

        $realDirectory = realpath($uploadDirectory);

        if (
            $realDirectory === false ||
            !is_dir($realDirectory)
        ) {
            return null;
        }

        $filename = basename($storedPath);

        $candidate = $realDirectory
            . DIRECTORY_SEPARATOR
            . $filename;

        if (is_link($candidate) || !is_file($candidate)) {
            return null;
        }

        $realFile = realpath($candidate);

        if ($realFile === false) {
            return null;
        }

        // Confirm that the resolved file is directly inside
        // the intended product image directory.
        if (dirname($realFile) !== $realDirectory) {
            return null;
        }

        return $realFile;
    }

}