<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('خُد كوبون جديد') }}
            </h2>
            <a href="{{ route('queue-tickets.index') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                &larr; {{ __('العودة لطابور اليوم') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <form method="POST" action="{{ route('queue-tickets.store') }}" class="space-y-6">
                        @csrf

                        <!-- Queue number -->
                        <div>
                            <x-input-label for="number" :value="__('رقم الدور')" />
                            <x-text-input id="number" name="number" type="number" min="1" max="9999" step="1"
                                class="mt-1 block w-full text-2xl font-bold text-center"
                                :value="old('number', $suggestedNumber)" dir="ltr" required autofocus />
                            <p class="mt-1 text-xs text-gray-500">
                                الرقم اللي مكتوب على الكوبون اللي هتديه للعميل. الرقم اللي بعد آخر رقم إديته النهاردة هو
                                <span class="font-semibold" dir="ltr">{{ $suggestedNumber }}</span>،
                                بس انت حر تكتب أي رقم تاني — بما فيها رقم كوبون خلص أو اتلغى، بشرط مايكونش مستخدم دلوقتي في طابورك.
                            </p>
                            <x-input-error class="mt-2" :messages="$errors->get('number')" />
                        </div>

                        <div class="pt-4 border-t border-gray-200">
                            <h3 class="text-sm font-semibold text-gray-700">بيانات العميل (اختيارية بالكامل)</h3>
                            <p class="mt-1 text-xs text-gray-500">
                                سيبها فاضية وخلاص لو العميل قاعد مستني جوه. املاها لو هو مستني برّه وعايز تعرف ترجّعله،
                                أو عايز تسجّله في قائمة عملائك.
                            </p>
                        </div>

                        <!-- Customer name (optional) -->
                        <div>
                            <x-input-label for="customer_name" :value="__('اسم العميل (اختياري)')" />
                            <x-text-input id="customer_name" name="customer_name" type="text" class="mt-1 block w-full"
                                :value="old('customer_name')" placeholder="مثال: محمد أحمد" />
                            <x-input-error class="mt-2" :messages="$errors->get('customer_name')" />
                        </div>

                        <!-- Customer phone (optional) -->
                        <div>
                            <x-input-label for="customer_phone" :value="__('رقم تليفون العميل (اختياري)')" />
                            <x-text-input id="customer_phone" name="customer_phone" type="text" class="mt-1 block w-full"
                                :value="old('customer_phone')" dir="ltr" placeholder="01012345678" />
                            <p class="mt-1 text-xs text-gray-500">
                                لو الرقم مسجّل عندك قبل كده، الكوبون هيتربط بنفس العميل تلقائي بدل ما يتعمل عميل جديد.
                                لو دخّلت رقم، لازم تدخّل الاسم كمان.
                            </p>
                            <x-input-error class="mt-2" :messages="$errors->get('customer_phone')" />
                        </div>

                        <!-- Actions -->
                        <div class="flex items-center justify-end space-x-3 space-x-reverse pt-4 border-t border-gray-200">
                            <a href="{{ route('queue-tickets.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                {{ __('إلغاء') }}
                            </a>
                            <x-primary-button>
                                {{ __('إنشاء الكوبون') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
