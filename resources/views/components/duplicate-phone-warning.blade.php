@props(['customers'])

@if (filled($customers))
    <div class="p-4 bg-amber-50 border-r-4 border-amber-500 rounded-md shadow-sm">
        <div class="flex">
            <div class="flex-shrink-0">
                <svg class="h-5 w-5 text-amber-500" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="mr-3 flex-1">
                <h3 class="text-sm font-bold text-amber-800">
                    {{ __('تنبيه: رقم التليفون ده مسجّل قبل كده في قائمة عملائك') }}
                </h3>

                <ul class="mt-2 space-y-1.5">
                    @foreach ($customers as $duplicate)
                        <li class="flex items-center justify-between text-sm bg-white/70 rounded px-3 py-1.5">
                            <span class="text-amber-900">
                                <span class="font-semibold">{{ $duplicate['name'] }}</span>
                                <span class="text-amber-700" dir="ltr">{{ $duplicate['phone'] }}</span>
                            </span>
                            <a href="{{ route('customers.edit', $duplicate['id']) }}" class="font-semibold text-xs text-indigo-600 hover:text-indigo-900 uppercase tracking-wider">
                                {{ __('افتح العميل الموجود') }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                <p class="mt-2 text-sm text-amber-700">
                    {{ __('لو ده عميل جديد فعلاً بنفس الرقم، اضغط الزر تحت لتأكيد الحفظ وهيتسجل كسجل منفصل.') }}
                </p>
            </div>
        </div>
    </div>
@endif
