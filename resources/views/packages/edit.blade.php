<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('تعديل الباقة: ') }} {{ $package->name }}
            </h2>
            <a href="{{ route('packages.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                &larr; {{ __('العودة لقائمة الباقات') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('packages.update', $package) }}" class="space-y-6">
                        @csrf
                        @method('PATCH')

                        <!-- Package Name -->
                        <div>
                            <x-input-label for="name" :value="__('اسم الباقة')" />
                            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $package->name)" required autofocus />
                            <x-input-error class="mt-2" :messages="$errors->get('name')" />
                        </div>

                        <!-- Price (in Pounds) -->
                        <div>
                            <x-input-label for="price" :value="__('سعر الباقة (بالجنيه)')" />
                            <div class="mt-1 relative rounded-md shadow-sm">
                                <x-text-input id="price" name="price" type="number" step="0.25" min="0" class="block w-full pl-12" :value="old('price', $package->price_in_pounds)" required />
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <span class="text-gray-500 sm:text-sm font-bold">ج.م</span>
                                </div>
                            </div>
                            <p class="mt-1 text-xs text-gray-500">تعديل سعر الباقة لا يؤثر على الفواتير السابقة المحفوظة.</p>
                            <x-input-error class="mt-2" :messages="$errors->get('price')" />
                        </div>

                        <!-- Services Selection -->
                        <div>
                            <x-input-label :value="__('الخدمات المشمولة في الباقة')" />
                            <p class="text-xs text-gray-500 mb-3">اختر الخدمات التي تشملها هذه الباقة:</p>
                            
                            @if ($services->isEmpty())
                                <div class="p-4 bg-amber-50 rounded-md border border-amber-200 text-sm text-amber-800">
                                    لا توجد خدمات مسجلة لديك. <a href="{{ route('services.create') }}" class="font-bold underline">إضافة خدمة جديدة</a>.
                                </div>
                            @else
                                @php
                                    $selectedServiceIds = old('service_ids', $package->services->pluck('id')->toArray());
                                @endphp
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 max-h-60 overflow-y-auto p-3 border border-gray-200 rounded-md bg-gray-50">
                                    @foreach ($services as $service)
                                        <label class="flex items-center p-2.5 bg-white rounded-md border border-gray-200 hover:border-indigo-300 transition-colors cursor-pointer">
                                            <input type="checkbox" name="service_ids[]" value="{{ $service->id }}" {{ in_array($service->id, $selectedServiceIds) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                            <span class="mr-2.5 text-sm font-medium text-gray-800 flex-1">
                                                {{ $service->name }}
                                            </span>
                                            <span class="text-xs font-semibold text-emerald-600">
                                                {{ $service->formatted_price }}
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            @endif
                            <x-input-error class="mt-2" :messages="$errors->get('service_ids')" />
                            <x-input-error class="mt-2" :messages="$errors->get('service_ids.*')" />
                        </div>

                        <!-- Is Active -->
                        <div class="flex items-center">
                            <input type="hidden" name="is_active" value="0">
                            <input id="is_active" name="is_active" type="checkbox" value="1" {{ old('is_active', $package->is_active) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <label for="is_active" class="mr-2 block text-sm font-medium text-gray-700">
                                {{ __('تفعيل الباقة (متاحة للاختيار في الصالة والفواتير)') }}
                            </label>
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('is_active')" />

                        <!-- Actions -->
                        <div class="flex items-center justify-end space-x-3 space-x-reverse pt-4 border-t border-gray-200">
                            <a href="{{ route('packages.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150">
                                {{ __('إلغاء') }}
                            </a>
                            <x-primary-button>
                                {{ __('تحديث الباقة') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
