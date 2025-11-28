@extends('templates.app')
@section('content')
    <div class="container my-5">
        <h5 class="mb-5">Seluruh Film Sedang Tayang</h5>
        <form class="row mb-3" method="GET" action="">
            @csrf
            <div class="col-10">
                <input type="text" name="search_movie" placeholder="Cari judul film..." class="form-control">
            </div>
            <div class="col-2">
                <button type="submit" class="btn btn-primary">Cari</button>
            </div>
        </form>
        <div class="container d-flex gap-2 mt-4 justify-content-center">
        @foreach ($movies as $key => $item)
         <div class="card" style="width: 18rem;">
            <img src="{{asset('storage/' . $item['poster'])}}" class="card-img-top" alt="Sunset Over the" style="height: 350px; object-fit: cover"/>
            {{-- object-fit : civer ->gambar ukurannya sesuai aturan height dan width  --}}
            <div class="card-body bg-primary text-warning" style="padding: 0 !important; text-align:center">
            {{-- karna default card-text ada padding nya, biar padding yg dibaca dari style jadi dikasi !important (memprioritaskan styling) --}}
            <p class="card-text" style="padding: 0 !important; text-align:center; font-weight: bold">
                <a href="{{Route('schedules.detail', $item['id'])}}" class="text-warning"> BELI TIKET </a>
            </p>
            </div>
        </div>
        @endforeach
        </div>
    </div>
@endsection
