<?php

namespace App\Models;

use App\Support\ColoringPages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One illustrated coloring page (/coloring-pages/{category}/{slug}/). Planned in resources/coloring/plan.php. Its picture
 * is our own line art (source 'art': an SVG in resources/coloring/art, published by ColoringPages::sync()) or, when that
 * path is switched on, one drawn by the image model (App\Ai\ColoringArtist) and approved by a person in /desk (D42).
 */
class ColoringPage extends Model
{
    public const STATUSES = ['planned' => 'পরিকল্পনায়', 'drawn' => 'আঁকা হয়েছে, দেখার অপেক্ষায়', 'approved' => 'প্রকাশিত', 'rejected' => 'বাদ'];   // rejected: also a picture an admin has hidden

    public const AGES = ['2-4', '4-6', '6-8', '8-10', '10+'];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['queued_at' => 'datetime', 'drawn_at' => 'datetime', 'approved_at' => 'datetime', 'cost_usd' => 'float'];
    }

    /** What readers may see: approved, with a picture. */
    public function scopeApproved(Builder $q): Builder
    {
        return $q->where('status', 'approved')->whereNotNull('image_path');
    }

    public function scopePlanned(Builder $q): Builder
    {
        return $q->where('status', 'planned');
    }

    /** Drawn and waiting for a person to look. */
    public function scopeDrawn(Builder $q): Builder
    {
        return $q->where('status', 'drawn');
    }

    public function scopeInCategory(Builder $q, string $category): Builder
    {
        return $q->where('category', $category);
    }

    /** Planned rows the draw job may take by itself: not tried three times already (D273: no paid work repeated for nothing). */
    public function scopeDrawable(Builder $q): Builder
    {
        return $q->where('status', 'planned')->where('attempts', '<', 3);
    }

    /** The owner's click (D42): the picture becomes public. Only a row with a picture can be approved. */
    public function approve(?int $by = null): bool
    {
        if (! $this->image_path || ! is_file(public_path($this->image_path))) {
            return false;
        }
        $this->forceFill(['status' => 'approved', 'approved_by' => $by, 'approved_at' => now(), 'note' => null, 'queued_at' => null])->save();
        AuditLog::record('coloring.approved', $this, ['slug' => $this->slug]);

        return true;
    }

    /** Turned down by a person: it leaves the site (if it was on it) and is not drawn again by itself (D273). */
    public function reject(): void
    {
        $was = $this->status;
        $this->forceFill(['status' => 'rejected', 'approved_by' => null, 'approved_at' => null, 'queued_at' => null])->save();
        AuditLog::record('coloring.rejected', $this, ['slug' => $this->slug, 'was' => $was]);
    }

    /** "Draw (again)": on the list for the scheduler. An approved picture is taken off the site first: its replacement needs its own approval. */
    public function queue(): void
    {
        $this->forceFill(['queued_at' => now(), 'status' => $this->status === 'approved' ? 'drawn' : $this->status, 'approved_by' => null, 'approved_at' => null])->save();
    }

    public function url(): string
    {
        return ColoringPages::url($this->category, $this->slug);
    }

    /** "Elephant Coloring Page" → "Elephant" */
    public function name(): string
    {
        return trim((string) preg_replace('/\s+coloring page$/i', '', $this->title));
    }

    public function isArt(): bool
    {
        return $this->source === 'art';
    }

    /** The picture's own address: the SVG (our line art) or the print PNG (image model), or null. */
    public function png(): ?string
    {
        return $this->image_path ? asset($this->image_path).($this->version ? '?v='.$this->version : '') : null;
    }

    /** The picture for the screen at about this width (400 or 900). Line art is one SVG at every size. */
    public function webp(int $width): ?string
    {
        if (! $this->image_path || $this->isArt()) {
            return $this->png();
        }
        $v = ColoringPages::variant($this->image_path, $width);

        return asset(is_file(public_path($v)) ? $v : $this->image_path);
    }

    /** The share picture (1200 x 630) or the pin (1000 x 1500) made by scripts/make-coloring-share.cjs, or null when not made yet. */
    public function shareImage(string $kind = 'share'): ?string
    {
        $file = ColoringPages::$shareDir.'/'.$this->slug.'-'.$kind.'.jpg';

        return is_file(public_path($file)) ? asset($file) : null;
    }

    /** "Elephant coloring page: a friendly elephant…, black and white line drawing to print" */
    public function alt(): string
    {
        return $this->name().' coloring page: '.rtrim($this->subject, '. ').', black and white line drawing to print';
    }

    public function ageLabel(): string
    {
        return $this->age_band === '10+' ? 'Ages 10 and up' : 'Ages '.str_replace('-', ' to ', $this->age_band);
    }
}
