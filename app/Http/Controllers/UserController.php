<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\UserExport;
use Yajra\DataTables\Facades\DataTables;


class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
         //model::all()->mengambil semua data di model

        $users = User::whereIn('role',['admin', 'staff'])->get();
        // compact()->mengirim data ke blade, nama compact sama dengan nama variable
        return view('admin.user.index', compact('users'));
    }

    public function datatables()
    {
        $users = User::query();
        // DataTable::of($users) -> mengambil data dari query model user, keseluruhan field
        // addColumn -> menambahkan column yg bukan bagian dari field users, biasanya digunakan untuk button atau field yg nilainya akan diolah/manipulasi
        // addIndexColumn -> mengambil index data, mulai dari 1
        return DataTables::of ($users)
        ->addIndexColumn()
        ->addColumn('role', function($user){
             if($user->role == 'admin'){
                return '<span class="badge badge-primary">Admin</span>';
              } elseif($user->role == 'staff'){
                return '<span class="badge badge-success">Staff</span>';
              }
        })
        ->addColumn('action', function($user){
            $btnEdit = ' <a href="'. route('admin.users.edit', $user->id).'" class="btn btn-primary me-2">Edit</a>';
            $btnDelete = ' <form action="'.route('admin.users.delete',$user->id).'" method="POST">
                        '. @csrf_field() . method_field('DELETE').'
                        <button type="submit" class="btn btn-danger">Hapus</button>
                        </form>';

            return '<div class="d-flex justify-content-center align-items-center gap-2">' . $btnEdit . $btnDelete .'</div>';
        })
        ->rawColumns(['role','action'])
        ->make(true);
        // rawColumns -> mendaftarkan column yang baru dibuat pada addColumn
    }

    public function register(Request $request)
    // request untuk mengambil, memvalidasi, dan memanipulasi semua data dari HTTP yang masuk
    {
        $request->validate([
            'first_name'=>'required|min:3',
            'last_name'=>'required|min:3',
            'email'=>'required|email:dns',
            'password'=>'required|min:8'
        ],[
            'first_name.required'=>'First name wajib diisi',
            'first_name.min'=>'first name minimal 3 karakter',
            'last_name.required'=>'Last name wajib diisi',
            'last_name.min'=>'last name minimal 3 karakter',
            'email.required'=>'Email wajib diisi',
            'email.email'=>'Email tidak valid',
            'password.required'=> 'Password wajib diisi',
            'password.min'=>'Password minimal 8 karakter',


        ]);

        $createData = User::create([
            'name'=>$request->first_name . '' . $request->last_name,
            'email'=>$request->email,
            'password'=> Hash::make($request->password),
            'role' => 'user'
        ]);

        if($createData){
            return redirect()->Route('login')->with('success','Berhasil membuat akun, silahkan login!');
        } else {
            return redirect()->Route('signup')->with('failed', 'Gagal memproses data!, silahkan coba lagi!');
        }
    }

    public function authentication(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'password' => 'required'
        ], [
            'email.required' => 'email harus diisi',
            'password.required' => 'password harus diisi'

        ]);
        // tentukan data yg akan digunakan untuk verifikasi
        // mengambil data
        $data = $request->only(['email', 'password']);
        // auth::ettempt()-> emncocokan data email pw/user pw
        // attempt untuk mencocokan
        if (Auth::attempt($data)){
            // jika email pw cock
            if(Auth::user()->role == 'admin'){
                // dicek lagi terkait role nya, kalo admin ke dashboard
                return redirect()->route('admin.dashboard')->with('success','Berhasil login!');
            } elseif (Auth::user()->role == 'staff'){
                return redirect()->route('staff.dashboard')->with('success','Berhasil login!');
            } else {
                return redirect()->route('home')->with('success', 'Berhasil login!');
            }
        } else{
            return redirect()->back()->with('error', 'Gagal! pastikan email dan password benar');
        }
    }

    public function logout()
    {
        // logout()-> menghapus sesi login
        Auth::logout();
        return redirect()->route('home')->with('logout', 'Anda telah logout! Silahkan
        login kembali untuk akses lengkap');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.user.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
        ],[
            'name.required' => 'Nama harus diisi',
            'email.unique' => 'Email sudah digunakan',
            'password.min' => 'Password harus diisi minimal 8 karakter',
        ]);
        $createData = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => $request->password,
            'role' => 'staff',
        ]);
        if ($createData){
            return redirect()->route('admin.users.index')->with('success','Berhasil membuat data baru!');
        } else{
            return redirect()->back()->with('error', 'Gagal! silahkan coba lagi');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //edit ($id) => $id dari {id} di route edit
        // user::find() => mencari data di table users berdasarkan id
        // find cari data di user berdasarkan data id yg dia dapat di database
        $user= User::find($id);
        // dd() => cek data sebelum proses data
        // toArray hanya memunculkan data tdk semua
        // dd($user->toArray());
        return view('admin.user.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //(Request $request,$id) : Request $request (ambil data form), $id ambil parameter placeholder {id} dari route
        $request->validate([
            'name' => 'required',
            'email' => 'required'
        ], [
            'name.required' => 'Nama harus diisi',
            'email.required' => 'Email harus diisi',
        ]);

        // where('id',$id) -> sebelum diupdate wajib cari datanya. untuk mencari salah satunya dengan where
        // format -> where('field_di_fillable', $sumberData)
        $updateData = User::where('id', $id)->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);
        if ($updateData) {
            return redirect()->route('admin.users.index')->with('success', 'Berhasil mengubah data!');
        } else{
            return redirect()->back()->with('error', 'Gagal! silahkan coba lagi');
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        User::where('id', $id)->delete();
        return redirect()->route('admin.users.index')->with('success', 'Berhasil menghapus data!');
    }


    public function export()
    {
        $fileName = 'data-pengguna.xlsx';
        return Excel::download(new UserExport, $fileName);
    }

      public function trash()
    {
        // onlyTrashed()-> filter data yg sudah dihapus, delete_at Bukan NULL
        $userTrash = User::onlyTrashed()->get();
        return view('admin.user.trash', compact('userTrash'));
    }

    public function restore($id){
        $user = User::onlyTrashed()->find($id);
        // restore() -> mengembalikan data yg sudah dihapus (menghapus nilai tunggal paa delete_at)
        $user->restore();
        return redirect()->route('admin.users.index')->with('success', 'Berhasil mengembalikan data!');
    }

    public function deletePermanent($id){
        $user = User::onlyTrashed()->find($id);
        // forceDelete() -> mengahpus data secara permanen, data hilang bahkan dari databasenya
        $user->forceDelete();
        return redirect()->back()->with('success', 'Berhasil menghapus data seutuhnya!');
    }

}
