@extends('layouts.app')

@section('title', 'Armada Kendaraan')

@section('content')
@php $canManageVehicles = in_array(auth()->user()->role, ['owner', 'admin', 'super_admin', 'gudang'], true); @endphp
<div class="page-header">
    <div>
        <h2 class="page-title">Armada Kendaraan</h2>
        <p class="page-subtitle">{{ $canManageVehicles ? 'Kelola data kendaraan operasional, komersial, dan vendor.' : 'Daftar armada & jadwal servis/KIR kendaraan toko.' }}</p>
    </div>
    @if($canManageVehicles)
    <a href="{{ route('fleet.vehicles.create') }}" class="btn btn-primary">
        <i class="ph ph-plus"></i> Tambah Kendaraan
    </a>
    @endif
</div>

@include('partials.fleet-asset-tabs')

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table sb-responsive-table">
                <thead>
                    <tr>
                        <th>No Polisi</th>
                        <th>Nama Kendaraan</th>
                        <th>Tipe Armada</th>
                        <th>Servis &amp; Pajak/KIR</th>
                        <th>Status</th>
                        @if($canManageVehicles)<th class="text-end">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse($vehicles as $vehicle)
                    <tr>
                        <td data-label="No Polisi">
                            <span class="badge bg-dark font-monospace fs-6">{{ $vehicle->plate_number }}</span>
                        </td>
                        <td class="fw-semibold text-dark" data-label="Nama Kendaraan">{{ $vehicle->name }}</td>
                        <td data-label="Tipe Armada">
                            @if($vehicle->type == 'internal')
                                <span class="badge bg-primary bg-opacity-10 text-primary">Internal</span>
                            @elseif($vehicle->type == 'komersial')
                                <span class="badge bg-success bg-opacity-10 text-success">Komersial</span>
                            @else
                                <span class="badge bg-warning bg-opacity-10 text-warning">Vendor Luar</span>
                            @endif
                        </td>
                        <td class="small" data-label="Servis &amp; KIR">
                            @if($vehicle->next_service_at)
                                <div>Servis: <strong>{{ $vehicle->next_service_at->format('d/m/Y') }}</strong></div>
                            @endif
                            @if($vehicle->tax_due_at)
                                <div class="text-muted">Pajak/KIR: {{ $vehicle->tax_due_at->format('d/m/Y') }}</div>
                            @endif
                            @if(!$vehicle->next_service_at && !$vehicle->tax_due_at)
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td data-label="Status">
                            @if($vehicle->is_active)
                                <span class="badge bg-success bg-opacity-10 text-success">Aktif</span>
                            @else
                                <span class="badge bg-danger bg-opacity-10 text-danger">Nonaktif</span>
                            @endif
                        </td>
                        @if($canManageVehicles)
                        <td class="text-end" data-label="Aksi">
                            <div class="sb-row-actions">
                                <a href="{{ route('fleet.vehicles.edit', $vehicle->id) }}" class="btn btn-sm btn-light border" title="Edit">
                                    <i class="ph ph-pencil-simple text-primary"></i>
                                </a>
                                <div class="sb-btn-divider" aria-hidden="true"></div>
                                <form action="{{ route('fleet.vehicles.destroy', $vehicle->id) }}" method="POST" class="d-inline" data-sb-confirm="Yakin ingin menghapus kendaraan ini?" data-sb-item="{{ $vehicle->plate_number }} - {{ $vehicle->name }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-light border" title="Hapus">
                                        <i class="ph ph-trash text-danger"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ $canManageVehicles ? 6 : 5 }}" class="text-center py-5 text-muted sb-empty-cell">
                            <i class="ph ph-truck fs-1 d-block mb-2 text-secondary opacity-50"></i>
                            Belum ada data kendaraan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($vehicles->hasPages())
    <div class="card-footer bg-white border-top pt-3">
        {{ $vehicles->links() }}
    </div>
    @endif
</div>
@endsection