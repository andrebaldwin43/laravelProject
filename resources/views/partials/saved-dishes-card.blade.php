<h1>Saved Dishes</h1>
@if (session('dish_success'))
    <p role="status" class="text-green-700 text-center mb-3">{{ session('dish_success') }}</p>
@endif
@if ($dishes->isNotEmpty())
    <form action="{{ route('dishes.addToDaily') }}" method="POST" class="flex flex-col gap-3">
        @csrf
        <div class="flex flex-col">
            <label for="dish_id" class="font-medium">Dish</label>
            <select id="dish_id" name="dish_id" required class="bg-amber-50 border border-gray-300 p-2 rounded">
                <option value="">Select a dish</option>
                @foreach ($dishes as $dish)
                    <option value="{{ $dish->id }}" @selected(old('dish_id') == $dish->id)>{{ $dish->name }}</option>
                @endforeach
            </select>
            @error('dish_id') <p role="alert" class="text-red-600 text-sm">{{ $message }}</p> @enderror
        </div>
        <div class="flex flex-col">
            <label for="servings" class="font-medium">Servings</label>
            <input id="servings" name="servings" type="number" value="{{ old('servings', 1) }}"
                min="0.01" max="100" step="0.01" required class="bg-amber-50 border border-gray-300 p-2 rounded">
            @error('servings') <p role="alert" class="text-red-600 text-sm">{{ $message }}</p> @enderror
        </div>
        <p class="text-sm text-gray-600">Nutrition is rounded to whole units.</p>
        <x-form.button title="Add to today's nutrition" />
    </form>
@else
    <p class="text-center mb-3">No saved dishes yet.</p>
@endif
<div class="justify-center flex mt-4">
    <x-link class="bg-green-700 hover:bg-green-900 hover:text-white text-white rounded py-1! px-4!" :href="route('dishes.create')">Create a dish</x-link>
</div>
