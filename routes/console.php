
<?php

use App\Models\YearlyReport;
use App\Services\YearEndClosingService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Automatic Year-End Financial Closing
|--------------------------------------------------------------------------
|
| Every January 1 at 12:05 AM, archive the previous financial year.
|
*/

Schedule::call(function () {
    $previousYear = now()->subYear()->year;

    $alreadyClosed = YearlyReport::where('year', $previousYear)
        ->where('is_closed', true)
        ->exists();

    if (!$alreadyClosed) {
        app(YearEndClosingService::class)->closeYear($previousYear);
    }
})
    ->yearlyOn(1, 1, '00:05')
    ->name('year-end-financial-closing')
    ->withoutOverlapping();
