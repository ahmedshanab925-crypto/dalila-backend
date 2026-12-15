<?php

namespace App\Models;

use App\Models\Concerns\HasMediaUrls;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Article extends Model
{
    use HasFactory, HasMediaUrls;

    protected $appends = ['cover_image_url'];

    protected $fillable = [
        'author_id',
        'title',
        'slug',
        'category_tag',
        'cover_image',
        'excerpt',
        'content',
        'is_published',
        'published_at',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'published_at' => 'datetime',
    ];

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function getCoverImageUrlAttribute(): ?string
    {
        return $this->resolvePublicMediaUrl($this->cover_image);
    }

    public function getSafeContentAttribute(): string
    {
        return self::sanitizeHtml($this->content);
    }

    /**
     * Sanitize rich article HTML using a strict tag allowlist with zero attributes.
     */
    public static function sanitizeHtml(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '';
        }

        $allowedTags = ['p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'blockquote'];
        $stripEntirelyTags = ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'noscript', 'template', 'form', 'input', 'textarea', 'select', 'button'];

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div id="dalila-sanitize-root">'.$raw.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('dalila-sanitize-root');
        if (! $root) {
            return e($raw);
        }

        $sanitizeNode = function (\DOMNode $node) use (&$sanitizeNode, $allowedTags, $stripEntirelyTags): string {
            $output = '';
            foreach ($node->childNodes as $child) {
                if ($child instanceof \DOMText) {
                    $output .= htmlspecialchars($child->wholeText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                } elseif ($child instanceof \DOMElement) {
                    $tag = strtolower($child->tagName);
                    if (in_array($tag, $stripEntirelyTags, true)) {
                        continue;
                    }

                    $inner = $sanitizeNode($child);
                    if (in_array($tag, $allowedTags, true)) {
                        $output .= $tag === 'br' ? '<br>' : "<{$tag}>{$inner}</{$tag}>";
                    } else {
                        $output .= $inner;
                    }
                }
            }

            return $output;
        };

        return $sanitizeNode($root);
    }
}
