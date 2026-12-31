<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Page extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'is_home',
        'file_name',
        'is_published',
        'include_in_sitemap',
    ];

    protected $casts = [
        'is_home' => 'boolean',
        'is_published' => 'boolean',
        'include_in_sitemap' => 'boolean',
    ];

    public function filePath(): string
    {
        return base_path('pages' . DIRECTORY_SEPARATOR . $this->file_name);
    }

    public function publicUrl(): string
    {
        return $this->is_home ? url('/') : url('/' . $this->slug);
    }
}
