<?php

namespace App\Http\Controllers;

use App\Models\Kontak;
use Illuminate\Http\Request;

class KontakController extends Controller
{
    // Menampilkan form kontak
    public function index()
    {
        $kontak = Kontak::all();
        return view('kontak.index', compact('kontak'));
    }

    public function create()
    {
        return view('kontak.create');
    }

    // Menyimpan data dari form ke database
    public function store(Request $request)
    {
        $request->validate([
            'nama' => 'required|max:100',
            'email' => 'required|email',
            'pesan' => 'required',
        ], [
            'nama.required' => 'nama wajib diisi.',
            'nama.max' => 'nama maksimal 100 karakter.',
            'email.required' => 'email wajib di isi.',
            'email.email' => 'email tidak valid.',
            'pesan.required' => 'pesan tidak boleh kosong.'
        ]);
        // Menyimpan data ke tabel kontak
        Kontak::create([
            'nama' => $request->nama,
            'email' => $request->email,
            'pesan' => $request->pesan,
        ]);

        return redirect('/kontak')->with('sukses', 'Pesan Anda berhasil dikirim!');
    }

    public function show($id)
    {
        // Mengambil data kontak berdasarkan ID atau menampilkan error 404 jika tidak ditemukan
        $kontak = Kontak::findOrFail($id);

        // Mengirim data ke view kontak/show.blade.php
        return view('kontak.show', compact('kontak'));
    }

    public function edit($id)
    {
        $kontak = Kontak::findOrFail($id);
        return view('kontak.edit', compact('kontak'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'nama' => 'required|max:100',
            'email' => 'required|email',
            'pesan' => 'required',
        ], [
            'nama.required' => 'nama wajib diisi.',
            'nama.max' => 'nama maksimal 100 karakter.',
            'email.required' => 'email wajib di isi.',
            'email.email' => 'email tidak valid.',
            'pesan.required' => 'pesan tidak boleh kosong.'
        ]);
        $kontak = Kontak::findOrFail($id);
        $kontak->update($request->only(['kontak', 'nama']));
        return redirect("/kontak/{$id}")->with('sukses', 'kontak berhasil diperbarui!');
    }
    public function destroy($id)
    {
        $catatan = Kontak::findOrFail($id);
        $catatan->delete();
        return redirect('/kontak')->with('sukses', 'Catatan berhasil dihapus.');
    }
}
