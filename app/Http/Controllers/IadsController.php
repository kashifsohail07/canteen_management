<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreIadsFeeRequest;
use App\Http\Requests\StoreIadsStudentRequest;
use App\Models\IadsStudent;
use App\Services\IadsFeeService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IadsController extends Controller
{
    public function __construct(private IadsFeeService $fees) {}

    public function home(): View
    {
        $students = IadsStudent::query()->where('is_active', true)->get(['current_balance']);
        $remaining = '0.00';
        $dueCount = 0;
        foreach ($students as $student) {
            if (Money::cmp($student->current_balance, 0) > 0) {
                $remaining = Money::add($remaining, $student->current_balance);
                $dueCount++;
            }
        }

        return view('iads.home', [
            'studentCount' => $students->count(),
            'dueCount' => $dueCount,
            'remainingTotal' => $remaining,
            'recent' => IadsStudent::query()->where('is_active', true)->orderByDesc('current_balance')->limit(8)->get(),
        ]);
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $filter = $request->query('filter', 'all');

        $students = IadsStudent::query()
            ->when($q !== '', function ($query) use ($q) {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);
                $query->whereRaw("name LIKE ? ESCAPE '!'", ['%'.$escaped.'%']);
            })
            ->when($filter === 'due', fn ($query) => $query->where('current_balance', '>', 0))
            ->orderBy('name')
            ->paginate(40)
            ->withQueryString();

        return view('iads.index', compact('students', 'q', 'filter'));
    }

    public function create(): View
    {
        return view('iads.create');
    }

    public function store(StoreIadsStudentRequest $request): RedirectResponse
    {
        $student = $this->fees->createStudent($request->validated(), $request->user());

        return redirect()->route('iads.show', $student)->with('success', "Student \"{$student->name}\" add ho gaya.");
    }

    public function show(IadsStudent $iadsStudent): View
    {
        $entries = $iadsStudent->feeEntries()->latest('recorded_at')->latest('id')->paginate(30);

        return view('iads.show', [
            'student' => $iadsStudent,
            'entries' => $entries,
        ]);
    }

    public function charge(StoreIadsFeeRequest $request, IadsStudent $iadsStudent): RedirectResponse
    {
        $data = $request->validated();
        if (! isset($data['amount']) || $data['amount'] === null || $data['amount'] === '') {
            $data['amount'] = $iadsStudent->monthly_fee;
        }
        $this->fees->chargeFee($iadsStudent, $data, $request->user());

        return redirect()->route('iads.show', $iadsStudent)->with('success', 'Fees charge ho gayi.');
    }

    public function pay(StoreIadsFeeRequest $request, IadsStudent $iadsStudent): RedirectResponse
    {
        $this->fees->receivePayment($iadsStudent, $request->validated(), $request->user());

        return redirect()->route('iads.show', $iadsStudent)->with('success', 'Fees receive ho gayi.');
    }
}
