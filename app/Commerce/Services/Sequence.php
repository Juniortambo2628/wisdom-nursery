<?php

namespace App\Commerce\Services;

use Illuminate\Support\Facades\DB;

/** Running document numbers per kind and year, gap-free, safe when two run at once. */
class Sequence
{
    public static function next(string $key, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $n = DB::transaction(function () use ($key, $year) {
            DB::table('commerce_sequences')->insertOrIgnore(['key' => $key, 'year' => $year, 'last' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $row = DB::table('commerce_sequences')->where(['key' => $key, 'year' => $year])->lockForUpdate()->first();
            $next = $row->last + 1;
            DB::table('commerce_sequences')->where('id', $row->id)->update(['last' => $next, 'updated_at' => now()]);

            return $next;
        });

        $format = config("commerce.numbers.{$key}", strtoupper($key).'-{Y}-{n}');

        return strtr($format, ['{Y}' => (string) $year, '{n}' => str_pad((string) $n, (int) config('commerce.number_padding', 4), '0', STR_PAD_LEFT)]);
    }
}
