@php($editing = isset($package))

<div class="grid gap-6 lg:grid-cols-[1.1fr_.9fr]">
    <section class="card !rounded-3xl">
        <p class="section-kicker">Basic information</p>
        <div class="mt-5 grid gap-5 sm:grid-cols-2">
            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold">Package title</span><input class="input" name="title" value="{{ old('title', $package->title ?? '') }}" placeholder="Example: Standard Canyoneering Package" required></label>
            <label><span class="mb-2 block text-sm font-bold">Package type</span><select class="input" name="package_type" required>@foreach(['standard' => 'Standard Canyoneering', 'private' => 'Private Canyoneering', 'hotel' => 'Hotel Stay', 'airbnb' => 'Airbnb'] as $value => $label)<option value="{{ $value }}" @selected(old('package_type', $package->package_type ?? 'standard') === $value)>{{ $label }}</option>@endforeach</select></label>
            <label><span class="mb-2 block text-sm font-bold">Location</span><input class="input" name="location" value="{{ old('location', $package->location ?? 'Badian, Cebu') }}" required></label>
            <label><span class="mb-2 block text-sm font-bold">Price (PHP)</span><input class="input" type="number" step="0.01" min="0" name="price" value="{{ old('price', $package->price ?? 2100) }}" required></label>
            <label><span class="mb-2 block text-sm font-bold">Duration in hours</span><input class="input" type="number" step="0.5" min="0.5" name="duration_hours" value="{{ old('duration_hours', $package->duration_hours ?? 5) }}" required></label>
            <label><span class="mb-2 block text-sm font-bold">Maximum guests</span><input class="input" type="number" min="1" max="15" name="max_guests" value="{{ min(15, old('max_guests', $package->max_guests ?? 15)) }}" required><span class="mt-2 block text-xs font-normal text-slate-500">Set the capacity for one booking. Maximum: 15 guests.</span></label>
            <label data-difficulty-field><span class="mb-2 block text-sm font-bold">Canyoneering difficulty</span><select class="input" name="difficulty" required>@foreach(['easy', 'moderate', 'challenging'] as $difficulty)<option value="{{ $difficulty }}" @selected(old('difficulty', $package->difficulty ?? 'moderate') === $difficulty)>{{ ucfirst($difficulty) }}</option>@endforeach</select><span class="mt-2 block text-xs font-normal text-slate-500">Shown only for canyoneering activities.</span></label>
            <label class="sm:col-span-2"><span class="mb-2 block text-sm font-bold">Description</span><textarea class="input" name="description" rows="5" placeholder="Describe who this package is for and what makes it special.">{{ old('description', $package->description ?? '') }}</textarea></label>
        </div>
    </section>

    <div class="space-y-6">
        <section class="card !rounded-3xl">
            <p class="section-kicker">Package image</p>
            <div class="mt-4 {{ !isset($package) || empty($package->image) ? 'hidden' : '' }}" data-image-preview><img id="package-image-preview" class="h-52 w-full rounded-2xl object-cover" src="{{ isset($package) && $package->image ? asset($package->image) : '' }}" alt="Package image preview"></div>
            <label class="mt-4 block"><span class="mb-2 block text-sm font-bold">{{ $editing ? 'Replace image' : 'Upload image' }}</span><input class="input" type="file" name="image" accept="image/jpeg,image/png,image/webp" data-image-input="#package-image-preview"><span class="mt-2 block text-xs leading-5 text-slate-500">JPG, PNG or WebP, up to 5 MB. A wide landscape photo works best.</span></label>
        </section>
        <section class="card !rounded-3xl">
            <p class="section-kicker">What tourists receive</p>
            <label class="mt-4 block"><span class="mb-2 block text-sm font-bold">Inclusions</span><textarea class="input" name="inclusions" rows="7" placeholder="Enter one inclusion per line">{{ old('inclusions', isset($package) ? implode("\n", $package->inclusions ?? []) : '') }}</textarea><span class="mt-2 block text-xs text-slate-500">Use one line for each item, such as Helmet or Tour guide.</span></label>
            <label class="mt-5 block"><span class="mb-2 block text-sm font-bold">Important notes</span><textarea class="input" name="important_notes" rows="4" placeholder="Booking reminders, restrictions, or transport information">{{ old('important_notes', $package->important_notes ?? '') }}</textarea></label>
        </section>
    </div>
</div>

@if($editing)
    <label class="mt-6 flex items-start gap-3 rounded-2xl bg-emerald-50 p-4 ring-1 ring-emerald-100"><input class="mt-1 h-4 w-4 accent-emerald-700" type="checkbox" name="is_available" value="1" @checked(old('is_available', $package->is_available))><span><b class="block text-sm text-emerald-950">Visible and available to tourists</b><small class="mt-1 block text-emerald-800/70">Turn this off to hide the package without deleting its booking history.</small></span></label>
@endif

<div class="mt-7 flex flex-wrap gap-3"><button class="btn btn-primary" type="submit">{{ $editing ? 'Save package changes' : 'Create package' }}</button><a class="btn btn-light" href="{{ route('operator.packages.index') }}">Cancel</a></div>
