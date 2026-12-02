@php
    $a = $anggota ?? null;
@endphp

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">No. Anggota</label>
        <input type="text" name="no_anggota" maxlength="30"
            class="form-control @error('no_anggota') is-invalid @enderror"
            value="{{ old('no_anggota', $a->no_anggota ?? ($nomorBaru ?? '')) }}" required>
        @error('no_anggota')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">NIK (16 digit)</label>
        <input type="text" name="nik" maxlength="16" inputmode="numeric"
            class="form-control @error('nik') is-invalid @enderror"
            value="{{ old('nik', $a->nik ?? '') }}" required>
        @error('nik')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Nama Lengkap</label>
        <input type="text" name="nama" maxlength="150"
            class="form-control @error('nama') is-invalid @enderror"
            value="{{ old('nama', $a->nama ?? '') }}" required>
        @error('nama')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Jenis Kelamin</label>
        <select name="jenis_kelamin" class="form-select @error('jenis_kelamin') is-invalid @enderror" required>
            <option value="">-- Pilih --</option>
            <option value="L" @selected(old('jenis_kelamin', $a->jenis_kelamin ?? '') === 'L')>Laki-laki</option>
            <option value="P" @selected(old('jenis_kelamin', $a->jenis_kelamin ?? '') === 'P')>Perempuan</option>
        </select>
        @error('jenis_kelamin')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Tempat Lahir</label>
        <input type="text" name="tempat_lahir" maxlength="100"
            class="form-control @error('tempat_lahir') is-invalid @enderror"
            value="{{ old('tempat_lahir', $a->tempat_lahir ?? '') }}">
        @error('tempat_lahir')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Tanggal Lahir</label>
        <input type="date" name="tanggal_lahir"
            class="form-control @error('tanggal_lahir') is-invalid @enderror"
            value="{{ old('tanggal_lahir', optional($a?->tanggal_lahir)->format('Y-m-d')) }}">
        @error('tanggal_lahir')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label class="form-label">Alamat</label>
        <textarea name="alamat" rows="3"
            class="form-control @error('alamat') is-invalid @enderror" required>{{ old('alamat', $a->alamat ?? '') }}</textarea>
        @error('alamat')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">No. HP</label>
        <input type="text" name="no_hp" maxlength="20" inputmode="tel"
            class="form-control @error('no_hp') is-invalid @enderror"
            value="{{ old('no_hp', $a->no_hp ?? '') }}" required>
        @error('no_hp')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Email <span class="text-muted">(opsional)</span></label>
        <input type="email" name="email"
            class="form-control @error('email') is-invalid @enderror"
            value="{{ old('email', $a->email ?? '') }}">
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Tanggal Bergabung</label>
        <input type="date" name="tanggal_bergabung"
            class="form-control @error('tanggal_bergabung') is-invalid @enderror"
            value="{{ old('tanggal_bergabung', optional($a?->tanggal_bergabung)->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required>
        @error('tanggal_bergabung')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label">Status</label>
        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
            <option value="aktif" @selected(old('status', $a->status ?? 'aktif') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(old('status', $a->status ?? 'aktif') === 'nonaktif')>Nonaktif</option>
        </select>
        @error('status')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-primary">Simpan</button>
    <a href="{{ route('anggota.index') }}" class="btn btn-outline-secondary">Batal</a>
</div>
