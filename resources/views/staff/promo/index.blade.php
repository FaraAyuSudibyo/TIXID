@extends('templates.app')

@section('content')
    <div class="container mt-5">
        @if (Session::get('success'))
            <div class="alert alert-success">{{ Session::get('success') }}</div>
        @endif
        <div class="d-flex justify-content-end">
            <a href="{{Route('staff.promos.export')}}" class="btn btn-secondary me-2">Export (.XLSX)</a>
            <a href="{{Route('staff.promos.trash')}}" class="btn btn-secondary me-2">Data Sampah</a>
            <a href="{{Route('staff.promos.create') }}" class="btn btn-success">Tambah Data</a>
        </div>
        <h5 class="mt-3">Data Promo</h5>
        <table class="table table-boarder" id="promosTable">
            <tr>
                <th>#</th>
                <th>Kode Promo </th>
                <th>Total potongan</th>
                <th>Aksi</th>
            </tr>
            {{-- $promos : dari compact, karena pakai all jd array dimensi --}}
            {{-- @foreach ($promos as $index => $promo)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $promo['promo_code'] }}</td>
                    <td>
                        @if ($promo->type === 'percent')
                            {{ number_format($promo->discount, 0, ',', '.') }}%
                        @else
                            Rp{{ number_format($promo->discount, 0, ',', '.' )}}
                        @endif
                    </td>

                    <th class="d-flex">
                        <a href="{{ route('staff.promos.edit', ['id' => $promo['id']]) }}" class="btn btn-secondary">Edit</a>
                        <form action="{{ route('staff.promos.delete', ['id' => $promo['id']]) }}" method="post">
                            @csrf
                            @method('DELETE')
                            <Button type="submit" class="btn btn-danger">Hapus</Button>
                        </form>
                    </th>
                </tr>
            @endforeach --}}
        </table>
    </div>
@endsection

@push('script')
    <script>
        $(function(){
            $('#promosTable').DataTable({
                processing: true,
                // data untuk datatable diproses secara serverside
                serverSide: true,
                // routing menuju fungsi yg memproses data untuk datatable
                ajax: "{{route('staff.promos.datatables')}}",
                // urutan column (td), pastikan urutan sesuai th
                // data: 'nama'->nama diambil dari rawColumns jika add column atau field dari model fillable
                columns: [
                    {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                    {data: 'promo_code', name: 'promo_code', orderable: true, searchable: true},
                    {data: 'discount', name: 'discount', orderable: false, searchable: false},
                    {data: 'action', name: 'action', orderable: false, searchable: false},
                ]
            })
        })
    </script>
@endpush

