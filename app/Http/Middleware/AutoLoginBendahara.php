<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AutoLoginBendahara
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            try {
                $bendahara = $this->findOrInitializeBendahara();

                if ($bendahara) {
                    Auth::login($bendahara);
                }
            } catch (\Throwable $e) {
                Log::error('AutoLoginBendahara gagal: ' . $e->getMessage(), [
                    'exception' => $e,
                ]);

                abort(503, 'Koneksi database portal keuangan bermasalah: ' . $e->getMessage());
            }
        }

        $currentUser = Auth::user();
        if ($currentUser && $currentUser->name === 'Hj. Siti Rahmawati, S.E.') {
            $currentUser->update(['name' => 'Asep Suryadi']);
        }

        return $next($request);
    }

    private function findOrInitializeBendahara(): ?User
    {
        try {
            $bendahara = User::where('role', 'bendahara')
                ->where('is_active', true)
                ->orderBy('id')
                ->first();
        } catch (QueryException $e) {
            // Jika tabel users belum dibuat pada database baru, jalankan migrasi & seeder otomatis
            Artisan::call('migrate', ['--force' => true]);
            Artisan::call('db:seed', ['--force' => true]);

            $bendahara = User::where('role', 'bendahara')
                ->where('is_active', true)
                ->orderBy('id')
                ->first();
        }

        if (! $bendahara) {
            Artisan::call('db:seed', ['--force' => true]);

            $bendahara = User::where('role', 'bendahara')
                ->where('is_active', true)
                ->orderBy('id')
                ->first();
        }

        if ($bendahara && $bendahara->name === 'Hj. Siti Rahmawati, S.E.') {
            $bendahara->update(['name' => 'Asep Suryadi']);
        }

        return $bendahara;
    }
}
