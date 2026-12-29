@props(['name'])
@error($name)
    <p role="alert" class="mt-2 font-bold text-error">{{ $message }}</p>
@enderror
