<?php

use App\Http\Controllers\ClientCsvController;
use App\Http\Controllers\MobileAppController;
use App\Livewire\Campaigns\Index as CampaignsIndex;
use App\Livewire\Clients\Index as ClientsIndex;
use App\Livewire\Clients\Show as ClientsShow;
use App\Livewire\Communications\Index as CommunicationsIndex;
use App\Livewire\FollowUps\Index as FollowUpsIndex;
use App\Livewire\Masters\Index as MastersIndex;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Livewire\Settings\Index as SettingsIndex;
use App\Livewire\Templates\Index as TemplatesIndex;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Public Mobile App Download & Web Portal App Page
Route::get('/app', [MobileAppController::class, 'portal'])->name('app.portal');
Route::get('/download-app', [MobileAppController::class, 'download'])->name('app.download');

Route::get('/keep-alive', function () {
    return response()->json([
        'authenticated' => auth()->check(),
        'csrf_token' => csrf_token(),
    ]);
})->name('session.keep-alive');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::middleware(['auth'])->group(function () {
    Route::get('/clients', ClientsIndex::class)->name('clients.index');
    Route::get('/clients/export', [ClientCsvController::class, 'export'])->name('clients.export');
    Route::get('/clients/import-template', [ClientCsvController::class, 'template'])->name('clients.template');
    Route::get('/clients/{client}', ClientsShow::class)->name('clients.show');
    Route::get('/follow-ups', FollowUpsIndex::class)->name('follow-ups.index');
    Route::get('/communications', CommunicationsIndex::class)->name('communications.index');
    Route::get('/templates', TemplatesIndex::class)->name('templates.index');
    Route::get('/campaigns', CampaignsIndex::class)->name('campaigns.index');
    Route::get('/reports', ReportsIndex::class)->name('reports.index');
    Route::get('/masters', MastersIndex::class)->name('masters.index');
    Route::get('/settings', SettingsIndex::class)->name('settings.index');

    Route::get('/git-info', function () {
        $basePath = base_path();

        $branch = trim(Process::path($basePath)->run('git -c safe.directory=* rev-parse --abbrev-ref HEAD')->output()) ?: 'N/A';
        $commit = trim(Process::path($basePath)->run('git -c safe.directory=* log -1 --format="%h - %s (%cr)"')->output()) ?: 'N/A';
        $remote = trim(Process::path($basePath)->run('git -c safe.directory=* config --get remote.origin.url')->output()) ?: 'No remote configured';
        $status = trim(Process::path($basePath)->run('git -c safe.directory=* status -s')->output());

        return response()->json([
            'status' => true,
            'branch' => $branch,
            'commit' => $commit,
            'remote' => $remote,
            'clean' => $status === '',
            'changes' => $status ?: 'Working tree clean',
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'timezone' => config('app.timezone'),
            'timestamp' => now()->format('d M Y, h:i:s A'),
        ]);
    })->name('git.info');

    Route::post('/git-update', function () {
        $basePath = base_path();
        $logs = [];

        $branch = trim(Process::path($basePath)->run('git -c safe.directory=* -c core.fileMode=false rev-parse --abbrev-ref HEAD')->output()) ?: 'main';
        $logs[] = '$ git fetch origin && git reset --hard origin/' . $branch;
        Process::path($basePath)->run("git -c safe.directory=* -c core.fileMode=false fetch origin {$branch} 2>&1");
        $pull = Process::path($basePath)->run("git -c safe.directory=* -c core.fileMode=false reset --hard origin/{$branch} 2>&1");
        $logs[] = trim($pull->output()) ?: 'Already up to date.';

        $logs[] = "\n$ php artisan migrate --force";
        Artisan::call('migrate', ['--force' => true]);
        $logs[] = trim(Artisan::output()) ?: 'Nothing to migrate.';

        $logs[] = "\n$ php artisan optimize:clear";
        Artisan::call('optimize:clear');
        $logs[] = trim(Artisan::output()) ?: 'Caches cleared successfully.';

        return response()->json([
            'status' => $pull->successful(),
            'output' => implode("\n", $logs),
            'timestamp' => now()->format('d M Y, h:i:s A'),
        ]);
    })->name('git.update');
});

require __DIR__.'/auth.php';
