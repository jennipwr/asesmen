<?php

namespace App\Http\Controllers;

use App\Models\Mahasiswa;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class AkunController extends Controller
{
    private const KOLOM = [
        'nrp',
        'nama',
        'email',
        'angkatan',
        'program_studi'
    ];

    private const PESAN = [
        'required' => ':attribute wajib diisi.',
        'string' => ':attribute harus berupa teks.',
        'email' => 'Format email tidak valid.',
        'unique' => ':attribute sudah terdaftar.',
        'regex' => ':attribute hanya boleh berisi angka.',
        'integer' => ':attribute harus berupa angka.',
        'between.numeric' => ':attribute harus antara :min dan :max.',
        'min.string' => ':attribute minimal :min karakter.',
        'max.string' => ':attribute maksimal :max karakter.',
        'in' => ':attribute tidak valid.',
    ];

    private const ATRIBUT = [
        'nrp' => 'NRP', 'nama' => 'Nama', 'email' => 'Email', 'password' => 'Kata sandi',
        'angkatan' => 'Angkatan', 'program_studi' => 'Program studi', 'status_akun' => 'Status akun',
    ];

    public function index(Request $request)
    {
        $q = trim($request->string('q')->toString());
        $daftar = Mahasiswa::with('user')->withCount('percobaan')->when($q !== '', fn ($query) => $query->where(fn ($query) => $query->where('nrp', 'like', "%$q%")
            ->orWhereHas('user', fn ($user) => $user->where('nama', 'like', "%$q%")->orWhere('email', 'like', "%$q%")))
        )->orderBy('nrp')->paginate(15)->withQueryString();

        return view('admin.akun.index', compact('daftar', 'q'));
    }

    public function create()
    {
        return view('admin.akun.form', ['mahasiswa' => null]);
    }

    public function show(Mahasiswa $mahasiswa)
    {
        $mahasiswa->load('user')->loadCount('percobaan');

        return view('admin.akun.show', compact('mahasiswa'));
    }

    public function edit(Mahasiswa $mahasiswa)
    {
        return view('admin.akun.form', ['mahasiswa' => $mahasiswa->load('user')->loadCount('percobaan')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->aturan(), self::PESAN, self::ATRIBUT);
        $mahasiswa = DB::transaction(fn () => $this->buat($data));

        return redirect()->route('akun.show', $mahasiswa)->with('success', 'Akun mahasiswa dibuat.');
    }

    public function update(Request $request, Mahasiswa $mahasiswa)
    {
        $data = $request->validate($this->aturan($mahasiswa), self::PESAN, self::ATRIBUT);
        DB::transaction(function () use ($data, $mahasiswa) {
            $mahasiswa->update(Arr::only($data, ['angkatan', 'program_studi']));
            $mahasiswa->user->update(array_filter(
                Arr::only($data, ['nama', 'email', 'password', 'status_akun']), fn ($v) => $v !== null
            ));
        });

        return redirect()->route('akun.show', $mahasiswa)->with('success', 'Akun mahasiswa diperbarui.');
    }

    public function destroy(Mahasiswa $mahasiswa)
    {
        $gagal = ['hapus' => 'Akun tidak bisa dihapus karena sudah memiliki data terkait. Nonaktifkan saja.'];
        if ($mahasiswa->percobaan()->exists()) {
            return back()->withErrors($gagal);
        }
        try {
            DB::transaction(function () use ($mahasiswa) {
                $user = $mahasiswa->user;
                $mahasiswa->delete();
                $user->delete();
            });
        } catch (QueryException $e) {
            if (($e->errorInfo[0] ?? null) !== '23000') {
                throw $e;
            }

            return back()->withErrors($gagal);
        }

        return redirect()->route('akun.index')->with('success', 'Akun mahasiswa dihapus.');
    }

    // Pengecekan satu kolom saat mengetik
    public function cek(Request $request)
    {
        $kolom = $request->validate(['kolom' => ['required', Rule::in(array_keys(self::ATRIBUT))]])['kolom'];
        $mahasiswa = $request->filled('id') ? Mahasiswa::findOrFail($request->input('id')) : null;
        $validator = Validator::make(
            [$kolom => $request->input('nilai')],
            [$kolom => $this->aturan($mahasiswa)[$kolom]],
            self::PESAN, self::ATRIBUT
        );

        return response()->json(['pesan' => $validator->errors()->first($kolom) ?: null]);
    }

    public function cekImpor(Request $request)
    {
        $baris = $this->ambilBaris($request);

        $error = $this->periksa($baris);

        return response()->json([
            'error' => (object) $error
        ]);
    }

    public function impor(Request $request)
    {
        // Validasi password awal untuk seluruh akun.
        $dataPassword = $request->validate([
            'password' => [
                'required',
                'string',
                'min:8',
                'max:72'
            ],
        ], self::PESAN, self::ATRIBUT);

        $password = $dataPassword['password'];

        $baris = $this->ambilBaris($request);

        // Periksa ulang sebelum menyimpan ke database.
        $error = $this->periksa($baris);

        if (! empty($error)) {
            return response()->json([
                'error' => (object) $error
            ], 422);
        }

        // Simpan seluruh akun dalam satu transaksi.
        DB::transaction(function () use ($baris, $password) {
            foreach ($baris as $data) {
                $data['password'] = $password;
                $data['status_akun'] = 'aktif';

                $this->buat($data);
            }
        });

        $jumlah = count($baris);

        session()->flash(
            'success',
            $jumlah . ' akun mahasiswa berhasil diimpor.'
        );

        return response()->json([
            'ok' => true
        ]);
    }

    private function ambilBaris(Request $request): array
    {
        $request->validate([
            'baris' => [
                'required',
                'array',
                'min:1',
                'max:500'
            ],

            'baris.*' => ['array'],
        ]);

        $hasil = [];

        foreach ($request->input('baris') as $baris) {
            $data = [];

            foreach (self::KOLOM as $kolom) {
                $nilai = $baris[$kolom] ?? null;

                if (is_scalar($nilai)) {
                    $nilai = trim((string) $nilai);
                } else {
                    $nilai = '';
                }

                $data[$kolom] = $nilai === ''
                    ? null
                    : $nilai;
            }

            $hasil[] = $data;
        }
        return $hasil;
    }

    private function periksa(array $baris): array
    {
        $aturan = Arr::except(
            $this->aturan(),
            ['status_akun', 'password']
        );

        // Hapus aturan unique karena diperiksa secara terpisah.
        foreach ($aturan as $kolom => $daftarAturan) {
            $aturan[$kolom] = array_filter(
                $daftarAturan,
                function ($aturanKolom) {
                    if ($aturanKolom instanceof Unique) {
                        return false;
                    }

                    if (
                        is_string($aturanKolom)
                        && str_starts_with($aturanKolom, 'unique:')
                    ) {
                        return false;
                    }

                    return true;
                }
            );
        }

        $jumlahDuplikat = [];
        $sudahTerdaftar = [];

        $modelKolom = [
            'nrp' => Mahasiswa::class,
            'email' => User::class
        ];

        // Ambil NRP dan email yang sudah terdaftar.
        foreach ($modelKolom as $kolom => $model) {
            $nilai = array_column($baris, $kolom);

            $nilai = array_filter($nilai, function ($item) {
                return $item !== null && $item !== '';
            });

            $nilaiKecil = array_map(function ($item) {
                return mb_strtolower((string) $item);
            }, $nilai);

            $jumlahDuplikat[$kolom] = array_count_values($nilaiKecil);

            $sudahTerdaftar[$kolom] = $model::whereIn($kolom, $nilai)
                ->pluck($kolom)
                ->map(function ($item) {
                    return mb_strtolower((string) $item);
                })
                ->flip();
        }

        $hasil = [];

        // Validasi setiap baris mahasiswa.
        foreach ($baris as $index => $data) {
            $validator = Validator::make(
                $data,
                $aturan,
                self::PESAN,
                self::ATRIBUT
            );

            $error = $validator->errors();

            foreach (['nrp', 'email'] as $kolom) {
                $nilai = mb_strtolower((string) $data[$kolom]);

                if ($nilai === '') {
                    continue;
                }

                if (isset($sudahTerdaftar[$kolom][$nilai])) {
                    $error->add(
                        $kolom,
                        self::ATRIBUT[$kolom] . ' sudah terdaftar.'
                    );

                } elseif (($jumlahDuplikat[$kolom][$nilai] ?? 0) > 1) {
                    $error->add(
                        $kolom,
                        self::ATRIBUT[$kolom] . ' ganda di dalam berkas.'
                    );
                }
            }

            foreach ($error->keys() as $kolom) {
                $hasil[$index][$kolom] = $error->first($kolom);
            }
        }

        return $hasil;
    }

    private function buat(array $data): Mahasiswa
    {
        $user = User::create(Arr::only($data, ['nama', 'email', 'password', 'status_akun']) + ['role' => 'mahasiswa']);

        return $user->mahasiswa()->create(Arr::only($data, ['nrp', 'angkatan', 'program_studi']));
    }

    private function aturan(?Mahasiswa $mahasiswa = null): array
    {
        $email = Rule::unique('users', 'email');
        if ($mahasiswa) {
            $email->ignore($mahasiswa->id_user, 'id_user');
        }

        return [
            'nrp' => $mahasiswa ? ['exclude'] : ['required', 'string', 'max:15', 'regex:/^[0-9]+$/', 'unique:mahasiswa,nrp'],
            'nama' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', $email],
            'password' => [$mahasiswa ? 'nullable' : 'required', 'string', 'min:8', 'max:72'],
            'angkatan' => ['nullable', 'integer', 'between:1900,2100'],
            'program_studi' => ['nullable', 'string', 'max:100'],
            'status_akun' => ['required', Rule::in(['aktif', 'nonaktif'])],
        ];
    }
}