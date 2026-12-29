<?php

namespace App\Services;

use App\Models\IadsFeeEntry;
use App\Models\IadsStudent;
use App\Models\User;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IadsFeeService
{
    public function createStudent(array $data, User $user): IadsStudent
    {
        return IadsStudent::create([
            'name' => trim($data['name']),
            'phone' => $data['phone'] ?? null,
            'class_name' => $data['class_name'] ?? null,
            'monthly_fee' => Money::of($data['monthly_fee'] ?? 0),
            'current_balance' => '0.00',
            'notes' => $data['notes'] ?? null,
            'is_active' => true,
            'created_by' => $user->id,
        ]);
    }

    public function chargeFee(IadsStudent $student, array $data, User $user): IadsFeeEntry
    {
        return DB::transaction(function () use ($student, $data, $user) {
            $locked = IadsStudent::query()->lockForUpdate()->findOrFail($student->id);
            $amount = Money::of($data['amount']);
            $month = $data['fee_month'] ?? now()->format('Y-m');

            $already = IadsFeeEntry::query()
                ->where('iads_student_id', $locked->id)
                ->where('entry_type', 'charge')
                ->where('fee_month', $month)
                ->exists();

            if ($already) {
                throw ValidationException::withMessages([
                    'fee_month' => 'Is month ki fees pehle se charge ho chuki hai.',
                ]);
            }

            $balance = Money::add($locked->current_balance, $amount);
            $locked->update(['current_balance' => $balance]);

            return IadsFeeEntry::create([
                'iads_student_id' => $locked->id,
                'entry_type' => 'charge',
                'fee_month' => $month,
                'amount' => $amount,
                'balance_after' => $balance,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
                'recorded_at' => now(),
            ]);
        });
    }

    public function receivePayment(IadsStudent $student, array $data, User $user): IadsFeeEntry
    {
        return DB::transaction(function () use ($student, $data, $user) {
            $locked = IadsStudent::query()->lockForUpdate()->findOrFail($student->id);
            $amount = Money::of($data['amount']);
            $balance = Money::sub($locked->current_balance, $amount);
            $locked->update(['current_balance' => $balance]);

            return IadsFeeEntry::create([
                'iads_student_id' => $locked->id,
                'entry_type' => 'payment',
                'fee_month' => $data['fee_month'] ?? null,
                'amount' => $amount,
                'balance_after' => $balance,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user->id,
                'recorded_at' => now(),
            ]);
        });
    }
}
