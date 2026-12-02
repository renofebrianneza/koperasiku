{{--
    Form filter laporan + tombol PDF/Excel.
    Variabel: $rute (mis. 'laporan.pinjaman'), $statusOpsi (value => label), $jenisOpsi (opsional), $labelPeriode
--}}
<form method="GET" action="{{ route($rute) }}" class="mb-3">
    <div class="row g-2 align-items-end">
        <div class="col-6 col-md-2">
            <label for="tanggal_mulai" class="form-label small mb-1">Tanggal Mulai</label>
            <input type="date" id="tanggal_mulai" name="tanggal_mulai" value="{{ request('tanggal_mulai') }}"
                   class="form-control form-control-sm @error('tanggal_mulai') is-invalid @enderror">
            @error('tanggal_mulai')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-6 col-md-2">
            <label for="tanggal_akhir" class="form-label small mb-1">Tanggal Akhir</label>
            <input type="date" id="tanggal_akhir" name="tanggal_akhir" value="{{ request('tanggal_akhir') }}"
                   class="form-control form-control-sm @error('tanggal_akhir') is-invalid @enderror">
            @error('tanggal_akhir')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        @isset($jenisOpsi)
            <div class="col-6 col-md-2">
                <label for="jenis" class="form-label small mb-1">Jenis Simpanan</label>
                <select id="jenis" name="jenis" class="form-select form-select-sm">
                    <option value="">Semua Jenis</option>
                    @foreach($jenisOpsi as $nilai => $label)
                        <option value="{{ $nilai }}" @selected(request('jenis') === $nilai)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        @endisset
        <div class="col-6 col-md-2">
            <label for="status" class="form-label small mb-1">Status</label>
            <select id="status" name="status" class="form-select form-select-sm">
                <option value="">Semua Status</option>
                @foreach($statusOpsi as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(request('status') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12 col-md-2">
            <label for="q" class="form-label small mb-1">Nama Anggota</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Cari nama..."
                   class="form-control form-control-sm" autocomplete="off">
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mt-3">
        <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search"></i> Tampilkan</button>
        <a href="{{ route($rute) }}" class="btn btn-secondary btn-sm">Reset</a>
        <a href="{{ route($rute.'.pdf', request()->query()) }}" class="btn btn-danger btn-sm">
            <i class="bi bi-file-earmark-pdf"></i> PDF
        </a>
        <a href="{{ route($rute.'.excel', request()->query()) }}" class="btn btn-success btn-sm">
            <i class="bi bi-file-earmark-excel"></i> Excel
        </a>
    </div>
    <div class="form-text">Periode difilter berdasarkan {{ $labelPeriode }}.</div>
</form>
