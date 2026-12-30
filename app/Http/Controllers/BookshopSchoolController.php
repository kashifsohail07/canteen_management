<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookshopSchoolRequest;
use App\Models\BookshopSchool;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BookshopSchoolController extends Controller
{
    public function index(): View
    {
        Gate::authorize('viewAny', BookshopSchool::class);

        return view('bookshop.schools', [
            'schools' => BookshopSchool::query()->orderBy('name')->get(),
            'isAdmin' => (bool) request()->user()?->isAdmin(),
        ]);
    }

    public function store(StoreBookshopSchoolRequest $request): RedirectResponse
    {
        $school = BookshopSchool::create([
            'name' => $request->validated('name'),
            'is_active' => true,
        ]);

        return redirect()
            ->route('bookshop-schools.index')
            ->with('success', "School add: {$school->name}");
    }

    public function destroy(BookshopSchool $bookshopSchool): RedirectResponse
    {
        Gate::authorize('delete', $bookshopSchool);

        $name = $bookshopSchool->name;
        $bookshopSchool->delete();

        return redirect()
            ->route('bookshop-schools.index')
            ->with('success', "School \"{$name}\" delete ho gaya.");
    }
}
