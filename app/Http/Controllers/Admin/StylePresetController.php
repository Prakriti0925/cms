<?php

namespace App\Http\Controllers\Admin;

use App\Core\Enums\Role;
use App\Http\Controllers\Controller;
use App\PageBuilder\Models\StylePreset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StylePresetController extends Controller
{
    private const UNSAFE_CSS_PATTERN = '/(javascript:|expression\s*\(|@import|<\/?script|url\(\s*[\'"]?\s*https?:)/i';

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $presets = StylePreset::query()
            ->where(function ($q) use ($user): void {
                $q->where('visibility', StylePreset::VISIBILITY_SHARED)
                    ->orWhere('created_by', $user->id);
            })
            ->latest('updated_at')
            ->get()
            ->map(fn (StylePreset $p) => $p->toBuilderArray())
            ->values();

        return response()->json([
            'presets' => $presets,
            'can_share' => $this->canManageShared($user),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $validated = $this->validatePresetPayload($request);

        if ($validated['visibility'] === StylePreset::VISIBILITY_SHARED && ! $this->canManageShared($user)) {
            abort(403, 'You do not have permission to publish shared team presets.');
        }

        $preset = DB::transaction(fn () => StylePreset::query()->create([
            ...$validated,
            'created_by' => $user->id,
            'updated_by' => $user->id,
        ]));

        return response()->json(['preset' => $preset->toBuilderArray()], 201);
    }

    public function update(Request $request, StylePreset $stylePreset): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);
        $this->authorizeMutation($user, $stylePreset);

        $validated = $this->validatePresetPayload($request);
        if ($validated['visibility'] === StylePreset::VISIBILITY_SHARED && ! $this->canManageShared($user)) {
            abort(403, 'You do not have permission to publish shared team presets.');
        }

        DB::transaction(function () use ($stylePreset, $validated, $user): void {
            $stylePreset->update([
                ...$validated,
                'updated_by' => $user->id,
            ]);
        });

        return response()->json(['preset' => $stylePreset->fresh()->toBuilderArray()]);
    }

    public function destroy(Request $request, StylePreset $stylePreset): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401);
        $this->authorizeMutation($user, $stylePreset);

        $stylePreset->delete();

        return response()->json(['deleted' => true]);
    }

    private function canManageShared($user): bool
    {
        if (method_exists($user, 'hasRole')) {
            return $user->hasRole(Role::Administrator) || $user->hasRole(Role::Editor);
        }
        return false;
    }

    private function authorizeMutation($user, StylePreset $preset): void
    {
        if ($preset->visibility === StylePreset::VISIBILITY_SHARED) {
            if (! $this->canManageShared($user) && $preset->created_by !== $user->id) {
                abort(403, 'You do not have permission to modify this shared preset.');
            }
            return;
        }
        if ($preset->created_by !== $user->id) {
            abort(403, 'You cannot modify another user\'s personal preset.');
        }
    }

    private function validatePresetPayload(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:160'],
            'category' => ['required', 'string', 'in:Buttons,Cards,Containers,Headings,Text,Images,Hero,Forms'],
            'scope' => ['nullable', 'string', 'in:global,component,local'],
            'visibility' => ['nullable', 'string', 'in:personal,shared'],
            'preview_bg' => ['nullable', 'string', 'max:80'],
            'preview_fg' => ['nullable', 'string', 'max:80'],
            'style' => ['present', 'array'],
        ]);

        $this->assertSafeStyleTree($data['style']);
        foreach (['preview_bg', 'preview_fg'] as $k) {
            if (! empty($data[$k]) && ! $this->isSafeCssValue((string) $data[$k])) {
                throw ValidationException::withMessages([$k => 'Unsafe CSS color value rejected.']);
            }
        }

        return [
            'name' => trim($data['name']),
            'description' => trim((string) ($data['description'] ?? '')),
            'category' => $data['category'],
            'scope' => $data['scope'] ?? 'local',
            'visibility' => $data['visibility'] ?? StylePreset::VISIBILITY_PERSONAL,
            'preview_bg' => $data['preview_bg'] ?? '#f8fafc',
            'preview_fg' => $data['preview_fg'] ?? '#0f172a',
            'style' => $data['style'],
        ];
    }

    private function assertSafeStyleTree(array $style): void
    {
        foreach ($style as $bp => $states) {
            if (! in_array($bp, ['base', 'tablet', 'mobile'], true) || ! is_array($states)) {
                throw ValidationException::withMessages(['style' => 'Invalid responsive breakpoint in style preset.']);
            }
            foreach ($states as $st => $props) {
                if (! in_array($st, ['normal', 'hover', 'focus', 'focus-visible', 'active'], true) || ! is_array($props)) {
                    throw ValidationException::withMessages(['style' => 'Invalid pseudo-state in style preset.']);
                }
                foreach ($props as $prop => $val) {
                    if (! is_string($prop) || ! is_string($val) || ! $this->isSafeCssValue($val)) {
                        throw ValidationException::withMessages(['style' => 'Unsafe CSS declaration rejected.']);
                    }
                }
            }
        }
    }

    private function isSafeCssValue(string $val): bool
    {
        $t = trim($val);
        if ($t === '' || strlen($t) > 500) {
            return false;
        }
        if (str_contains($t, ';') || str_contains($t, '{') || str_contains($t, '}')) {
            return false;
        }
        return preg_match(self::UNSAFE_CSS_PATTERN, $t) !== 1;
    }
}
