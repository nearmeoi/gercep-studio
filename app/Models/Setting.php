<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    /** Pengaturan perusahaan beserta nilai bawaannya. */
    public const DEFAULTS = [
        'company_name' => 'Gercep Studio',
        'company_address' => '',
        'company_phone' => '',
        'company_email' => '',
        'company_tax_id' => '',
        'invoice_footer' => 'Terima kasih atas kerja samanya.',
        'invoice_due_days' => '14',
        'leave_quota' => '12',
        'contract_terms' => '',
    ];

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    /**
     * @return array<string, string>
     */
    public static function values(): array
    {
        $stored = static::query()
            ->whereIn('key', array_keys(self::DEFAULTS))
            ->pluck('value', 'key')
            ->map(fn (?string $value): string => (string) $value)
            ->all();

        return $stored + self::DEFAULTS;
    }

    public static function read(string $key): string
    {
        return (string) (static::query()->whereKey($key)->first()?->value ?? self::DEFAULTS[$key] ?? '');
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function write(array $values): void
    {
        foreach (array_intersect_key($values, self::DEFAULTS) as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }
    }
}
