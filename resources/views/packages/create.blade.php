@extends('layouts.app')

@section('content')

<div class="mx-auto max-w-3xl px-4 py-10">

    <div class="card">

        <h1 class="text-3xl font-black">
            Add package
        </h1>

        @if ($errors->any())

            <div class="mt-5 rounded-lg bg-red-50 p-4 text-red-700">

                <ul class="list-disc pl-5">

                    @foreach ($errors->all() as $error)

                        <li>{{ $error }}</li>

                    @endforeach

                </ul>

            </div>

        @endif


        <form
            class="mt-8 grid gap-4 md:grid-cols-2"
            method="POST"
            action="{{ route('operator.packages.store') }}"
            enctype="multipart/form-data"
        >

            @csrf


            {{-- TITLE --}}
            <input
                class="input md:col-span-2"
                type="text"
                name="title"
                value="{{ old('title') }}"
                placeholder="Package title"
                required
            >


            {{-- LOCATION --}}
            <input
                class="input"
                type="text"
                name="location"
                value="{{ old('location') }}"
                placeholder="Location"
                required
            >


            {{-- PRICE --}}
            <input
                class="input"
                type="number"
                step="0.01"
                min="0"
                name="price"
                value="{{ old('price') }}"
                placeholder="Price"
                required
            >


            {{-- DURATION --}}
            <input
                class="input"
                type="number"
                step="0.1"
                min="0.5"
                name="duration_hours"
                value="{{ old('duration_hours', 4) }}"
                placeholder="Duration hours"
                required
            >


            {{-- MAXIMUM GUESTS --}}
            <input
                class="input"
                type="number"
                min="1"
                name="max_guests"
                value="{{ old('max_guests', 10) }}"
                placeholder="Max guests"
                required
            >


            {{-- DIFFICULTY --}}
            <select
                class="input"
                name="difficulty"
                required
            >

                <option
                    value="easy"
                    {{ old('difficulty') == 'easy' ? 'selected' : '' }}
                >
                    Easy
                </option>

                <option
                    value="moderate"
                    {{ old('difficulty', 'moderate') == 'moderate' ? 'selected' : '' }}
                >
                    Moderate
                </option>

                <option
                    value="challenging"
                    {{ old('difficulty') == 'challenging' ? 'selected' : '' }}
                >
                    Challenging
                </option>

            </select>


            {{-- IMAGE --}}
            <div class="md:col-span-2">

                <label
                    for="image"
                    class="mb-2 block font-bold"
                >
                    Package Image
                </label>

                <input
                    class="input w-full"
                    type="file"
                    id="image"
                    name="image"
                    accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    onchange="previewImage(event)"
                >

                <p class="mt-2 text-sm text-slate-500">
                    JPG, JPEG, PNG or WEBP. Maximum 5 MB.
                </p>

                @error('image')

                    <p class="mt-2 text-sm text-red-600">
                        {{ $message }}
                    </p>

                @enderror

            </div>


            {{-- IMAGE PREVIEW --}}
            <div
                id="previewContainer"
                class="hidden md:col-span-2"
            >

                <p class="mb-2 font-bold">
                    Image Preview
                </p>

                <img
                    id="imagePreview"
                    src=""
                    alt="Package image preview"
                    class="h-72 w-full rounded-xl object-cover"
                >

            </div>


            {{-- DESCRIPTION --}}
            <textarea
                class="input md:col-span-2"
                name="description"
                rows="5"
                placeholder="Description"
            >{{ old('description') }}</textarea>


            <button
                type="submit"
                class="btn btn-primary md:col-span-2"
            >
                Create package
            </button>

        </form>

    </div>

</div>


<script>

function previewImage(event)
{
    const input = event.target;

    const preview =
        document.getElementById('imagePreview');

    const container =
        document.getElementById('previewContainer');

    if (input.files && input.files[0])
    {
        preview.src =
            URL.createObjectURL(input.files[0]);

        container.classList.remove('hidden');
    }
    else
    {
        preview.src = '';

        container.classList.add('hidden');
    }
}

</script>

@endsection