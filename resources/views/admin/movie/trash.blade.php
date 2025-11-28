@extends('templates.app')

@section ('content')
    <div class="container my-5">
        <div class="d-flex justify-content-end">
           <a href="{{route('admin.movies.index')}}" class="btn btn-secondary">Kembali</a>
        </div>
        <h3 class="my-3">Data Sampah Movie</h3>
         @if (Session::get('success'))
            <div class="alert alert-success">{{Session::get('success')}}</div>
        @endif
        <table class="table table-bordered">
            <tr>
                <th>#</th>
                <th>Judul Film</th>
                <th>Genre</th>
                <th>Durasi</th>
                <th>Sutradara</th>
                <th>Usia</th>
                <th>Poster</th>
                <th>Deskripsi</th>
                <th>Aksi</th>
            </tr>
            @foreach ($movieTrash as $key => $movie)
                <tr>
                    <td>{{$key+1}}</td>
                    {{-- memunculkan detail relasi : $item['namarelasi']['data'] --}}
                    <td>{{$movie['title']}}</td>
                    <td>{{$movie['genre']}}</td>
                    <td>{{$movie['duration']}}</td>
                    <td>{{$movie['director']}}</td>
                    <td>{{$movie['age_rating']}}</td>
                    <td><img src="{{asset('storage/'. $movie['poster'])}}" width="120"></td>
                    <td>{{$movie['description']}}</td>
                    <td class="d-flex">
                        <form action="{{route('admin.movies.restore', $movie->id)}}" method="POST">
                            @csrf
                            @method('PATCH')
                             <button class="btn btn-success ms-2">Kembalikan</button>
                        </form>
                         <form action="{{route('admin.movies.delete_permanent', $movie->id)}}" method="POST">
                            @csrf
                            @method('DELETE')
                             <button class="btn btn-danger ms-2">Hapus</button>
                        </form>
                    </td>
                </tr>
            @endforeach
        </table>
    </div>
@endsection
