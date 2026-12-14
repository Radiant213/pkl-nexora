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
     * Menampilkan catatan PKL dalam 2 tab (Catatan Tim & Catatan Pribadi), urutan pinned di atas.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Note::class);

        $filter = $request->validate([
            'tab' => ['nullable', Rule::in(Note::VISIBILITIES)],
            'search' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', Rule::in(Note::KATEGORI)],
        ]);

        $activeTab = $filter['tab'] ?? Note::VISIBILITY_SHARED;
        $user = $request->user();

        $notes = Note::with('user')
            ->when(
                $activeTab === Note::VISIBILITY_PRIVATE,
                fn (Builder $q) => $q->privateFor($user),
                fn (Builder $q) => $q->shared(),
            )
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
            'activeTab' => $activeTab,
            'sharedCount' => Note::shared()->count(),
            'privateCount' => Note::privateFor($user)->count(),
            'daftarKategori' => Note::KATEGORI,
        ]);
    }

    public function create(Request $request): View
    {
        Gate::authorize('create', Note::class);

        $defaultVisibility = $request->query('visibility') === Note::VISIBILITY_PRIVATE
            ? Note::VISIBILITY_PRIVATE
            : Note::VISIBILITY_SHARED;

        return view('notes.create', [
            'daftarKategori' => Note::KATEGORI,
            'defaultVisibility' => $defaultVisibility,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Note::class);

        $data = $this->validated($request);
        $visibility = $data['visibility'] ?? Note::VISIBILITY_SHARED;

        $fotoPath = $request->hasFile('foto')
            ? $request->file('foto')->store('notes', 'public')
            : null;

        $note = new Note([
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'kategori' => $data['kategori'] ?? null,
            'visibility' => $visibility,
            'foto' => $fotoPath,
            'is_pinned' => $request->boolean('is_pinned'),
            'notified_at' => null,
        ]);
        $note->user_id = $request->user()->id;
        $note->save();

        if ($note->isShared()) {
            $this->kirimNotifikasiTim($note, $request->user());
        }

        return redirect()
            ->route('notes.index', $note->isPrivate() ? ['tab' => Note::VISIBILITY_PRIVATE] : [])
            ->with('success', $note->isPrivate()
                ? 'Catatan pribadi berhasil disimpan.'
                : 'Catatan PKL berhasil ditambahkan.');
    }

    public function show(Note $note): RedirectResponse
    {
        Gate::authorize('view', $note);

        return redirect()->route('notes.index', $note->isPrivate() ? ['tab' => Note::VISIBILITY_PRIVATE] : []);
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

        $wasPrivate = $note->isPrivate();
        $visibility = $request->user()->id === $note->user_id
            ? ($data['visibility'] ?? $note->visibility ?? Note::VISIBILITY_SHARED)
            : $note->visibility;

        $shouldNotifyTeam = $wasPrivate
            && $visibility === Note::VISIBILITY_SHARED
            && $note->notified_at === null;

        $atribut = [
            'judul' => $data['judul'],
            'isi' => $data['isi'],
            'kategori' => $data['kategori'] ?? null,
            'visibility' => $visibility,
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

        if ($shouldNotifyTeam) {
            $this->kirimNotifikasiTim($note, $request->user());
        }

        return redirect()
            ->route('notes.index', $note->isPrivate() ? ['tab' => Note::VISIBILITY_PRIVATE] : [])
            ->with('success', 'Catatan PKL berhasil diperbarui.');
    }

    public function destroy(Note $note): RedirectResponse
    {
        Gate::authorize('delete', $note);

        $redirectParams = $note->isPrivate() ? ['tab' => Note::VISIBILITY_PRIVATE] : [];
        $note->delete();

        return redirect()
            ->route('notes.index', $redirectParams)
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

    private function kirimNotifikasiTim(Note $note, User $actor): void
    {
        $penerima = User::query()->penerimaNotifikasiLain($actor)->get();

        foreach ($penerima as $anggota) {
            Mail::to($anggota->email)->queue(new NoteCreatedMail($note));
        }

        $note->forceFill(['notified_at' => now()])->save();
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
            'visibility' => ['nullable', Rule::in(Note::VISIBILITIES)],
            'foto' => ['nullable', 'image', 'max:2048'],
            'is_pinned' => ['nullable', 'boolean'],
        ];

        if ($includeRemoveFoto) {
            $rules['hapus_foto'] = ['nullable', 'boolean'];
        }

        return $request->validate($rules);
    }
}
