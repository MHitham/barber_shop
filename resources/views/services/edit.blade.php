<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('تعديل الخدمة: ') }} {{ $service->name }}
            </h2>
            <a href="{{ route('services.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                &larr; {{ __('العودة لقائمة الخدمات') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('services.update', $service) }}" class="space-y-6">
                        @csrf
                        @method('PATCH')

                        <!-- Service Name -->
                        <div>
                            <x-input-label for="name" :value="__('اسم الخدمة')" />
                            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $service->name)" required autofocus />
                            <x-input-error class="mt-2" :messages="$errors->get('name')" />
                        </div>

                        <!-- Price (in Pounds) -->
                        <div>
                            <x-input-label for="price" :value="__('السعر الأساسي الافتراضي (بالجنيه)')" />
                            <div class="mt-1 relative rounded-md shadow-sm">
                                <x-text-input id="price" name="price" type="number" step="0.25" min="0" class="block w-full pl-12" :value="old('price', $service->price_in_pounds)" required />
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <span class="text-gray-500 sm:text-sm font-bold">ج.م</span>
                                </div>
                            </div>
                            <p class="mt-1 text-xs text-gray-500">تعديل السعر هنا لا يؤثر على الفواتير القديمة المحفوظة مسبقاً (Snapshot).</p>
                            <x-input-error class="mt-2" :messages="$errors->get('price')" />
                        </div>

                        <!-- Is Active -->
                        <div class="flex items-center">
                            <input type="hidden" name="is_active" value="0">
                            <input id="is_active" name="is_active" type="checkbox" value="1" {{ old('is_active', $service->is_active) ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                            <label for="is_active" class="mr-2 block text-sm font-medium text-gray-700">
                                {{ __('تفعيل الخدمة (متاحة للاختيار في الصالة والفواتير)') }}
                            </label>
                        </div>
                        <x-input-error class="mt-2" :messages="$errors->get('is_active')" />

                        <!-- Actions -->
                        <div class="flex items-center justify-end space-x-3 space-x-reverse pt-4 border-t border-gray-200">
                            <a href="{{ route('services.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150">
                                {{ __('إلغاء') }}
                            </a>
                            <x-primary-button>
                                {{ __('تحديث الخدمة') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
