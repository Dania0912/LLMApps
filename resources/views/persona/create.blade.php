@extends('layouts.app')

@section('title', 'Tambah Persona')

@section('content_header')
    <h1>Tambah Persona</h1>
@stop

@section('content')

    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title">Form Tambah AI Persona</h3>
        </div>

        <form action="{{ route('persona.store') }}" method="POST">
            @csrf

            <div class="card-body">

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <strong>Periksa kembali input berikut:</strong>
                        <ul class="mb-0">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="form-group">
                    <label>Nama Persona</label>
                    <input type="text"
                           name="name"
                           class="form-control"
                           value="{{ old('name') }}"
                           maxlength="100"
                           required>
                </div>

                <div class="form-group">
                    <label>Deskripsi</label>
                    <input type="text"
                           name="description"
                           class="form-control"
                           value="{{ old('description') }}"
                           maxlength="255">
                </div>

                <div class="form-group">
                    <label>System Prompt</label>
                    <textarea name="system_prompt"
                              class="form-control"
                              rows="5"
                              maxlength="5000"
                              required>{{ old('system_prompt') }}</textarea>
                    <small class="text-muted">
                        Instruksi yang menentukan karakter dan cara AI menjawab.
                    </small>
                </div>

                <div class="form-group">
                    <label>Default Model</label>
                    <input type="text"
                           name="default_model"
                           class="form-control"
                           value="{{ old('default_model') }}"
                           maxlength="100"
                           placeholder="Kosongkan untuk menggunakan model default">
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Temperature</label>
                            <input type="number"
                                   name="temperature"
                                   class="form-control"
                                   value="{{ old('temperature', 0.7) }}"
                                   min="0"
                                   max="2"
                                   step="0.01"
                                   required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Top P</label>
                            <input type="number"
                                   name="top_p"
                                   class="form-control"
                                   value="{{ old('top_p', 0.9) }}"
                                   min="0"
                                   max="1"
                                   step="0.01"
                                   required>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Context Length (num_ctx)</label>
                            <input type="number"
                                   name="num_ctx"
                                   class="form-control"
                                   value="{{ old('num_ctx', 4096) }}"
                                   min="512"
                                   max="32768"
                                   required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Max Tokens</label>
                            <input type="number"
                                   name="max_tokens"
                                   class="form-control"
                                   value="{{ old('max_tokens') }}"
                                   min="1"
                                   placeholder="Opsional">
                        </div>
                    </div>
                </div>

                <div class="form-check mb-3">
                    <input type="checkbox"
                           name="is_default"
                           value="1"
                           class="form-check-input"
                           id="is_default"
                           @checked(old('is_default'))>

                    <label class="form-check-label" for="is_default">
                        Jadikan Persona Default
                    </label>
                </div>

            </div>

            <div class="card-footer">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i> Simpan Persona
                </button>

                <a href="{{ route('persona.index') }}" class="btn btn-secondary">
                    Kembali
                </a>
            </div>
        </form>
    </div>

@stop