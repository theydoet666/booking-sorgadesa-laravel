<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class ActivityLogController extends Controller
{
    public function index(Request $request): JsonResponse|RedirectResponse
    {
        Gate::authorize('view-logs');

        if (! $request->expectsJson()) {
            return redirect()->route('admin.settings.index', array_merge(['tab' => 'log'], $request->query()));
        }

        $latestIds = LogAktivitas::query()->latest('id')->limit(250)->pluck('id');
        $query = LogAktivitas::query()->whereIn('id', $latestIds)->latest('id');

        $pengguna = trim((string) $request->query('pengguna', ''));
        $kategori = trim((string) $request->query('kategori', ''));
        $q = trim((string) $request->query('q', ''));

        if ($pengguna !== '') {
            $query->where('user_nama', $pengguna);
        }
        if ($kategori !== '') {
            $query->where('kategori', $kategori);
        }
        if ($q !== '') {
            $query->where(function ($sub) use ($q): void {
                $sub->where('aksi', 'like', "%{$q}%")
                    ->orWhere('detail', 'like', "%{$q}%")
                    ->orWhere('user_nama', 'like', "%{$q}%");
            });
        }

        return response()->json($query->paginate(12)->withQueryString());
    }
}
