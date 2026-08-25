<?php

namespace App\Http\Controllers;

use App\Http\Requests\Customer\StoreCustomerRequest;
use App\Http\Requests\Customer\UpdateCustomerRequest;
use App\Models\Customer;
use App\Services\CustomerLookupService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerLookupService $lookup)
    {
    }

    /**
     * Display a listing of the barber's customers.
     */
    public function index(Request $request): View
    {
        $customers = $request->user()
            ->customers()
            ->orderBy('name')
            ->get();

        return view('customers.index', compact('customers'));
    }

    /**
     * Show the form for creating a new customer.
     */
    public function create(): View
    {
        return view('customers.create');
    }

    /**
     * Store a newly created customer in storage.
     *
     * A phone already used inside this barber's own list produces a WARNING, never a block:
     * the barber is sent back to the form with the matches and decides whether to open the
     * existing customer or confirm a second record with the same number.
     */
    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        $data = $request->customerData();

        if (! $request->boolean('confirm_duplicate')) {
            $duplicates = $this->lookup->findDuplicatesByPhone($request->user(), $data['phone']);

            if ($duplicates->isNotEmpty()) {
                return redirect()
                    ->route('customers.create')
                    ->withInput()
                    ->with('duplicate_customers', $this->duplicatePayload($duplicates));
            }
        }

        $request->user()->customers()->create($data);

        return redirect()
            ->route('customers.index')
            ->with('status', 'تمت إضافة العميل بنجاح');
    }

    /**
     * Show the form for editing the specified customer.
     */
    public function edit(Customer $customer): View
    {
        $this->authorize('update', $customer);

        return view('customers.edit', compact('customer'));
    }

    /**
     * Update the specified customer in storage.
     *
     * Same warning-not-block rule as store(), excluding the customer being edited.
     */
    public function update(UpdateCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->authorize('update', $customer);

        $data = $request->customerData();

        if (! $request->boolean('confirm_duplicate')) {
            $duplicates = $this->lookup->findDuplicatesByPhone($request->user(), $data['phone'], $customer->id);

            if ($duplicates->isNotEmpty()) {
                return redirect()
                    ->route('customers.edit', $customer)
                    ->withInput()
                    ->with('duplicate_customers', $this->duplicatePayload($duplicates));
            }
        }

        $customer->update($data);

        return redirect()
            ->route('customers.index')
            ->with('status', 'تم تحديث بيانات العميل بنجاح');
    }

    /**
     * Shape the matches into plain arrays before flashing them.
     *
     * Session payloads are JSON-serialized (config/session.php: 'serialization' => 'json'),
     * so flashing Eloquent models would come back as bare arrays on the next request and
     * break the view. Keeping it primitive makes the payload identical either way.
     *
     * @param  Collection<int, Customer>  $duplicates
     * @return array<int, array{id: int, name: string, phone: string|null}>
     */
    private function duplicatePayload(Collection $duplicates): array
    {
        return $duplicates->map(fn (Customer $customer): array => [
            'id' => $customer->id,
            'name' => $customer->name,
            'phone' => $customer->formatted_phone,
        ])->all();
    }
}
