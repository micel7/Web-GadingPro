<?php

namespace App\Http\Controllers;

use App\Models\PrimaryProject;
use App\Models\Property;
use App\Services\WebpImageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProjectController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['keyword' => 'nullable|string|max:150']);
        $q = PrimaryProject::where('status', 'published');
        if ($r->filled('keyword')) {
            $q->where(
                fn ($q) => $q
                    ->where('title', 'like', '%'.$r->keyword.'%')
                    ->orWhere('city', 'like', '%'.$r->keyword.'%'),
            );
        }

        return view('projects.index', ['projects' => $q->latest()->paginate(9)->withQueryString()]);
    }

    public function show(PrimaryProject $project)
    {
        abort_unless($project->status === 'published', 404);

        return view('projects.show', compact('project'));
    }

    public function manage()
    {
        return view('projects.manage', ['projects' => PrimaryProject::latest()->paginate(15)]);
    }

    public function create()
    {
        return view('projects.form', ['project' => new PrimaryProject(['status' => 'draft'])]);
    }

    public function edit(PrimaryProject $project)
    {
        return view('projects.form', compact('project'));
    }

    private function save(Request $r, PrimaryProject $project)
    {
        if (
            is_string($r->starting_price) &&
            preg_match('/^\d{1,3}(\.\d{3})+$/', $r->starting_price)
        ) {
            $r->merge(['starting_price' => str_replace('.', '', $r->starting_price)]);
        }
        $data = $r->validate([
            'title' => 'required|string|max:180',
            'developer' => 'nullable|string|max:150',
            'property_type' => ['required', Rule::in(Property::TYPES)],
            'description' => 'required|string|max:15000',
            'address' => 'required|string|max:255',
            'province' => 'required|string|max:100',
            'city' => 'required|string|max:100',
            'area' => 'required|string|max:100',
            'starting_price' => 'required|numeric|min:1|max:99999999999999',
            'contact_phone' => ['nullable', 'regex:/^\+?[0-9]{9,15}$/'],
            'status' => 'required|in:draft,published',
            'images' => 'array|max:6',
            'images.*' => 'image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);
        unset($data['images']);
        $newPaths = [];
        $previous = $project->images ?? [];
        try {
            foreach ($r->file('images', []) as $file) {
                $newPaths[] = app(WebpImageService::class)->store($file, 'projects');
            }
            if ($newPaths) {
                $data['images'] = $newPaths;
            }
            if (! $project->exists) {
                $data['slug'] = Str::slug($data['title']).'-'.Str::lower(Str::random(8));
            }
            $project->fill($data)->save();
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($newPaths);
            throw $e;
        }
        if ($newPaths) {
            Storage::disk('public')->delete($previous);
        }

        return redirect()
            ->route('admin.projects.index')
            ->with('success', 'Proyek primary berhasil disimpan.');
    }

    public function store(Request $r)
    {
        return $this->save($r, new PrimaryProject);
    }

    public function update(Request $r, PrimaryProject $project)
    {
        return $this->save($r, $project);
    }

    public function destroy(PrimaryProject $project)
    {
        $project->delete();

        return back()->with('success', 'Proyek diarsipkan.');
    }
}
