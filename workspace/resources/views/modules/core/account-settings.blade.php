@extends('layouts.app', ['title' => 'Pengaturan Akun'])

@section('content')
@php($normalizedUserName = \App\Support\NameFormatter::normalize($user->name ?: $user->email))
@php($userInitials = \App\Support\NameFormatter::initials($normalizedUserName, 2, 'B'))
<div class="container-fluid py-4 account-settings-page">
    <header class="account-settings-heading">
        <span class="account-settings-heading-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.8"/><path d="M5 20c.7-3.4 3.1-5.2 7-5.2s6.3 1.8 7 5.2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M19 4v4m-2-2h4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/></svg></span>
        <div><div class="account-settings-eyebrow">PENGATURAN UMUM</div><h1>Pengaturan Akun</h1><p>Kelola profil, scope perusahaan, keamanan, dan preferensi akun Workspace Anda.</p></div>
    </header>

    @if(session('status'))<div class="alert alert-success" role="status">{{ session('status') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><strong>Perubahan belum disimpan.</strong><ul class="mb-0 mt-1 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

    <div class="account-settings-layout">
        <aside class="account-settings-sidebar offcanvas-lg offcanvas-start" tabindex="-1" id="account-settings-sidebar" aria-label="Menu pengaturan akun">
            <div class="offcanvas-header account-settings-offcanvas-header">
                <div><small>PENGATURAN UMUM</small><h2>Pengaturan Akun</h2></div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#account-settings-sidebar" aria-label="Tutup menu"></button>
            </div>
            <div class="offcanvas-body account-settings-offcanvas-body">
              <nav class="account-settings-nav" aria-label="Bagian pengaturan akun">
                <div class="account-settings-nav-label">AKUN SAYA</div>
                <a href="{{ route('workspace.account.settings', ['section' => 'summary']) }}" @if($section === 'summary') aria-current="page" @endif class="account-settings-nav-link {{ $section === 'summary' ? 'active' : '' }}">
                <span class="account-settings-nav-icon summary" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="8" r="3.3" stroke="currentColor" stroke-width="1.8"/><path d="M5 20c.7-3.2 3-5 7-5s6.3 1.8 7 5M19 4v4m-2-2h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
                <span><strong>Ringkasan Akun</strong><small>Profil dan scope perusahaan</small></span>
                </a>
                <a href="{{ route('workspace.account.settings', ['section' => 'password']) }}" @if($section === 'password') aria-current="page" @endif class="account-settings-nav-link {{ $section === 'password' ? 'active' : '' }}">
                <span class="account-settings-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="4" y="10" width="16" height="11" rx="2.5" stroke="currentColor" stroke-width="1.8"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
                <span><strong>Ubah Password</strong><small>Keamanan akun</small></span>
                </a>
                <a href="{{ route('workspace.account.settings', ['section' => 'notifications']) }}" @if($section === 'notifications') aria-current="page" @endif class="account-settings-nav-link {{ $section === 'notifications' ? 'active' : '' }}">
                <span class="account-settings-nav-icon notifications" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Zm-8 12h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                <span><strong>Preferensi Notifikasi</strong><small>Atur email notifikasi</small></span>
                </a>
                <a href="{{ route('workspace.account.settings', ['section' => 'sessions']) }}" @if($section === 'sessions') aria-current="page" @endif class="account-settings-nav-link {{ $section === 'sessions' ? 'active' : '' }}">
                <span class="account-settings-nav-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="3.5" y="5" width="17" height="12" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 21h8m-4-4v4M7 9h10m-10 3h6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
                <span><strong>Sesi Aktif</strong><small>Perangkat dan akses akun</small></span>
                </a>
                <div class="account-settings-nav-account"><span class="account-settings-avatar">@if($profilePhotoUrl)<img src="{{ $profilePhotoUrl }}" alt="" class="account-settings-avatar-photo">@else{{ $userInitials }}@endif</span><span><strong>{{ $normalizedUserName ?: 'Akun Workspace' }}</strong><small>{{ $user->email }}</small></span></div>
              </nav>
            </div>
        </aside>

        <section class="account-settings-content" aria-labelledby="account-settings-section-title">
            <div class="account-settings-content-heading">
                <div class="account-settings-section-kicker">{{ ['summary' => 'PROFIL', 'password' => 'KEAMANAN', 'notifications' => 'PREFERENSI', 'sessions' => 'KEAMANAN'][$section] }}</div>
                <h2 id="account-settings-section-title">{{ ['summary' => 'Ringkasan Akun', 'password' => 'Ubah Password', 'notifications' => 'Preferensi Notifikasi', 'sessions' => 'Sesi Aktif'][$section] }}</h2>
                <p>{{ ['summary' => 'Informasi profil dan perusahaan yang masuk dalam scope akun Anda.', 'password' => 'Gunakan password saat ini untuk mengatur password baru akun Anda.', 'notifications' => 'Atur notifikasi pada perangkat ini dan preferensi email akun Anda.', 'sessions' => 'Tinjau perangkat yang sedang masuk dan cabut sesi yang tidak lagi Anda gunakan.'][$section] }}</p>
            </div>
            <div class="account-settings-content-body">
                @if($section === 'summary')
                    <div class="account-summary-section">
                        <div class="account-summary-profile">
                            <span class="account-summary-avatar-frame">
                                <img class="account-summary-avatar-photo" data-account-photo-preview alt="Foto profil {{ $normalizedUserName }}" @if($profilePhotoUrl) src="{{ $profilePhotoUrl }}" @else hidden @endif>
                                <span class="account-summary-avatar" data-account-photo-fallback @if($profilePhotoUrl) hidden @endif>{{ $userInitials }}</span>
                            </span>
                            <div class="account-summary-profile-main">
                                <span class="account-summary-label">PROFIL PENGGUNA</span>
                                <h3>{{ $normalizedUserName ?: 'Nama belum diatur' }}</h3>
                                <p>{{ $user->email }}</p>
                            </div>
                            <span class="account-summary-status"><i></i>Akun aktif</span>
                        </div>

                        <section class="account-profile-photo-card" aria-labelledby="account-profile-photo-title">
                            <div class="account-profile-photo-copy">
                                <span class="account-settings-section-kicker">FOTO PROFIL</span>
                                <h3 id="account-profile-photo-title">Perbarui foto profil</h3>
                                <p>Foto JPG, PNG, atau WebP dikompresi otomatis di perangkat sebelum diunggah. Ukuran hasil kompresi maksimal 2 MB.</p>
                            </div>
                            <form method="POST" action="{{ route('workspace.account.profile-photo.store') }}" enctype="multipart/form-data" data-account-profile-photo-form>
                                @csrf
                                <label class="form-label" for="account-profile-photo">Pilih foto</label>
                                <input id="account-profile-photo" name="photo" type="file" class="form-control {{ $errors->has('photo') ? 'is-invalid' : '' }}" accept="image/jpeg,image/png,image/webp,.jpg,.jpeg,.png,.webp" required data-account-profile-photo-input aria-describedby="account-profile-photo-help account-profile-photo-error">
                                <div id="account-profile-photo-error" class="invalid-feedback" data-account-profile-photo-error aria-live="polite" @if(!$errors->has('photo')) hidden @endif>@error('photo'){{ $message }}@enderror</div>
                                <div id="account-profile-photo-help" class="form-text" data-account-profile-photo-name aria-live="polite">Belum ada file dipilih.</div>
                                <div class="account-profile-photo-actions">
                                    <button type="submit" class="btn btn-primary btn-sm">Simpan Foto</button>
                                    @if($profilePhotoUrl)
                                        <button type="submit" class="btn btn-outline-danger btn-sm" form="account-profile-photo-delete">Hapus Foto</button>
                                    @endif
                                </div>
                            </form>
                            @if($profilePhotoUrl)
                                <form id="account-profile-photo-delete" method="POST" action="{{ route('workspace.account.profile-photo.destroy') }}" data-confirm="Hapus foto profil Anda?" data-confirm-action="Hapus Foto">
                                    @csrf
                                    @method('DELETE')
                                </form>
                            @endif
                        </section>

                        <div class="account-summary-facts">
                            <div><small>Nama pengguna</small><strong>{{ $user->name ?: 'Belum diatur' }}</strong></div>
                            <div><small>Email akun</small><strong>{{ $user->email }}</strong></div>
                            <div><small>Status verifikasi email</small><strong>{{ $user->email_verified_at ? 'Terverifikasi' : 'Belum diverifikasi' }}</strong></div>
                            <div><small>Peran Workspace</small><strong>{{ $user->getRoleNames()->isNotEmpty() ? $user->getRoleNames()->implode(', ') : 'Belum ada peran khusus' }}</strong></div>
                        </div>

                        <section class="account-summary-companies" aria-labelledby="account-summary-companies-title">
                            <div class="account-summary-companies-heading">
                                <span class="account-summary-company-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 20V6.5L12 3l8 3.5V20M2.5 20h19M8 9h1m6 0h1M8 12.5h1m6 0h1M10 20v-4h4v4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                                <div><h3 id="account-summary-companies-title">Scope perusahaan</h3><p>Perusahaan yang dapat digunakan atau dilihat melalui akses Workspace Anda.</p></div>
                                <span class="account-summary-company-count">{{ $user->hasRole('super_admin') ? 'Semua' : $companies->count() }}</span>
                            </div>

                            @if($user->hasRole('super_admin'))
                                <div class="account-summary-scope-note"><strong>Akses seluruh perusahaan operasional</strong><span>Daftar mencakup perusahaan internal aktif dengan peran operasional.</span></div>
                            @endif

                            @forelse($companies as $company)
                                <div class="account-summary-company-row">
                                    <span class="account-summary-company-mark" aria-hidden="true">{{ mb_strtoupper(mb_substr($company->name, 0, 1)) }}</span>
                                    <span class="account-summary-company-name"><strong>{{ $company->name }}</strong><small>{{ $company->code ?: ucfirst(str_replace('_', ' ', $company->entity_type ?: 'Perusahaan')) }}</small></span>
                                    @if(!$user->hasRole('super_admin'))<span class="account-summary-company-role">{{ str($company->pivot->scope_role ?? 'member')->replace('_', ' ')->title() }}</span>@endif
                                    <span class="account-summary-company-state {{ $company->status === 'active' ? 'is-active' : '' }}">{{ $company->status === 'active' ? 'Aktif' : ucfirst($company->status ?: 'Tidak diketahui') }}</span>
                                </div>
                            @empty
                                @unless($user->hasRole('super_admin'))
                                    <div class="account-summary-empty"><strong>Belum ada scope perusahaan</strong><span>Akun Anda belum ditautkan ke perusahaan. Hubungi administrator Workspace untuk memperbarui akses.</span></div>
                                @endunless
                            @endforelse
                        </section>
                    </div>
                @elseif($section === 'password')
                    @include('modules.core.partials.account-password-form')
                @elseif($section === 'notifications')
                    <section class="account-device-notification" aria-labelledby="account-device-notification-title">
                        <div class="account-device-notification-copy">
                            <span class="account-preferences-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Zm-8 12h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
                            <span><strong id="account-device-notification-title">Notifikasi perangkat</strong><small>Aktifkan notifikasi untuk browser atau perangkat ini. Pengaturan ini mengikuti switch di dropdown Notifikasi.</small></span>
                        </div>
                        <div class="account-device-notification-control">
                            <label class="form-check form-switch mb-0" for="accountWebPushToggle"><span class="visually-hidden">Aktifkan notifikasi perangkat ini</span><input id="accountWebPushToggle" class="form-check-input" type="checkbox" role="switch" data-web-push-toggle aria-label="Aktifkan atau nonaktifkan notifikasi perangkat ini" disabled></label>
                        </div>
                        <p class="account-device-notification-status" data-web-push-status aria-live="polite">Memeriksa dukungan perangkat...</p>
                        <p class="account-device-notification-note">Izin notifikasi sistem dikelola melalui pengaturan browser atau perangkat. Preferensi email di bawah ini tidak mengubah pengaturan perangkat.</p>
                    </section>
                    <section class="account-active-sessions mt-4" aria-labelledby="account-push-devices-title">
                        <div class="account-active-sessions-heading"><div><h3 id="account-push-devices-title">Perangkat notifikasi aktif</h3><p>Push tetap dapat diterima setelah sesi login berakhir. Cabut perangkat yang tidak lagi Anda gunakan.</p></div></div>
                        <div class="account-active-sessions-list" data-push-devices-list data-devices-url="{{ route('workspace.push.devices') }}" data-revoke-url="{{ route('workspace.account.push-device.revoke') }}" data-csrf="{{ csrf_token() }}">
                            @forelse($pushDevices as $pushDevice)
                                <article class="account-active-session-row">
                                    <span class="account-active-session-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="6" y="3" width="12" height="18" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M10 17h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
                                    <div class="account-active-session-details"><strong>{{ $pushDevice['device'] }}</strong><small>Terakhir digunakan {{ $pushDevice['last_used_at']?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? 'belum tercatat' }}</small></div>
                                    <form method="POST" action="{{ route('workspace.account.push-device.revoke') }}" data-confirm="Cabut notifikasi push pada perangkat ini?" data-confirm-action="Cabut perangkat"><input type="hidden" name="_token" value="{{ csrf_token() }}"><input type="hidden" name="subscription_id" value="{{ $pushDevice['id'] }}"><button type="submit" class="btn btn-sm btn-outline-danger">Cabut</button></form>
                                </article>
                            @empty
                                <div class="account-active-sessions-empty">Belum ada perangkat notifikasi push aktif.</div>
                            @endforelse
                        </div>
                    </section>
                    @include('modules.core.partials.notification-preferences-form')
                @else
                    <section class="account-active-sessions" aria-labelledby="account-active-sessions-title">
                        <div class="account-active-sessions-heading">
                            <div><h3 id="account-active-sessions-title">Perangkat yang sedang masuk</h3><p>Sesi yang tidak aktif lebih dari {{ (int) config('session.lifetime', 120) }} menit tidak ditampilkan.</p></div>
                            @if($sessionManagementAvailable && $sessions->contains(fn ($session) => $session['id'] !== $currentSessionId))
                                <form method="POST" action="{{ route('workspace.account.sessions.revoke-others') }}" data-confirm="Cabut semua sesi lain dari akun Anda?" data-confirm-action="Cabut semua sesi">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Cabut semua sesi lain</button>
                                </form>
                            @endif
                        </div>
                        @unless($sessionManagementAvailable)
                            <div class="alert alert-warning mb-0">Daftar dan pencabutan sesi memerlukan session driver database. Hubungi administrator Workspace.</div>
                        @else
                            <div class="account-active-sessions-list">
                                @forelse($sessions as $activeSession)
                                    @php($isCurrentSession = $activeSession['id'] === $currentSessionId)
                                    <article class="account-active-session-row">
                                        <span class="account-active-session-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><rect x="3.5" y="5" width="17" height="12" rx="2" stroke="currentColor" stroke-width="1.8"/><path d="M8 21h8m-4-4v4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/></svg></span>
                                        <div class="account-active-session-details">
                                            <strong>{{ $activeSession['device'] }} @if($isCurrentSession)<span class="account-current-session-badge">Perangkat ini</span>@endif</strong>
                                            <small>IP {{ $activeSession['ip_address'] ?: 'tidak tersedia' }} · Aktivitas {{ \Illuminate\Support\Carbon::createFromTimestamp((int) $activeSession['last_activity'])->timezone(config('app.timezone'))->format('d M Y, H:i') }}</small>
                                        </div>
                                        @unless($isCurrentSession)
                                            <form method="POST" action="{{ route('workspace.account.sessions.revoke') }}" data-confirm="Cabut sesi pada perangkat ini?" data-confirm-action="Cabut sesi">
                                                @csrf
                                                <input type="hidden" name="session_id" value="{{ $activeSession['id'] }}">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Cabut</button>
                                            </form>
                                        @endunless
                                    </article>
                                @empty
                                    <div class="account-active-sessions-empty">Belum ada sesi aktif yang tercatat untuk akun ini.</div>
                                @endforelse
                            </div>
                            <p class="account-active-sessions-note">Mencabut sesi akan mengeluarkan perangkat tersebut saat melakukan permintaan berikutnya.</p>
                        @endunless
                    </section>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection
