@extends('templates.app')

@section('content')
    <div class="container mt-5">
        @if (Session::get('success'))
            <div class="alert alert-success">{{Session::get('success')}}</div>
        @endif
        @if (Session::get('error'))
            <div class="alert alert-danger">{{Session::get('error')}}</div>
        @endif
        <div class="d-flex justify-content-end">
            <a href="{{Route('admin.cinemas.export')}}" class="btn btn-secondary me-2">Export (.XLSX)</a>
            <a href="{{Route('admin.cinemas.trash')}}" class="btn btn-secondary me-2">Data Sampah</a>
            <a href="{{Route('admin.cinemas.create')}}" class="btn btn-success">Tambah Data</a>
        </div>
        <h5 class="mt-3">Data Bioskop</h5>
        <table class="table table-bordered" id="cinemasTable">
            <tr>
                <th>#</th>
                <th>Nama Bioskop</th>
                <th>Lokasi Bioskop</th>
                <th>Aksi</th>
            </tr>
            {{-- $cinemas : dari compact, karena pakai all jd array dimensi --}}
            {{-- @foreach ($cinemas as $index => $item)
                <tr>
                    <th>{{$index+1}}</th>
                    <th>{{$item['name']}}</th>
                    <th>{{$item['location']}}</th>
                    <th class="d-flex">
                        <a href="{{route('admin.cinemas.edit',['id' => $item['id']])}}" class="btn btn-secondary">Edit</a>
                        <form action="{{route('admin.cinemas.delete', ['id'=> $item ['id']])}}" method="post">
                            @csrf
                            @method('DELETE')
                              <Button type="submit"  class="btn btn-danger">Hapus</Button>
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
            $('#cinemasTable').DataTable({
                processing: false,
                // data untuk datatable diproses secara serverside
                serverSide: true,
                // routing menuju fungsi yg memproses data untuk datatable
                ajax: "{{route('admin.cinemas.datatables')}}",
                // urutan column (td), pastikan urutan sesuai th
                // data: 'nama'->nama diambil dari rawColumns jika add column atau field dari model fillable
                columns: [
                    {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                    {data: 'name', name: 'name', orderable: true, searchable: true},
                    {data: 'location', name: 'location', orderable: false, searchable: false},
                    {data: 'action', name: 'action', orderable: false, searchable: false},
                ]
            })
        })
    </script>
@endpush
