<?php

namespace App\Traits;

use App\Helpers\FileHelper;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

trait HasUploads
{
    protected function storePublicUpload(UploadedFile $file, string $directory = 'excel', ?int $targetBytes = null, array $imageOptions = []): string
    {
        $targetDirectory = FileHelper::ensureDirectory(public_path('uploads/'.$directory));
        $sourcePath = $file->getRealPath() ?: $file->getPathname();

        if (! $sourcePath || ! is_file($sourcePath)) {
            throw new FileException('Uploaded file is not available anymore. Please upload it again.');
        }

        $fileName = FileHelper::makeSafeFileName($file->getClientOriginalName());
        $targetPath = $targetDirectory.DIRECTORY_SEPARATOR.$fileName;
        $this->copyUploadToPath($sourcePath, $targetPath);

        return 'uploads/'.$directory.'/'.$fileName;
    }

    protected function storePublicBase64Image(string $dataUri, string $directory, string $baseName = 'image'): string
    {
        $targetDirectory = FileHelper::ensureDirectory(public_path('uploads/'.$directory));
        $dataUri = trim($dataUri);

        if ($dataUri === '') {
            throw new FileException('Processed image data is empty.');
        }

        if (! preg_match('/^data:image\/[a-zA-Z0-9.+-]+;base64,(.+)$/', $dataUri, $matches)) {
            throw new FileException('Processed image data is not valid.');
        }

        $binary = base64_decode($matches[1], true);

        if ($binary === false || $binary === '') {
            throw new FileException('Processed image data could not be decoded.');
        }

        $fileName = FileHelper::makeSafeFileName($baseName.'.jpg');
        $fileName = pathinfo($fileName, PATHINFO_FILENAME).'.jpg';
        $targetPath = $targetDirectory.DIRECTORY_SEPARATOR.$fileName;

        if (@file_put_contents($targetPath, $binary) === false) {
            throw new FileException('Could not save the processed image to the public directory.');
        }

        return 'uploads/'.$directory.'/'.$fileName;
    }

    protected function copyUploadToPath(string $sourcePath, string $targetPath): void
    {
        $input = @fopen($sourcePath, 'rb');
        $output = @fopen($targetPath, 'wb');

        if (! $input || ! $output) {
            if (is_resource($input)) {
                fclose($input);
            }

            if (is_resource($output)) {
                fclose($output);
            }

            throw new FileException('Could not save the uploaded file to the public directory.');
        }

        stream_copy_to_stream($input, $output);
        fclose($input);
        fclose($output);
    }
}