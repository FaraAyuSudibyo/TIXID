@extends('templates.app')

@section('content')
    <div class="w-75 d-block mx-auto my-5 p-4">
        <h5 class="text-center mb-3">Buat Data Staff</h5>
        <form method="POST" action="{{route('admin.users.update', ['id' => $user ['id']])}}">
            @csrf
            {{-- menimpa method post html menjadi put --}}
            @method('PUT')
            <div class="mb-3">
                <label for="name" class="form-label">Nama Lengkap</label>
                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{$user['name']}}">
                @error('name')
                     <small class="text-danger">{{$message}}</small>
                @enderror
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                {{-- $user mengambil data user yg akan diedit, dr controller edit bagian compact. dimunculkan di input
                dengan value="" dan textarea di tengah2 penutup </textarea> --}}
                <input name="email" id="email" rows="5" class="form-control @error('email') is-invalid @enderror" value="{{$user['email']}}">
                @error('email')
                <small class="text-danger">{{$message}}</small>
                @enderror
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                {{-- $user mengambil data user yg akan diedit, dr controller edit bagian compact. dimunculkan di input
                dengan value="" dan input di tengah2 penutup </input> --}}
                <input name="password" id="password" rows="5" class="form-control @error('password') is-invalid @enderror">
                @error('password')
                <small class="text-danger">{{$message}}</small>
                @enderror
            </div>
            <button type="submit" class="btn btn-primary">Kirim</button>
        </form>
    </div>
@endsection
