<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Catatan;
use Illuminate\Support\Facades\Storage;

class CatatanController extends Controller
{
    public function index(Request $request)
    {
        $query = Catatan::where('user_id', auth()->id())
            ->where('is_archived', false);

        // Handle pencarian
        if ($request->filled('cari')) {
            $keyword = '%' . $request->cari . '%';
            $query->where(function ($q) use ($keyword) {
                $q->where('judul', 'like', $keyword)
                    ->orWhere('isi', 'like', $keyword);
            });
        }

        // Handle pengurutan
        $urut = $request->get('urut', 'terbaru'); // default: terbaru
        if ($urut == 'terlama') {
            $query->orderBy('created_at', 'asc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $catatan = $query->paginate(5); // 5 catatan per halaman

        $jumlah_aktif = Catatan::where('user_id', auth()->id())->where('is_archived', false)->count();

        return view('catatan.index', compact('catatan', 'jumlah_aktif'));
    }
    public function create(Request $request)
    {
        return view('catatan.create');
    }
    public function store(Request $request)
    {
        $request->validate([
            'judul' => 'required|max:255',
            'isi' => 'required',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,pdf,txt|max:2048'
        ]);

        $data = $request->only(['judul', 'isi']);
        $data['user_id'] = auth()->id(); // <-- SIMPAN USER YANG LOGIN

        if ($request->hasFile('lampiran')) {
            $file = $request->file('lampiran');

            $filename = time() . '_' . $file->hashName();

            $file->storeAs('lampiran', $filename, 'public');

            $data['lampiran'] = 'lampiran/' . $filename;
        }

        Catatan::create($data);
        return redirect('/catatan')->with('sukses', 'Catatan berhasil disimpan!');
    }
    public function update(Request $request, $id)
    {
        // Pastikan catatan milik user ini
        $catatan = Catatan::where('id', $id)->where('user_id', auth()->id())->firstOrFail();

        $request->validate([
            'judul' => 'required|max:255',
            'isi' => 'required',
            'lampiran' => 'nullable|file|mimes:jpg,jpeg,png,pdf,txt|max:2048'
        ]);

        $data = $request->only(['judul', 'isi']);

        if ($request->hasFile('lampiran')) {

            if ($catatan->lampiran) {
                Storage::disk('public')->delete($catatan->lampiran);
            }
            $file = $request->file('lampiran');
            $filename = time() . '_' . $file->hashName();

            $file->storeAs('lampiran', $filename, 'public');

            $data['lampiran'] =  'lampiran/' . $filename;
        }

        $catatan->update($data);
        return redirect("/catatan/{$catatan->id}")->with('sukses', 'Catatan berhasil diperbarui!');
    }
    public function show($id)
    {
        $catatan = Catatan::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
        return  view('catatan.show', compact('catatan'));
    }

    public function edit($id)
    {
        $catatan = Catatan::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
        return  view('catatan.edit', compact('catatan'));
    }


    public function destroy($id)
    {
        $catatan = Catatan::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
        // Hapus lampiran jika ada
        if ($catatan->lampiran) {
            Storage::disk('public')->delete($catatan->lampiran);
        }
        $catatan->delete();
        return redirect('/catatan')->with('sukses', 'Catatan berhasil dihapus.');
    }

    public function archive($id)
    {
        $catatan = Catatan::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();
        $catatan->is_archived = true;
        $catatan->save();
        return redirect('/catatan')->with('sukses', 'Catatan telah diarsipkan.');
    }

    public function arsip(Request $request)
    {
        $query = Catatan::where('user_id', auth()->id())
            ->where('is_archived', true);

        if ($request->filled('cari')) {
            $keyword = '%' . $request->cari . '%';
            $query->where(function ($q) use ($keyword) {
                $q->where('judul', 'like', $keyword)
                    ->orWhere('isi', 'like', $keyword);
            });
        }

        $urut = $request->get('urut', 'terbaru');
        if ($urut == 'terlama') {
            $query->orderBy('created_at', 'asc');
        } else {
            $query->orderBy('created_at', 'desc');
        }

        $catatan = $query->paginate(5);

        $jumlah_arsip = Catatan::where('user_id', auth()->id())->where('is_archived', true)->count();

        return view('catatan.arsip', compact('catatan', 'jumlah_arsip'));
    }
    public function unarchive($id)
    {
        $catatan = Catatan::where('id', $id)
            ->where('user_id', auth()->id())
            ->firstOrFail();
        $catatan->is_archived = false;
        $catatan->save();
        return redirect('/catatan')->with('sukses', 'Catatan dipulihkan dari arsip.');
    }

    public function export()
    {
        $catatan = Catatan::where('user_id', auth()->id())
            ->where('is_archived', false)
            ->orderBy('created_at', 'desc')
            ->get();

        $filename = 'catatan_aktif_' . date('Y-m-d') . '.xls';

        $headers = [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        return response()->stream(function () use ($catatan) {
            echo "\xEF\xBB\xBF"; // UTF-8 BOM agar karakter khusus & emoji tampil rapi
            echo '<table border="1" cellpadding="6" cellspacing="0" style="border-collapse: collapse;">';
            echo '<thead>';
            echo '<tr style="background-color: #f0f0f0; font-weight: bold;">';
            echo '<th>No</th>';
            echo '<th>Judul</th>';
            echo '<th>Isi</th>';
            echo '<th>Tanggal Dibuat</th>';
            echo '</tr>';
            echo '</thead>';
            echo '<tbody>';

            foreach ($catatan as $index => $item) {
                echo '<tr>';
                echo '<td>' . ($index + 1) . '</td>';
                echo '<td>' . e($item->judul) . '</td>';
                echo '<td>' . nl2br(e($item->isi)) . '</td>';
                echo '<td>' . e($item->created_at->format('d F Y H:i')) . '</td>';
                echo '</tr>';
            }

            echo '</tbody>';
            echo '</table>';
        }, 200, $headers);
    }

    public function importForm()
    {
        return view('catatan.import');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:csv,txt|max:2048'
        ]);

        $file = $request->file('file');
        $handle = fopen($file->getPathname(), 'r');

        // Lewati header
        fgetcsv($handle);

        $jumlah = 0;
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) >= 2) {
                Catatan::create([
                    'user_id' => auth()->id(),
                    'judul' => $row[0],
                    'isi' => $row[1],
                    'is_archived' => false,
                    'created_at' => $row[2] ?? now(),
                    'updated_at' => now()
                ]);
                $jumlah++;
            }
        }

        fclose($handle);

        return redirect('/catatan')->with('sukses', "Berhasil mengimpor {$jumlah} catatan.");
    }
}
