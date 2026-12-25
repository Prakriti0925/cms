<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Content\Models\Page;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class StudioBuilderController extends Controller
{
    public function show(Page $page): View
    {
        Gate::authorize('update', $page);

        $apiController = app(BuilderApiController::class);
        $bootstrapPayload = app()->call([$apiController, 'show'], ['page' => $page])->getData(true);

        return view('admin.builder-studio', [
            'page' => $page,
            'bootstrapPayload' => $bootstrapPayload,
            'bootstrapUrl' => route('builder.api.show', ['page' => $page->getKey()], false),
        ]);
    }
}
