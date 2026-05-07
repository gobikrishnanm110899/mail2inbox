<?php

namespace App\Helpers;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class FileHelper
{
    public static function ensureDirectory(string $path): string
    {
        File::ensureDirectoryExists($path);

        return $path;
    }

    public static function makeSafeFileName(string $originalName): string
    {
        $name = pathinfo($originalName, PATHINFO_FILENAME);
        $extension = pathinfo($originalName, PATHINFO_EXTENSION);
        $slug = Str::slug($name);

        if ($slug === '') {
            $slug = 'file';
        }

        $suffix = now()->format('YmdHis').'-'.Str::lower(Str::random(6));

        return $slug.'-'.$suffix.($extension ? '.'.$extension : '');
    }
}