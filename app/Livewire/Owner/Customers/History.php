<?php

namespace App\Livewire\Owner\Customers;

use App\Models\CommunicationLog;
use App\Models\customers;
use App\Models\sales;
use App\Traits\HasBusinessAccess;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/** Side panel with a customer's sales, debt and messages. */
class History extends Component
{
    use HasBusinessAccess, WithPagination;

    #[Locked]
    public ?string $customerId = null;

    public string $tab = 'sales';

    #[On('show-customer')]
    public function show(string $id): void
    {
        $this->customerId = $id;
        $this->tab = 'sales';
        $this->resetPage('salesPage');
        $this->resetPage('messagesPage');
    }

    public function close(): void
    {
        $this->customerId = null;
    }

    public function render()
    {
        $customer = $this->customerId
            ? customers::whereIn('business_id', $this->getAccessibleBusinessIds())->withDebt()->with('business:id,name')->find($this->customerId)
            : null;

        if (! $customer) {
            return view('livewire.owner.customers.history', ['customer' => null]);
        }

        $sales = sales::where('customer_id', $customer->id)->where('business_id', $customer->business_id);
        $counted = (clone $sales)->where('sale_status', '!=', 'canceled');

        return view('livewire.owner.customers.history', [
            'customer' => $customer,
            'salesCount' => (clone $counted)->count(),
            'totalSpent' => (float) (clone $counted)->sum('total_amount'),
            'lastSale' => (clone $counted)->latest('sale_date')->first(['id', 'sale_date']),
            'sales' => $this->tab === 'sales'
                ? $sales->with('items.item:id,name')->withSum('payments', 'amount')->latest('sale_date')->paginate(10, pageName: 'salesPage')
                : null,
            'messages' => $this->tab === 'messages'
                ? CommunicationLog::where('customer_id', $customer->id)->where('business_id', $customer->business_id)->latest()->paginate(10, pageName: 'messagesPage')
                : null,
        ]);
    }
}
