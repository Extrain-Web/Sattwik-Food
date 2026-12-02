<?php

use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * New site tagline. Only replaces the old default text, so a description the
 * admin has written by hand in Settings is left alone.
 */
return new class extends Migration
{
    private const OLD = 'FAYRO — 100% authentic beauty, skincare and lifestyle products imported directly from the USA and South Korea, delivered across Bangladesh.';

    private const NEW = 'Brings the Quality closer to you';

    public function up(): void
    {
        DB::table('site_settings')
            ->where('key', 'site_description')
            ->where(fn ($q) => $q->where('value', self::OLD)->orWhere('value', 'like', '%100% authentic beauty%'))
            ->update(['value' => self::NEW]);

        SiteSetting::flushCache();
    }

    public function down(): void
    {
        DB::table('site_settings')->where('key', 'site_description')->where('value', self::NEW)->update(['value' => self::OLD]);
        SiteSetting::flushCache();
    }
};
