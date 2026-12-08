<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class BlogArticleSource extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];
    protected function casts(): array
    {
        return ['published_on' => 'date', 'accessed_on' => 'date'];
    }
    public function safeUrl(): ?string
    {
        $url = (string) $this->url;
        return filter_var($url, FILTER_VALIDATE_URL) && in_array(strtolower(parse_url($url, PHP_URL_SCHEME) ?? ''), ['http', 'https'], true) ? $url : null;
    }
}
