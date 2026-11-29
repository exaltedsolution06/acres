<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UrlRedirect;
use App\Services\AuditLogger;
use App\Services\ImageProcessor;
use App\Support\Cms;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** One controller for every content type, driven by the registry in config/cms.php. */
class CmsController extends Controller
{
    public function __construct(private AuditLogger $audit)
    {
    }

    public function index(string $type)
    {
        $def = $this->definition($type);
        [$column, $direction] = $def['order'];

        return view('admin.cms.index', [
            'type' => $type, 'def' => $def,
            'items' => $def['model']::orderBy($column, $direction)->orderByDesc('id')->paginate(25),
        ]);
    }

    public function create(string $type)
    {
        $def = $this->definition($type);

        return view('admin.cms.form', ['type' => $type, 'def' => $def, 'item' => new $def['model'], 'tz' => config('marketplace.timezone')]);
    }

    public function store(Request $request, string $type)
    {
        $def = $this->definition($type);
        $request->validate($this->rules($def, null));

        $item = new $def['model'];
        $this->fill($request, $def, $item);
        $item->save();
        $this->afterSave($type, $def, $item, null);
        $this->audit->log("cms.{$type}.created", $item, null, ['label' => $this->label($item)]);

        return redirect()->route('admin.cms.index', $type)->with('success', ucfirst($def['singular']).' created.');
    }

    public function edit(string $type, int $id)
    {
        $def = $this->definition($type);

        return view('admin.cms.form', ['type' => $type, 'def' => $def, 'item' => $def['model']::findOrFail($id), 'tz' => config('marketplace.timezone')]);
    }

    public function update(Request $request, string $type, int $id)
    {
        $def = $this->definition($type);
        $item = $def['model']::findOrFail($id);
        $request->validate($this->rules($def, $item));

        $oldSlug = $item->slug ?? null;
        $this->fill($request, $def, $item);
        $item->save();
        $this->afterSave($type, $def, $item, $oldSlug);
        $this->audit->log("cms.{$type}.updated", $item, null, ['label' => $this->label($item)]);

        return redirect()->route('admin.cms.index', $type)->with('success', ucfirst($def['singular']).' saved.');
    }

    public function destroy(string $type, int $id)
    {
        $def = $this->definition($type);
        $item = $def['model']::findOrFail($id);

        foreach ($def['fields'] as $field) {
            if ($field['type'] === 'image' && $item->{$field['column']}) {
                Storage::disk('uploads')->delete($item->{$field['column']});
            }
        }

        $this->audit->log("cms.{$type}.deleted", $item, ['label' => $this->label($item)]);
        $item->delete();
        Cms::forgetCaches();

        return redirect()->route('admin.cms.index', $type)->with('success', ucfirst($def['singular']).' deleted.');
    }

    // ---------- internals ----------

    private function definition(string $type): array
    {
        $def = config("cms.types.{$type}") ?? abort(404);

        abort_if(($def['super'] ?? false) && ! Auth::guard('admin')->user()?->isSuper(), 403, 'Super admin access required.');

        return $def;
    }

    private function rules(array $def, ?Model $model): array
    {
        $table = (new $def['model'])->getTable();
        $rules = [];

        foreach ($def['fields'] as $f) {
            $base = ! empty($f['required']) ? ['required'] : ['nullable'];

            $rules[$f['name']] = match ($f['type']) {
                'text' => [...$base, 'string', 'max:'.($f['max'] ?? 190)],
                'textarea' => [...$base, 'string', 'max:'.($f['max'] ?? 1000)],
                'markdown' => [...$base, 'string', 'max:50000'],
                'select' => [...$base, Rule::in(array_keys($f['options']))],
                'number' => ['nullable', 'integer', 'min:'.($f['min'] ?? 0), 'max:'.($f['max'] ?? 100000)],
                'datetime' => ['nullable', 'date'],
                'url' => ['nullable', 'max:500', 'regex:#^(https://\S+|/(?!/)\S*)$#'],
                'slug' => ['nullable', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique($table, 'slug')->ignore($model?->id)],
                'image' => [(! $model && ! empty($f['required_on_create'])) ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:max_width=4600,max_height=4600'],
                default => [], // checkbox
            };
        }

        return array_filter($rules);
    }

    /** Copy only the registered fields onto the model; nothing else in the request can reach it. */
    private function fill(Request $request, array $def, Model $item): void
    {
        $tz = config('marketplace.timezone');

        foreach ($def['fields'] as $f) {
            $name = $f['name'];

            switch ($f['type']) {
                case 'checkbox':
                    $item->{$name} = $request->boolean($name);
                    break;

                case 'number':
                    $item->{$name} = $request->filled($name) ? (int) $request->input($name) : ($f['default'] ?? null);
                    break;

                case 'datetime':
                    $item->{$name} = $request->filled($name) ? Carbon::parse($request->input($name), $tz)->utc() : null;
                    break;

                case 'image':
                    $this->fillImage($request, $f, $item);
                    break;

                case 'slug':
                    $item->{$name} = $this->uniqueSlug($def, $item, $request->input('slug') ?: $request->input('title') ?: $request->input('question', 'item'));
                    break;

                default:
                    $item->{$name} = $request->input($name, $f['default'] ?? null);
            }
        }

        if (isset($def['fields']) && collect($def['fields'])->contains('name', 'published_at') && $item->status === 'published' && ! $item->published_at) {
            $item->published_at = now();
        }
    }

    private function fillImage(Request $request, array $field, Model $item): void
    {
        $column = $field['column'];

        if ($request->hasFile($field['name'])) {
            $old = $item->{$column};
            $item->{$column} = $this->storeImage($request->file($field['name']), $field['dir']);

            if ($old) {
                Storage::disk('uploads')->delete($old);
            }
        } elseif ($request->boolean('remove_'.$field['name']) && empty($field['required_on_create']) && $item->{$column}) {
            Storage::disk('uploads')->delete($item->{$column});
            $item->{$column} = null;
        }
    }

    /** Re-encode with GD (strips metadata, limits size); random file name. */
    private function storeImage(UploadedFile $file, string $dir): string
    {
        $disk = Storage::disk('uploads');

        try {
            $processed = app(ImageProcessor::class)->process($file->get());
        } catch (RuntimeException) {
            throw ValidationException::withMessages(['image' => 'That image could not be read.']);
        }

        if ($processed) {
            $path = "site/{$dir}/".Str::uuid().'.jpg';
            $disk->put($path, $processed['main']);

            return $path;
        }

        return $file->store("site/{$dir}", 'uploads');
    }

    private function uniqueSlug(array $def, Model $item, string $source): string
    {
        $base = Str::slug(Str::limit($source, 80, '')) ?: 'item';
        $slug = $base;
        $i = 2;

        while ($def['model']::where('slug', $slug)->when($item->exists, fn ($q) => $q->where('id', '!=', $item->id))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private function afterSave(string $type, array $def, Model $item, ?string $oldSlug): void
    {
        Cms::forgetCaches();

        // A renamed page or post keeps its old address working.
        if (! empty($def['url_prefix']) && $oldSlug && $oldSlug !== $item->slug) {
            $from = $def['url_prefix'].$oldSlug;
            $to = $def['url_prefix'].$item->slug;

            UrlRedirect::where('to_path', $from)->update(['to_path' => $to]);
            UrlRedirect::where('from_path', $to)->delete(); // never redirect a live address
            UrlRedirect::updateOrCreate(['from_path' => $from], ['to_path' => $to, 'status' => 301]);
        }
    }

    private function label(Model $item): string
    {
        return (string) ($item->title ?? $item->name ?? $item->question ?? $item->getKey());
    }
}
