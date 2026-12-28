<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\PlatformSetting;
use App\Services\AnalyticsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FinanceController extends Controller
{
    public function __construct(private readonly AnalyticsService $analytics) {}

    public function index(Request $request): View
    {
        $period = (string) $request->string('period', 'month');
        $range = $this->analytics->resolveDateRange(
            $period,
            $request->input('start_date'),
            $request->input('end_date')
        );

        $metrics = $this->analytics->summaryForRange($range['start'], $range['end']);
        $platforms = PlatformSetting::query()->orderBy('id')->get();

        return view('admin.finance.index', [
            'range' => $range,
            'metrics' => $metrics,
            'platforms' => $platforms,
            'expenseCategories' => Expense::categories(),
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:2', 'max:80'],
            'category' => ['required', Rule::in(array_keys(Expense::categories()))],
            'amount' => ['required', 'numeric', 'min:100', 'max:1000000000'],
            'expense_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'min:2', 'max:250'],
        ], [
            'title.required' => 'Nama pengeluaran wajib diisi.',
            'title.min' => 'Nama pengeluaran minimal 2 karakter.',
            'title.max' => 'Nama pengeluaran maksimal 80 karakter.',
            'category.required' => 'Pilih kategori pengeluaran.',
            'amount.required' => 'Nominal pengeluaran wajib diisi.',
            'amount.numeric' => 'Nominal pengeluaran harus berupa angka.',
            'amount.min' => 'Nominal pengeluaran minimal Rp 100.',
            'expense_date.required' => 'Tanggal pengeluaran wajib diisi.',
            'expense_date.date' => 'Format tanggal pengeluaran tidak valid.',
            'notes.min' => 'Catatan pengeluaran minimal 2 karakter.',
            'notes.max' => 'Catatan pengeluaran maksimal 250 karakter.',
        ]);

        Expense::query()->create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'amount' => $validated['amount'],
            'expense_date' => $validated['expense_date'],
            'notes' => $validated['notes'] ?? null,
        ]);

        return back()->with('success', 'Pengeluaran operasional berhasil dicatat.');
    }

    public function destroyExpense(Expense $expense): RedirectResponse
    {
        $expense->delete();

        return back()->with('success', 'Catatan pengeluaran berhasil dihapus.');
    }

    public function updateCommissions(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'commissions' => ['required', 'array'],
            'commissions.*.commission_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'commissions.*.fixed_fee' => ['nullable', 'numeric', 'min:0'],
        ]);

        foreach ($validated['commissions'] as $id => $row) {
            PlatformSetting::query()->where('id', $id)->update([
                'commission_percentage' => $row['commission_percentage'],
                'fixed_fee' => $row['fixed_fee'] ?? 0,
            ]);
        }

        return back()->with('success', 'Pengaturan persentase komisi platform berhasil diperbarui.');
    }
}
