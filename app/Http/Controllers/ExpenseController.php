<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Property;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function store(Request $request, Property $property): RedirectResponse
    {
        $this->authorize('update', $property);

        $data = $request->validate([
            'category' => ['required', 'string', Rule::in(Expense::CATEGORIES)],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'string'],
            'spent_on' => ['required', 'date'],
            'deductible' => ['nullable', 'boolean'],
        ], [
            'category.required' => __('Informe a categoria da despesa.'),
            'category.in' => __('Categoria inválida.'),
            'description.required' => __('Informe uma descrição para a despesa.'),
            'amount.required' => __('Informe o valor da despesa.'),
            'spent_on.required' => __('Informe a data da despesa.'),
            'spent_on.date' => __('A data da despesa é inválida.'),
        ]);

        $cents = $this->parseAmountToCents($data['amount']);
        if ($cents === null || $cents <= 0) {
            return back()->withErrors(['amount' => __('Informe um valor válido maior que zero.')])->withInput();
        }

        $deductible = $request->has('deductible')
            ? $request->boolean('deductible')
            : in_array($data['category'], ['IPTU', 'Condomínio'], true);

        Expense::query()->create([
            'user_id' => $request->user()->id,
            'property_id' => $property->id,
            'category' => $data['category'],
            'description' => trim($data['description']),
            'amount_cents' => $cents,
            'spent_on' => $data['spent_on'],
            'deductible' => $deductible,
        ]);

        return back()->with('status', __('Despesa lançada. O lucro real foi atualizado.'));
    }

    public function destroy(Expense $expense): RedirectResponse
    {
        $this->authorize('delete', $expense);

        $expense->delete();

        return back()->with('status', __('Despesa removida.'))
            ->with('undo', route('expenses.restore', $expense));
    }

    public function restore(Expense $expense): RedirectResponse
    {
        $this->authorize('delete', $expense);

        $expense->restore();

        return back()->with('status', __('Remoção desfeita.'));
    }

    private function parseAmountToCents(string $value): ?int
    {
        $raw = trim($value);
        if ($raw === '') {
            return null;
        }

        // Aceita tanto "120.50" (input number) quanto "1.200,50" (pt-BR)
        $clean = preg_replace('/[^\d,.\s]/', '', $raw);
        if ($clean === null) {
            return null;
        }
        $clean = str_replace(' ', '', $clean);

        if (str_contains($clean, ',')) {
            $clean = str_replace('.', '', $clean);
            $clean = str_replace(',', '.', $clean);
        }

        if ($clean === '' || ! is_numeric($clean)) {
            return null;
        }

        $cents = (int) round(((float) $clean) * 100);

        return $cents > 0 ? $cents : null;
    }
}
