<?php

namespace App\Services\Homepage;

use App\Models\HomepageBlock;

class BannerService
{
    public function content(): array
    {
        return ['text' => HomepageBlock::where('type', 'banner')->firstOrFail()->banner_content];
    }
}
