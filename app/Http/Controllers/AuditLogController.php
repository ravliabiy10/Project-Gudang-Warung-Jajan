<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    private const PER_HALAMAN = 10;

    public function index(Request $request)
    {
        $filter = $request->validate([
            'cari' => ['nullable', 'string', 'max:255'],
            'entitas' => ['nullable', 'string', 'max:50'],
            'aksi' => ['nullable', 'string', 'max:50'],
            'user_id' => ['nullable', 'exists:users,id'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $dari = $filter['dari'] ?? null;
        $sampai = $filter['sampai'] ?? null;

        if ($dari && $sampai && $sampai < $dari) {
            [$dari, $sampai] = [$sampai, $dari];
        }

        $cari = trim((string) ($filter['cari'] ?? ''));

        $query = AuditLog::query()
            ->with('user')
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($q) use ($cari) {
                    $q->where('deskripsi', 'like', "%{$cari}%")
                        ->orWhere('entitas_id', 'like', "%{$cari}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$cari}%"));
                });
            })
            ->when($filter['entitas'] ?? null, fn ($q, $value) => $q->where('entitas', $value))
            ->when($filter['aksi'] ?? null, fn ($q, $value) => $q->where('aksi', $value))
            ->when($filter['user_id'] ?? null, fn ($q, $value) => $q->where('user_id', $value))
            ->when($dari, fn ($q) => $q->whereDate('created_at', '>=', $dari))
            ->when($sampai, fn ($q) => $q->whereDate('created_at', '<=', $sampai));

        $logs = (clone $query)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_HALAMAN)
            ->withQueryString();

        return view('audit-logs.index', [
            'logs' => $logs,
            'entitasOptions' => AuditLog::distinct()->orderBy('entitas')->pluck('entitas'),
            'aksiOptions' => AuditLog::distinct()->orderBy('aksi')->pluck('aksi'),
            'users' => User::orderBy('name')->get(),
            'cari' => $cari,
            'entitas' => $filter['entitas'] ?? null,
            'aksi' => $filter['aksi'] ?? null,
            'userId' => $filter['user_id'] ?? null,
            'dari' => $dari,
            'sampai' => $sampai,
        ]);
    }
}
