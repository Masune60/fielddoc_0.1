<?php

namespace App\Http\Controllers;

use App\Models\Kr;
use App\Models\Pk;
use App\Models\TahapPenagihan;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = Auth::user();
        $canViewKr = $user->can('view kr');
        $canViewPk = $user->can('view pk');
        $canViewTahap = $user->can('view tahap');
        $metrics = [];

        if ($canViewKr) {
            $metrics[] = [
                'label' => 'Total KR Aktif',
                'value' => Kr::whereHas('khs', fn (Builder $query) => $query->where('status_kontrak', 'AKTIF'))->count(),
                'href' => route('kr.index'),
                'color' => 'stat-indigo',
            ];
        }

        if ($canViewPk) {
            $metrics[] = [
                'label' => 'PK Dalam Proses',
                'value' => $this->pksFor($user)->where('status_konstruksi', 'PROSES')->count(),
                'href' => route('pk.index'),
                'color' => 'stat-amber',
            ];
            $metrics[] = [
                'label' => 'PK Selesai 100%',
                'value' => $this->pksFor($user)->where('status_konstruksi', 'SELESAI_100')->count(),
                'href' => route('pk.index'),
                'color' => 'stat-green',
            ];
        }

        $activeStages = $canViewTahap
            ? TahapPenagihan::whereIn('status_penagihan', ['DRAFT', 'DIAJUKAN'])->count()
            : null;

        if ($canViewTahap) {
            $metrics[] = [
                'label' => 'Tahap Penagihan Berjalan',
                'value' => $activeStages,
                'href' => route('tahap.index'),
                'color' => 'stat-blue',
            ];
        }

        return view('dashboard', [
            'user' => $user,
            'canViewKr' => $canViewKr,
            'canViewPk' => $canViewPk,
            'canViewTahap' => $canViewTahap,
            'canCreatePk' => $user->can('create pk'),
            'canManageTahap' => $user->can('manage tahap'),
            'canManageKr' => $user->can('manage kr'),
            'canViewKhs' => $user->can('view khs'),
            'canManageUsers' => $user->can('manage users'),
            'canManageProfile' => $user->can('manage profile'),
            'metrics' => $metrics,
            'activeStages' => $activeStages ?? 0,
        ]);
    }

    private function pksFor(User $user): Builder
    {
        $query = Pk::query();

        return $user->hasRole('worker')
            ? $query->where('worker_id', $user->id)
            : $query;
    }
}
