<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('إدارة العملاء') }}
            </h2>
            <a href="{{ route('customers.create') }}" class="inline-flex items-center px-4 py-2 bg-amber-700 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-amber-800 active:bg-amber-900 focus:outline-none focus:ring-2 focus:ring-amber-600 focus:ring-offset-2 transition ease-in-out duration-150">
                <svg class="w-4 h-4 ml-1.5 -mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                {{ __('إضافة عميل جديد') }}
            </a>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-5">

            @if (session('status'))
                <div class="p-4 bg-green-50 border-r-4 border-green-500 rounded-lg shadow-sm">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-green-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="mr-3">
                            <p class="text-sm font-medium text-green-800">{{ session('status') }}</p>
                        </div>
                    </div>
                </div>
            @endif

            <div class="bg-white overflow-hidden shadow-sm rounded-lg border border-amber-100">
                <div class="p-5 text-gray-900">
                    @if ($customers->isEmpty())
                        <div class="text-center py-12">
                            <svg class="mx-auto h-12 w-12 text-amber-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <h3 class="mt-2 text-base font-semibold text-gray-900">لا يوجد عملاء مسجلين بعد</h3>
                            <p class="mt-1 text-sm text-gray-500">سجّل عملاءك بالاسم ورقم التليفون (اختياري) لتتعرف عليهم لما يرجعوا.</p>
                            <div class="mt-6">
                                <a href="{{ route('customers.create') }}" class="inline-flex items-center px-4 py-2 bg-amber-700 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-amber-800">
                                    {{ __('إضافة أول عميل') }}
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-amber-100">
                                <thead class="bg-amber-50">
                                    <tr>
                                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-amber-800 uppercase tracking-wider">
                                            اسم العميل
                                        </th>
                                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-amber-800 uppercase tracking-wider">
                                            رقم التليفون
                                        </th>
                                        <th scope="col" class="px-6 py-3 text-right text-xs font-semibold text-amber-800 uppercase tracking-wider">
                                            ملاحظات
                                        </th>
                                        <th scope="col" class="px-6 py-3 text-left text-xs font-semibold text-amber-800 uppercase tracking-wider">
                                            الإجراءات
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-100">
                                    @foreach ($customers as $customer)
                                        <tr class="hover:bg-amber-50 transition-colors duration-150">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="text-sm font-semibold text-gray-900">{{ $customer->name }}</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                @if ($customer->phone)
                                                    <div class="text-sm text-gray-700 font-mono" dir="ltr">{{ $customer->formatted_phone }}</div>
                                                @else
                                                    <span class="text-xs text-gray-400">بدون رقم</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4">
                                                @if ($customer->notes)
                                                    <div class="text-sm text-gray-600 max-w-xs truncate" title="{{ $customer->notes }}">{{ $customer->notes }}</div>
                                                @else
                                                    <span class="text-xs text-gray-400">—</span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-left text-sm font-medium">
                                                <a href="{{ route('customers.edit', $customer) }}" class="text-amber-700 hover:text-amber-900 font-semibold text-xs uppercase tracking-wider">
                                                    تعديل
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>

