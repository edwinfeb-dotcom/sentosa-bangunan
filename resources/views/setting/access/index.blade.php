@extends('layouts.app')

@section('title', 'Management Akses & Sandi')

@section('content')
<div class="page-header">
    <div>
        <h2 class="page-title">Management Akses &amp; Menu User</h2>
        <p class="page-subtitle">
            @if($isOwner)
                Buat akun staff, ubah role, reset password, dan centang menu apa saja yang boleh diakses masing-masing user.
            @else
                Atur akun staf operasional (Kasir, Gudang, Driver, Karyawan) serta menu operasional yang boleh diakses per user.
            @endif
        </p>
    </div>
    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createAccountModal">
        <i class="ph ph-user-plus"></i> Buat Akun Staff / Kasir
    </button>
</div>

@include('partials.management-tabs')

<div class="alert alert-warning border-0 shadow-sm mb-4">
    <i class="ph ph-warning-circle me-2 fs-5 align-middle"></i>
    @if($isOwner)
        <strong>Perhatian:</strong> Pengaturan menu per user akan langsung membatasi tampilan sidebar sekaligus mengunci URL halaman. Gunakan <em>Reset ke Default Role</em> bila ingin mengikuti izin bawaan peran.
    @else
        <strong>Batas Super Admin:</strong> Anda dapat mengatur menu operasional untuk <strong>Kasir, Gudang, Driver, dan Karyawan</strong>. Akun Owner/Kepala Toko dan menu sensitif (Gaji, Dompet Kas, Laba/HPP, Target, Backup) tetap terkunci khusus Owner.
    @endif
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table sb-responsive-table">
                <thead>
                    <tr>
                        <th>Nama Karyawan</th>
                        <th>Email Login</th>
                        <th>Role Saat Ini</th>
                        <th>Akses Menu</th>
                        <th>Status Login</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                    @php
                        $isCustomMenus = is_array($user->allowed_menus);
                        $resolvedCount = count($user->resolvedAllowedMenus());
                    @endphp
                    <tr>
                        <td class="fw-semibold text-dark" data-label="Nama Karyawan">{{ $user->name }}</td>
                        <td data-label="Email Login"><code>{{ $user->email }}</code></td>
                        <td data-label="Role Saat Ini">
                            @if($user->role == 'owner')
                                <span class="badge bg-danger text-white">OWNER</span>
                            @elseif($user->role == 'admin')
                                <span class="badge bg-primary text-white">KEPALA TOKO</span>
                            @elseif($user->role == 'super_admin')
                                <span class="badge bg-info text-dark">SUPER ADMIN</span>
                            @elseif($user->role == 'kasir')
                                <span class="badge bg-success text-white">KASIR</span>
                            @else
                                <span class="badge bg-secondary text-white text-uppercase">{{ \App\Models\User::roleLabel($user->role) }}</span>
                            @endif
                        </td>
                        <td data-label="Akses Menu">
                            @if($isCustomMenus)
                                <span class="badge bg-primary bg-opacity-10 text-primary border border-primary">Kustom ({{ $resolvedCount }} menu)</span>
                            @else
                                <span class="badge bg-light text-dark border">Default Role ({{ $resolvedCount }} menu)</span>
                            @endif
                        </td>
                        <td data-label="Status Login">
                            @if($user->employee_status === 'nonaktif')
                                <span class="badge bg-danger bg-opacity-10 text-danger">Nonaktif</span>
                            @else
                                <span class="badge bg-success bg-opacity-10 text-success">Aktif</span>
                            @endif
                        </td>
                        <td class="text-end" data-label="Aksi">
                            <div class="sb-row-actions">
                                @if($user->id !== auth()->id())
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#menuAccessModal{{ $user->id }}">
                                    <i class="ph ph-sliders-horizontal"></i> Atur Menu
                                </button>
                                <form action="{{ route('setting.access.toggle', $user->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-light border {{ $user->employee_status === 'nonaktif' ? 'text-success' : 'text-danger' }}">
                                        {{ $user->employee_status === 'nonaktif' ? 'Aktifkan' : 'Nonaktifkan' }}
                                    </button>
                                </form>
                                @endif
                                <button type="button" class="btn btn-sm btn-light border" data-bs-toggle="modal" data-bs-target="#editAccessModal{{ $user->id }}">
                                    <i class="ph ph-key text-primary"></i> Role / Sandi
                                </button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @if($users->hasPages())
        <div class="card-footer bg-white">{{ $users->links() }}</div>
    @endif
</div>

<!-- Modal Buat Akun Baru -->
<div class="modal fade" id="createAccountModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Buat Akun Staff / Kasir Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route('setting.access.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label" for="createName">Nama Lengkap</label>
                        <input id="createName" type="text" name="name" class="form-control" placeholder="Contoh: Kasir Pagi" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="createEmail">Email Login</label>
                        <input id="createEmail" type="email" name="email" class="form-control" placeholder="Contoh: kasir2@sentosa.test" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="createRole">Role / Hak Akses</label>
                        <select id="createRole" name="role" class="form-select" required>
                            @foreach($allowedRolesForActor as $roleCode)
                                <option value="{{ $roleCode }}" {{ $roleCode === 'kasir' ? 'selected' : '' }}>
                                    {{ \App\Models\User::roleLabel($roleCode) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="createPass">Password</label>
                        <input id="createPass" type="text" name="password" class="form-control" placeholder="Minimal 4 karakter" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan &amp; Buat Akun</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Role / Password & Atur Menu Modals -->
@foreach($users as $user)
<div class="modal fade" id="editAccessModal{{ $user->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Ubah Role &amp; Sandi: {{ $user->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route('setting.access.update', $user->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label" for="editRole{{ $user->id }}">Role / Jabatan</label>
                        <select id="editRole{{ $user->id }}" class="form-select" name="role" required>
                            @foreach($allowedRolesForActor as $roleCode)
                                <option value="{{ $roleCode }}" {{ $user->role === $roleCode ? 'selected' : '' }}>
                                    {{ \App\Models\User::roleLabel($roleCode) }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="form-label" for="editPass{{ $user->id }}">Reset Password / PIN Baru</label>
                        <input id="editPass{{ $user->id }}" type="text" class="form-control" name="password" placeholder="Kosongkan jika tidak ingin diubah">
                        <small class="text-muted">Minimal 4 karakter.</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

@if($user->id !== auth()->id())
@php
    $activeMenus = $user->resolvedAllowedMenus();
    $opMenus = array_filter($assignableMenus, fn ($m) => $m['group'] === 'operasional');
    $ownerMenus = array_filter($assignableMenus, fn ($m) => $m['group'] === 'keuangan_owner');
@endphp
<div class="modal fade" id="menuAccessModal{{ $user->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Atur Menu User: {{ $user->name }}</h5>
                    <small class="text-muted">Role dasar: {{ \App\Models\User::roleLabel($user->role) }}</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route('setting.access.menus', $user->id) }}" method="POST">
                @csrf
                @method('PUT')
                <div class="modal-body p-4">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="small text-muted">Centang menu yang boleh dibuka user ini:</div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-light border" onclick="sbToggleMenuCheckboxes('menuAccessModal{{ $user->id }}', true)">Centang Semua</button>
                            <button type="button" class="btn btn-sm btn-light border" onclick="sbToggleMenuCheckboxes('menuAccessModal{{ $user->id }}', false)">Kosongkan</button>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        @foreach($opMenus as $menuKey => $def)
                        <div class="col-md-6">
                            <label class="border rounded-2 p-2 d-flex align-items-start gap-2 h-100 cursor-pointer" for="menu_{{ $user->id }}_{{ $menuKey }}">
                                <input class="form-check-input mt-1 flex-shrink-0"
                                       type="checkbox"
                                       name="menus[]"
                                       value="{{ $menuKey }}"
                                       id="menu_{{ $user->id }}_{{ $menuKey }}"
                                       {{ in_array($menuKey, $activeMenus, true) ? 'checked' : '' }}>
                                <span>
                                    <span class="d-block fw-semibold small text-dark">{{ $def['label'] }}</span>
                                    <span class="d-block text-muted" style="font-size: 0.75rem;">{{ $def['description'] }}</span>
                                </span>
                            </label>
                        </div>
                        @endforeach
                    </div>

                    @if($isOwner && count($ownerMenus) > 0)
                    <div class="border-top pt-3 mt-3">
                        <div class="fw-bold small text-danger mb-2">Menu Sensitif Keuangan &amp; Kontrol Owner</div>
                        <div class="row g-2">
                            @foreach($ownerMenus as $menuKey => $def)
                            <div class="col-md-6">
                                <label class="border border-danger border-opacity-25 rounded-2 p-2 d-flex align-items-start gap-2 h-100 cursor-pointer" for="menu_{{ $user->id }}_{{ $menuKey }}">
                                    <input class="form-check-input mt-1 flex-shrink-0"
                                           type="checkbox"
                                           name="menus[]"
                                           value="{{ $menuKey }}"
                                           id="menu_{{ $user->id }}_{{ $menuKey }}"
                                           {{ in_array($menuKey, $activeMenus, true) ? 'checked' : '' }}>
                                    <span>
                                        <span class="d-block fw-semibold small text-dark">{{ $def['label'] }}</span>
                                        <span class="d-block text-muted" style="font-size: 0.75rem;">{{ $def['description'] }}</span>
                                    </span>
                                </label>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="submit" name="reset_default" value="1" class="btn btn-outline-secondary">
                        <i class="ph ph-arrow-counter-clockwise"></i> Reset ke Default Role
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Hak Akses Menu</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endforeach

<script>
    function sbToggleMenuCheckboxes(modalId, checked) {
        var modal = document.getElementById(modalId);
        if (!modal) return;
        modal.querySelectorAll('input[type="checkbox"][name="menus[]"]').forEach(function (cb) {
            cb.checked = checked;
        });
    }
</script>
@endsection
