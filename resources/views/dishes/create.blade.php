<x-nav />
<x-header title="Create a Dish" />
<x-layout>
    <div class="container bg-slate-300 mx-auto max-w-md p-8 rounded-lg shadow-md mt-10 outline-2 outline-blue-500">
        <p class="mb-4 text-center">Enter nutrition for one serving. Calories are required; other values are optional.</p>
        <form action="{{ route('dishes.store') }}" method="POST" class="flex flex-col [&_label]:text-center">
            @csrf
            <x-form.input name="name" label="Dish name" required maxlength="255" />
            @error('name') <p role="alert" class="text-red-600 text-sm mb-3">{{ $message }}</p> @enderror

            @foreach ([
                'calories' => 'Calories (kcal)',
                'protein' => 'Protein (g)',
                'carbohydrate' => 'Carbohydrate (g)',
                'fat' => 'Fat (g)',
                'fiber' => 'Fiber (g)',
                'sugar' => 'Sugar (g)',
                'cholesterol' => 'Cholesterol (mg)',
                'sodium' => 'Sodium (mg)',
                'saturated_fat' => 'Saturated fat (g)',
            ] as $field => $label)
                <x-form.input :name="$field" :label="$label" type="number" min="0" max="1000000" step="1" :required="$field === 'calories'" />
                @error($field) <p role="alert" class="text-red-600 text-sm mb-3">{{ $message }}</p> @enderror
            @endforeach

            <x-form.button title="Save dish" />
            <x-link class="text-blue-600 hover:underline text-center mt-4" :href="route('dashboard')">Back to dashboard</x-link>
        </form>
    </div>
</x-layout>
