<div>
    <x-input-label for="department_id" :value="__('Department')" />
    <select id="department_id" name="department_id" class="mt-1 block w-full rounded-lg border-slate-300 bg-white text-slate-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
        <option value="">{{ __('Not assigned') }}</option>
        @foreach ($departments as $department)
            <option value="{{ $department->id }}" @selected((string) old('department_id', $selected ?? '') === (string) $department->id)>{{ $department->name }}</option>
        @endforeach
    </select>
    <x-input-error :messages="$errors->get('department_id')" class="mt-2" />
</div>
