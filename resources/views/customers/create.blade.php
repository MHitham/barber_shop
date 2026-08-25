<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('إضافة عميل جديد') }}
            </h2>
            <a href="{{ route('customers.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                &larr; {{ __('العودة لقائمة العملاء') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @php($duplicates = session('duplicate_customers'))

            <x-duplicate-phone-warning :customers="$duplicates" />

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('customers.store') }}" class="space-y-6">
                        @csrf

                        {{-- Present only after a duplicate warning: the barber's explicit "save anyway". --}}
                        @if (filled($duplicates))
                            <input type="hidden" name="confirm_duplicate" value="1">
                        @endif

                        <!-- Name -->
                        <div>
                            <x-input-label for="name" :value="__('اسم العميل')" />
                            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus placeholder="مثال: محمد أحمد" />
                            <x-input-error class="mt-2" :messages="$errors->get('name')" />
                        </div>

                        <!-- Phone (optional) -->
                        <div>
                            <x-input-label for="phone" :value="__('رقم التليفون (اختياري)')" />
                            <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full" :value="old('phone')" dir="ltr" placeholder="01012345678" />
                            <p class="mt-1 text-xs text-gray-500">اختياري — ممكن تسجّل العميل بالاسم بس. لو دخّلت رقم لازم يكون موبايل مصري (010 / 011 / 012 / 015)، وبيساعدك تتعرف على العميل لما يرجع.</p>
                            <x-input-error class="mt-2" :messages="$errors->get('phone')" />
                        </div>

                        <!-- Notes -->
                        <div>
                            <x-input-label for="notes" :value="__('ملاحظات (اختياري)')" />
                            <textarea id="notes" name="notes" rows="3" class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm" placeholder="مثال: بيحب الحلاقة قصيرة من الجانبين، حساسية من نوع كريم معين...">{{ old('notes') }}</textarea>
                            <x-input-error class="mt-2" :messages="$errors->get('notes')" />
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center justify-end space-x-3 space-x-reverse pt-4 border-t border-gray-200">
                            <a href="{{ route('customers.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150">
                                {{ __('إلغاء') }}
                            </a>
                            @if (filled($duplicates))
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-amber-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                    {{ __('تأكيد الحفظ كعميل جديد') }}
                                </button>
                            @else
                                <x-primary-button>
                                    {{ __('حفظ العميل') }}
                                </x-primary-button>
                            @endif
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
