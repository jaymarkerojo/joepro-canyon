<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\PackageAvailability;
use Illuminate\Http\Request;

class PackageController extends Controller
{
    public function index(Request $request)
    {
        $query = Package::query()->where('is_available', true)->latest();

        if ($request->filled('q')) {
            $search = $request->q;

            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $packages = $query->paginate(9);

        return view('packages.index', compact('packages'));
    }

    public function show(Package $package)
    {
        abort_unless($package->is_available, 404);
        $package->ensureBookingWindow();

        $package->load([
            'availability' => fn ($query) => $query
                ->where('available_date', '>=', today())
                ->where('is_blocked', false)
                ->orderBy('available_date')
                ->limit(6),
        ]);

        return view('packages.show', compact('package'));
    }

    public function create()
    {
        $this->requireRole('operator');

        return view('operator.packages.create');
    }

    public function store(Request $request)
    {
        $this->requireRole('operator');

        $data = $request->validate($this->packageRules());
        $data['difficulty'] = in_array($data['package_type'], ['hotel', 'airbnb'], true) ? 'moderate' : $data['difficulty'];
        $data['inclusions'] = $this->linesToArray($data['inclusions'] ?? null);
        $data['operator_id'] = auth()->id();
        $data['image'] = $this->storeImage($request);

        $package = Package::create($data);
        $package->ensureBookingWindow();

        return redirect()->route('operator.packages.index')
            ->with('success', 'Package added successfully.');
    }

    public function operatorIndex()
    {
        $this->requireRole('operator');

        $query = Package::withCount('bookings')
            ->where('operator_id', auth()->id())
            ->where('is_available', true)
            ->latest();

        return view('operator.packages.index', ['packages' => $query->paginate(15)]);
    }

    public function edit(Package $package)
    {
        $this->authorizeOperator($package);

        return view('operator.packages.edit', compact('package'));
    }

    public function update(Request $request, Package $package)
    {
        $this->authorizeOperator($package);

        $data = $request->validate($this->packageRules(includeAvailability: true));
        $data['difficulty'] = in_array($data['package_type'], ['hotel', 'airbnb'], true) ? 'moderate' : $data['difficulty'];

        $data['inclusions'] = $this->linesToArray($data['inclusions'] ?? null);
        $data['is_available'] = $request->boolean('is_available');
        if ($request->hasFile('image')) {
            $data['image'] = $this->storeImage($request);
        }

        $package->update($data);

        return redirect()->route('operator.packages.index')->with('success', 'Package updated successfully.');
    }

    public function availability(Package $package)
    {
        $this->authorizeOperator($package);
        $package->ensureBookingWindow();
        $availability = $package->availability()
            ->whereDate('available_date', '>=', today())
            ->where(function ($query) use ($package) {
                $query->where('is_blocked', true)
                    ->orWhere('slots_booked', '>', 0)
                    ->orWhere('slots_total', '!=', $package->max_guests);
            })
            ->orderBy('available_date')->get();

        return view('operator.packages.availability', compact('package', 'availability'));
    }

    public function storeAvailability(Request $request, Package $package)
    {
        $this->authorizeOperator($package);
        $data = $request->validate([
            'available_date' => ['required', 'date', 'after_or_equal:today'],
            'slots_total' => ['required', 'integer', 'min:1', 'max:1000'],
            'is_blocked' => ['nullable', 'boolean'],
        ]);

        $date = $package->availability()->firstOrNew(['available_date' => $data['available_date']]);
        abort_if($date->exists && $data['slots_total'] < $date->slots_booked, 422, 'Total slots cannot be lower than already booked slots.');
        $date->slots_total = $data['slots_total'];
        $date->is_blocked = $request->boolean('is_blocked');
        $date->save();

        return back()->with('success', $request->boolean('is_blocked') ? 'Date blocked. Tourists can no longer select it.' : 'Date opened for booking.');
    }

    public function destroyAvailability(Package $package, PackageAvailability $availability)
    {
        $this->authorizeOperator($package);
        abort_unless($availability->package_id === $package->id, 404);
        abort_if($availability->slots_booked > 0, 422, 'Schedules with reserved slots cannot be deleted. Change its capacity instead.');
        $availability->delete();

        return back()->with('success', 'Custom schedule removed. The standard booking window will restore it when this experience is opened again.');
    }

    public function apiIndex(Request $request)
    {
        return response()->json(Package::query()->where('is_available', true)->latest()->paginate(12));
    }

    public function apiShow(Package $package)
    {
        abort_unless($package->is_available, 404);

        return response()->json($package->load(['operator:id,full_name', 'availability']));
    }

    public function apiAvailability(Package $package)
    {
        abort_unless($package->is_available, 404);
        $package->ensureBookingWindow();

        return response()->json($package->availability()
            ->whereDate('available_date', '>=', today())
            ->where('is_blocked', false)
            ->whereColumn('slots_booked', '<', 'slots_total')
            ->orderBy('available_date')->get());
    }

    private function authorizeOperator(Package $package): void
    {
        $this->requireRole('operator');
        abort_unless($package->operator_id === auth()->id(), 403);
    }

    /** Validation shared by the create and edit package forms. */
    private function packageRules(bool $includeAvailability = false): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:150'],
            'package_type' => ['required', 'in:standard,private,hotel,airbnb'],
            'description' => ['nullable', 'string'],
            'inclusions' => ['nullable', 'string'],
            'important_notes' => ['nullable', 'string', 'max:3000'],
            'location' => ['required', 'string', 'max:150'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration_hours' => ['required', 'numeric', 'min:0.5'],
            'max_guests' => ['required', 'integer', 'min:1', 'max:15'],
            // Difficulty is relevant only to canyoneering activities, not hotel rooms.
            'difficulty' => ['nullable', 'in:easy,moderate,challenging'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];

        if ($includeAvailability) {
            $rules['is_available'] = ['nullable', 'boolean'];
        }

        return $rules;
    }

    /** Save an uploaded image and return the browser-accessible path. */
    private function storeImage(Request $request): ?string
    {
        if (! $request->hasFile('image')) {
            return null;
        }

        $storedPath = $request->file('image')->store('packages', 'public');

        return 'storage/'.$storedPath;
    }

    /** Convert the one-item-per-line input into package inclusions. */
    private function linesToArray(?string $lines): ?array
    {
        if (! $lines) {
            return null;
        }

        return collect(preg_split('/\r\n|\r|\n/', $lines))
            ->map(fn (string $line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}
