<x-app-layout>
    <div class="dashboard" x-data="{ sidebarOpen: false }">
        <button
            x-show="sidebarOpen"
            x-transition.opacity
            x-cloak
            @click="sidebarOpen = false"
            class="dashboard-overlay"
            aria-label="Tutup menu navigasi"
        ></button>

        <aside class="dashboard-sidebar" :class="{ 'dashboard-sidebar-open': sidebarOpen }">
            <a href="{{ route('dashboard') }}" class="dashboard-brand">
                <span class="dashboard-brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M5 4.75A1.75 1.75 0 0 1 6.75 3h10.5A1.75 1.75 0 0 1 19 4.75v14.5A1.75 1.75 0 0 1 17.25 21H6.75A1.75 1.75 0 0 1 5 19.25V4.75Z" stroke="currentColor" stroke-width="1.7"/><path d="M8.5 8h7M8.5 12h7m-7 4h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                </span>
                <span>
                    <strong>FieldDoc</strong>
                    <small>Operasional lapangan</small>
                </span>
                <button type="button" class="dashboard-sidebar-close" @click.prevent="sidebarOpen = false" aria-label="Tutup menu">
                    <svg viewBox="0 0 24 24" fill="none"><path d="m6 6 12 12M18 6 6 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                </button>
            </a>

            <div class="dashboard-nav-label">MENU UTAMA</div>
            <nav class="dashboard-nav" aria-label="Navigasi utama">
                <a href="{{ route('dashboard') }}" class="dashboard-nav-link is-active" aria-current="page">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 4h6v7H4V4Zm10 0h6v4h-6V4ZM14 12h6v8h-6v-8ZM4 15h6v5H4v-5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                    <span>Dashboard</span>
                </a>
                @if ($canViewPk)
                    <a href="{{ route('pk.index') }}" class="dashboard-nav-link">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5v-9Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="m4.5 7.75 7.5 4.5 7.5-4.5M12 12.5V21" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/></svg>
                        <span>Daftar PK</span>
                    </a>
                @endif
                @if ($canViewKr)
                    <a href="{{ route('kr.index') }}" class="dashboard-nav-link">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8M8 12h8m-8 4h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span>KR (Kontrak Rinci)</span>
                    </a>
                @endif
                @if ($canViewTahap)
                    <a href="{{ route('tahap.index') }}" class="dashboard-nav-link">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 3.75h7l5 5v11.5H7a2 2 0 0 1-2-2v-12.5a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M14 4v5h5M9 13h6m-6 4h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        <span>Tahap Penagihan</span>
                        @if ($activeStages > 0)
                            <span class="dashboard-nav-count">{{ $activeStages }}</span>
                        @endif
                    </a>
                @endif
                @if ($canViewKhs)
                    <div class="dashboard-nav-label dashboard-nav-label-spaced">MASTER DATA</div>
                    <a href="{{ route('khs.index') }}" class="dashboard-nav-link">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v16H6.5A2.5 2.5 0 0 0 4 21.5v-16Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M4 17.5A2.5 2.5 0 0 1 6.5 15H20M8 7h7" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                        <span>Master KHS</span>
                    </a>
                @endif
                @if ($canManageUsers)
                    <div class="dashboard-nav-label dashboard-nav-label-spaced">PENGATURAN</div>
                    <a href="{{ route('users.index') }}" class="dashboard-nav-link">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M16 20v-1.5a4.5 4.5 0 0 0-4.5-4.5h-4A4.5 4.5 0 0 0 3 18.5V20m15-11a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM9.5 10a3.5 3.5 0 1 1 0-7 3.5 3.5 0 0 1 0 7Zm9 4a4.5 4.5 0 0 1 2.5 4v2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                        <span>Management User</span>
                    </a>
                @endif
            </nav>

            <div class="dashboard-sidebar-bottom">
                <div class="dashboard-sidebar-user">
                    <span class="dashboard-avatar">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->nama_lengkap, 0, 1)) }}</span>
                    <span class="dashboard-sidebar-user-copy">
                        <strong>{{ $user->nama_lengkap }}</strong>
                        <small>{{ $user->getRoleNames()->first() ?? 'Pengguna' }}</small>
                    </span>
                    @if ($canManageProfile)
                        <a href="{{ route('profile.edit') }}" class="dashboard-user-settings" aria-label="Pengaturan profil">
                            <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.7"/><path d="m19.4 15 .1.1a1.7 1.7 0 1 1-2.4 2.4l-.1-.1a1.7 1.7 0 0 0-2.9 1.2v.2a1.7 1.7 0 1 1-3.4 0v-.2a1.7 1.7 0 0 0-2.9-1.2l-.1.1a1.7 1.7 0 1 1-2.4-2.4l.1-.1a1.7 1.7 0 0 0-1.2-2.9H4a1.7 1.7 0 1 1 0-3.4h.2a1.7 1.7 0 0 0 1.2-2.9l-.1-.1a1.7 1.7 0 1 1 2.4-2.4l.1.1a1.7 1.7 0 0 0 2.9-1.2V2a1.7 1.7 0 1 1 3.4 0v.2a1.7 1.7 0 0 0 2.9 1.2l.1-.1a1.7 1.7 0 1 1 2.4 2.4l-.1.1a1.7 1.7 0 0 0 1.2 2.9h.2a1.7 1.7 0 1 1 0 3.4h-.2a1.7 1.7 0 0 0-1.2 2.9Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round"/></svg>
                        </a>
                    @endif
                </div>
            </div>
        </aside>

        <div class="dashboard-main">
            <header class="dashboard-topbar">
                <div class="dashboard-topbar-left">
                    <button type="button" class="dashboard-menu-button" @click="sidebarOpen = true" aria-label="Buka menu navigasi">
                        <svg viewBox="0 0 24 24" fill="none"><path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg>
                    </button>
                    <div class="dashboard-breadcrumb"><strong>Dashboard</strong></div>
                </div>
                <div class="dashboard-topbar-right">
                    <span class="dashboard-topbar-date">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
                    <div class="dashboard-topbar-profile">
                        <span class="dashboard-avatar dashboard-avatar-small">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($user->nama_lengkap, 0, 1)) }}</span>
                        <span class="dashboard-topbar-user-copy"><strong>{{ $user->nama_lengkap }}</strong><small>{{ $user->getRoleNames()->first() ?? 'Pengguna' }}</small></span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="dashboard-logout" title="Keluar" aria-label="Keluar">
                            <svg viewBox="0 0 24 24" fill="none"><path d="M10 17l5-5-5-5m5 5H3m9-9h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                    </form>
                </div>
            </header>

            <main class="dashboard-content">
                <section class="dashboard-welcome">
                    <div>
                        <div class="dashboard-eyebrow"><span></span> RINGKASAN OPERASIONAL</div>
                        <h1>Selamat datang, {{ \Illuminate\Support\Str::before($user->nama_lengkap, ' ') }} <span aria-hidden="true">👋</span></h1>
                        <p>Ringkasan pekerjaan dan penagihan Anda.</p>
                    </div>
                    <div class="dashboard-welcome-actions" aria-label="Aksi cepat">
                        @if ($canCreatePk)
                            <a href="{{ route('pk.create') }}" class="dashboard-button dashboard-button-primary">+ Tambah PK</a>
                        @endif
                        @if ($canManageTahap)
                            <a href="{{ route('tahap.create') }}" class="dashboard-button dashboard-button-secondary">+ Tambah Tahap</a>
                        @endif
                        @can('manage kr')
                            <a href="{{ route('kr.create') }}" class="dashboard-button dashboard-button-secondary">+ Tambah KR</a>
                        @endcan
                    </div>
                </section>

                <section class="dashboard-stats {{ count($metrics) < 3 ? 'dashboard-stats-worker' : '' }}" aria-label="Ringkasan utama">
                    @foreach ($metrics as $metric)
                        <a href="{{ $metric['href'] }}" class="dashboard-stat-card dashboard-stat-card-link">
                            <div class="dashboard-stat-top">
                                <span class="dashboard-stat-icon {{ $metric['color'] }}" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none"><path d="M5 4h14v16H5zM8 8h8M8 12h8m-8 4h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </span>
                                <span class="dashboard-stat-trend">Lihat daftar</span>
                            </div>
                            <strong class="dashboard-stat-value">{{ number_format($metric['value'], 0, ',', '.') }}</strong>
                            <span class="dashboard-stat-label">{{ $metric['label'] }}</span>
                            <span class="dashboard-stat-link">Buka daftar <span aria-hidden="true">→</span></span>
                        </a>
                    @endforeach
                </section>

                <footer class="dashboard-footer">
                    <span>FieldDoc <span aria-hidden="true">·</span> Sistem dokumentasi pekerjaan lapangan</span>
                </footer>
            </main>
        </div>
    </div>
</x-app-layout>
