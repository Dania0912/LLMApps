@extends('layouts.app')

@section('title', 'Manajemen Persona')

@section('content_header')
    <div class="d-flex justify-content-between align-items-center">
        <h1>Manajemen Persona</h1>
        <a href="{{ route('persona.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-circle"></i> Tambah Persona
        </a>
    </div>
@stop

@section('content')

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="close" data-dismiss="alert">
                <span>&times;</span>
            </button>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <h3 class="card-title">Daftar AI Persona</h3>
        </div>

        <div class="card-body table-responsive p-0">
            <table class="table table-hover text-nowrap">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Persona</th>
                        <th>Deskripsi</th>
                        <th>Model</th>
                        <th>Temperature</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($personas as $persona)
                        <tr>
                            <td>{{ $loop->iteration }}</td>

                            <td>
                                <strong>{{ $persona->name }}</strong>
                            </td>

                            <td>
                                {{ $persona->description ?: '-' }}
                            </td>

                            <td>
                                {{ $persona->default_model ?: 'Default Model' }}
                            </td>

                            <td>{{ $persona->temperature }}</td>

                            <td>
                                @if ($persona->is_default)
                                    <span class="badge badge-success">Default</span>
                                @else
                                    <span class="badge badge-secondary">Normal</span>
                                @endif
                            </td>

                            <td>
                                <a href="{{ route('persona.edit', $persona->id) }}"
                                   class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>

                                <form action="{{ route('persona.destroy', $persona->id) }}"
                                      method="POST"
                                      class="d-inline"
                                      onsubmit="return confirm('Yakin ingin menghapus persona ini?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="btn btn-sm btn-danger">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                Belum ada persona.
                                <a href="{{ route('persona.create') }}">
                                    Buat persona pertama
                                </a>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

@stop