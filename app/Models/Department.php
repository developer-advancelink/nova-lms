<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * A department, now a row rather than a case of an enum.
 *
 * The surface is deliberately the one App\Enums\Department had — cases(),
 * values(), tryFromValue(), and ->value, ->label(), ->shortLabel(),
 * ->pillClasses() on an instance — so the ten places that consumed the enum
 * did not have to change shape when the source moved to the database. That
 * is the whole point: the department boundary is this app's security
 * boundary, and the less of it that moved, the less of it could break.
 *
 * `users.department` and `courses.department` still hold the CODE. This model
 * resolves a code to its name and colours; it is not what scopes a query.
 */
class Department extends Model
{
    protected $fillable = ['code', 'name', 'accent', 'position'];

    /**
     * Written out rather than built from the stored value, because Tailwind
     * only generates classes it can find spelled in the source. The config's
     * content list globs this directory precisely so this array is seen — a
     * class assembled from a database value at runtime would never exist in
     * the stylesheet.
     *
     * An institution picks an accent per department; adding one here is what
     * makes it available, and that is a deliberate step rather than a free
     * text colour field that silently renders unstyled.
     *
     * @var array<string, array{pill: string, stripe: string}>
     */
    private const ACCENTS = [
        'sky'     => ['pill' => 'bg-sky-50 text-sky-700',         'stripe' => 'bg-sky-200'],
        'emerald' => ['pill' => 'bg-emerald-50 text-emerald-700', 'stripe' => 'bg-emerald-200'],
        'violet'  => ['pill' => 'bg-violet-50 text-violet-700',   'stripe' => 'bg-violet-200'],
        'amber'   => ['pill' => 'bg-amber-50 text-amber-700',     'stripe' => 'bg-amber-200'],
        'rose'    => ['pill' => 'bg-rose-50 text-rose-700',       'stripe' => 'bg-rose-200'],
        'cyan'    => ['pill' => 'bg-cyan-50 text-cyan-700',       'stripe' => 'bg-cyan-200'],
        'slate'   => ['pill' => 'bg-slate-100 text-slate-600',    'stripe' => 'bg-slate-200'],
    ];

    /**
     * The set, read once per request.
     *
     * Without this, every pill on a listing of twenty-five accounts is its
     * own query. Tests share a process and RefreshDatabase empties the table
     * between them, so Tests\TestCase clears this in setUp — a stale list
     * surviving into the next test would be a genuinely confusing failure.
     */
    private static ?Collection $all = null;

    public static function forgetCached(): void
    {
        self::$all = null;
    }

    protected static function booted(): void
    {
        // Anything that writes a department invalidates the cached list,
        // including the seeders.
        static::saved(fn () => self::forgetCached());
        static::deleted(fn () => self::forgetCached());
    }

    /**
     * Not an override of Model::all(): that takes a column list and is
     * expected to hit the database every time, and quietly changing either
     * of those for every caller of a core method is how surprises start.
     *
     * @return Collection<int, self>
     */
    public static function cached(): Collection
    {
        return self::$all ??= static::query()
            ->orderBy('position')
            ->orderBy('code')
            ->get();
    }

    /**
     * Named for what it replaced, so the call sites read unchanged.
     *
     * @return array<int, self>
     */
    public static function cases(): array
    {
        return self::cached()->values()->all();
    }

    /**
     * Codes, for Rule::in() and the admin form allow-lists.
     *
     * @return array<int, string>
     */
    public static function values(): array
    {
        return self::cached()->pluck('code')->all();
    }

    /**
     * Resolve a stored code, or null if it is absent or unknown. Null is an
     * ordinary state — an admin belongs to no department — not an error.
     */
    public static function tryFromValue(?string $value): ?self
    {
        if ($value === null || $value === '') {
            return null;
        }

        return self::cached()->firstWhere('code', $value);
    }

    /**
     * The enum exposed its code as ->value and plenty of Blade still reads
     * that, so the name is kept rather than renamed across the views.
     */
    public function getValueAttribute(): string
    {
        return $this->code;
    }

    /** The full name, for dropdowns and headings. */
    public function label(): string
    {
        return $this->name;
    }

    /** The short name, for table pills where space is tight. */
    public function shortLabel(): string
    {
        return $this->code;
    }

    public function pillClasses(): string
    {
        return (self::ACCENTS[$this->accent] ?? self::ACCENTS['slate'])['pill'];
    }

    /**
     * The band across the top of a department card. Was a hardcoded ternary
     * on 'SPT' in two views, which quietly meant every department that was
     * not SPT was green.
     */
    public function stripeClasses(): string
    {
        return (self::ACCENTS[$this->accent] ?? self::ACCENTS['slate'])['stripe'];
    }

    public function users()
    {
        return $this->hasMany(User::class, 'department', 'code');
    }

    public function courses()
    {
        return $this->hasMany(Course::class, 'department', 'code');
    }
}
