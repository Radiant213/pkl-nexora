<?php

namespace App\Http\Controllers;

use App\Mail\NoteCreatedMail;
use App\Models\Note;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class NoteController extends Controller
{
    /**
     * Menampilkan seluruh catatan PKL (transparan), urutan pinned di atas, dengan filter pencarian & kategori.
     */
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', Rule::in(Note::KATEGORI)],
        ]);

        $notes = Note::with('user')
            ->when(! empty($filter['search']), function (Builder $q) use ($filter) {
                $q->where(function (Builder $q) use ($filter) {
                    $q->where('judul', 'like', "%{$filter['search']}%")
                        ->orWhere('isi', 'like', "%{$filter['search']}%");
                });
            })
            ->when(! empty($filter['kategori']), fn (Builder $q) => $q->where('kategori', $filter['kategori']))
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('notes.index', [
            'notes' => $notes,
            'filter' => $filter,
            'daftarKategori' => Note::KATEGORI,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Note::class);

        return view('notes.create', [
            'daftarKategori' => Note::KATEGORI,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Note::class);

        $data = $this->validated($request);

        $fotoPath = $request->hasFile('foto')
            ? $request->file('foto')->store('notes', 'public')
            : null;

        $note = new Note([
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'kategori' => $data['kategori'] ?? null,
            'foto' => $fotoPath,
            'is_pinned' => $request->boolean('is_pinned'),
        ]);
        $note->user_id = $request->user()->id;
        $note->save();

        $penerima = User::query()->penerimaNotifikasiLain($request->user())->get();
        foreach ($penerima as $anggota) {
            Mail::to($anggota->email)->queue(new NoteCreatedMail($note));
        }

        return redirect()->route('notes.index')
            ->with('success', 'Catatan PKL berhasil ditambahkan.');
    }

    public function edit(Note $note): View
    {
        Gate::authorize('update', $note);

        return view('notes.edit', [
            'note' => $note->load('user'),
            'daftarKategori' => Note::KATEGORI,
        ]);
    }

    public function update(Request $request, Note $note): RedirectResponse
    {
        Gate::authorize('update', $note);

        $data = $this->validated($request, includeRemoveFoto: true);

        $atribut = [
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'kategori' => $data['kategori'] ?? null,
            'is_pinned' => $request->boolean('is_pinned'),
        ];

        if ($request->hasFile('foto')) {
            $fotoBaru = $request->file('foto')->store('notes', 'public');

            if ($note->foto) {
                Storage::disk('public')->delete($note->foto);
            }

            $atribut['foto'] = $fotoBaru;
        } elseif ($request->boolean('hapus_foto') && $note->foto) {
            Storage::disk('public')->delete($note->foto);
            $atribut['foto'] = null;
        }

        $note->update($atribut);

        return redirect()->route('notes.index')
            ->with('success', 'Catatan PKL berhasil diperbarui.');
    }

    public function destroy(Note $note): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $note->delete();

        return redirect()->route('notes.index')
            ->with('success', 'Catatan PKL berhasil dihapus.');
    }

    public function togglePin(Note $note): RedirectResponse
    {
        Gate::authorize('pin', $note);

        $note->update(['is_pinned' => ! $note->is_pinned]);

        return back()->with('success', $note->is_pinned
            ? 'Catatan disematkan ke paling atas.'
            : 'Semat catatan dilepas.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $includeRemoveFoto = false): array
    {
        $rules = [
            'judul' => ['required', 'string', 'max:255'],
            'isi' => ['required', 'string', 'max:10000'],
            'kategori' => ['nullable', Rule::in(Note::KATEGORI)],
            'foto' => ['nullable', 'image', 'max:2048'],
            'is_pinned' => ['nullable', 'boolean'],
        ];

        if ($includeRemoveFoto) {
            $rules['hapus_foto'] = ['nullable', 'boolean'];
        }

        return $request->validate($rules);
    }
}
