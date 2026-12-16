<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['is_active' => 'boolean', 'show_in_menu' => 'boolean', 'show_on_home' => 'boolean'];

    public function parent() { return $this->belongsTo(Category::class, 'parent_id'); }
    public function children() { return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order')->orderBy('id'); }
    public function products() { return $this->belongsToMany(Product::class, 'category_product'); }

    /** Root (main) category of this one. */
    public function root(): Category
    {
        if (! $this->path) return $this;
        $rootId = (int) explode('/', $this->path)[0];
        return $rootId === $this->id ? $this : (Category::find($rootId) ?? $this);
    }

    /** IDs of this category and every category below it (uses the materialised path). */
    public function subtreeIds(): array
    {
        return Category::where('id', $this->id)->orWhere('path', 'like', $this->path.'/%')->pluck('id')->all();
    }

    public function getImageUrlAttribute(): string
    {
        return asset($this->image ?: 'assets/img/cat-'.$this->root()->slug.'.webp');
    }
}
