<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'app_name',
        'app_tagline',
        'primary_color',
        'accent_color',
        'sidebar_bg_color',
        'sidebar_text_color',
        'logo_path',
    ];
}
