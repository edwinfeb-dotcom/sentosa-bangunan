@if(in_array(auth()->user()->role, ['owner', 'admin'], true))
<nav class="sb-module-tabs" aria-label="Navigasi Cepat Gaji &amp; Absensi">
    <a href="{{ route('hr.attendance.index') }}" class="sb-module-tab {{ request()->routeIs('hr.attendance.*') ? 'is-active' : '' }}">
        <i class="ph ph-qr-code"></i> <span>Absensi &amp; Scan QR</span>
    </a>
    <a href="{{ route('hr.payroll.index') }}" class="sb-module-tab {{ request()->routeIs('hr.payroll.*') ? 'is-active' : '' }}">
        <i class="ph ph-money"></i> <span>Payroll &amp; Slip Gaji</span>
    </a>
</nav>
@endif
