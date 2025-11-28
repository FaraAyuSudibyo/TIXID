@extends('templates.app')

@section('content')
    <div class="container mt-5">
        @if (Session::get('success'))
            <div class="alert alert-success">{{Session::get('success')}}</div>
        @endif
        <div class="d-flex justify-content-end">
            <a href="{{Route('admin.users.export')}}" class="btn btn-secondary me-2">Export (.XLSX)</a>
            <a href="{{Route('admin.users.trash')}}" class="btn btn-secondary me-2">Data Sampah</a>
            <a href="{{Route('admin.users.create')}}" class="btn btn-success">Tambah Data</a>
        </div>
        <h5 class="mt-3">Data Pengguna (Admin & Staff)</h5>
        <table class="table table-boarder" id="usersTable">
            <tr>
                <th>No</th>
                <th>Nama</th>
                <th>Email</th>
                <th>Role</th>
                <th>Aksi</th>
            </tr>
            {{-- $users : dari compact, karena pakai all jd array dimensi --}}
            {{-- @foreach ($users as $index => $item)
                <tr>
                    <th>{{$index+1}}</th>
                    <th>{{$item['name']}}</th>
                    <th>{{$item['email']}}</th>
                    <td>
                        @if($item->role == 'admin')
                            <span class="badge badge-primary">Admin</span>
                        @elseif($item->role == 'staff')
                            <span class="badge badge-success">Staff</span>
                        @endif
                    </td>
                    <th class="d-flex">
                        <a href="{{route('admin.users.edit',['id' => $item['id']])}}" class="btn btn-secondary">Edit</a>
                        <form action="{{route('admin.users.delete', ['id'=> $item ['id']])}}" method="post">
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
            $('#usersTable').DataTable({
                processing: true,
                // data untuk datatable diproses secara serverside
                serverSide: true,
                // routing menuju fungsi yg memproses data untuk datatable
                ajax: "{{route('admin.users.datatables')}}",
                // urutan column (td), pastikan urutan sesuai th
                // data: 'nama'->nama diambil dari rawColumns jika add column atau field dari model fillable
                columns: [
                    {data: 'DT_RowIndex', name: 'DT_RowIndex', orderable: false, searchable: false},
                    {data: 'name', name: 'name', orderable: true, searchable: true},
                    {data: 'email', name: 'email', orderable: false, searchable: false},
                    {data: 'role', name: 'role', orderable: false, searchable: false},
                    {data: 'action', name: 'action', orderable: false, searchable: false},
                ]
            })
        })
    </script>
@endpush
