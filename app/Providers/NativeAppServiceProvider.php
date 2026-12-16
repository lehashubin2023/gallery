<?php

namespace App\Providers;

use Native\Desktop\Contracts\ProvidesPhpIni;
use Native\Desktop\Facades\Window;

class NativeAppServiceProvider implements ProvidesPhpIni
{
    public function boot(): void
    {
        Window::open();
    }

    /** @return array<string, int|string> */
    public function phpIni(): array
    {
        $size = config('gallery.max_image_size_kb');
        $count = config('gallery.max_images_per_pin');

        return [
            'upload_max_filesize' => $size.'K',
            // Let Laravel reject one extra upload instead of silently truncating the list.
            'max_file_uploads' => $count + 1,
            // Allow space for the multipart headers, title and tags.
            'post_max_size' => ($size * $count + 1024).'K',
        ];
    }
}
