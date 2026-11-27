@php
    $selectedDate = old('booking_date', $selectedDate ?? $availability->first()?->available_date?->toDateString());
    $slotsByDate = $availability->keyBy(fn ($slot) => $slot->available_date->toDateString());
    $firstMonth = $availability->first()?->available_date?->copy()->startOfMonth();
    $lastMonth = $availability->last()?->available_date?->copy()->startOfMonth();
    $currentBooking = $booking ?? null;
@endphp

<fieldset>
    <legend class="text-sm font-bold text-slate-800">{{ $calendarTitle ?? 'Choose an available date' }}</legend>
    <p class="mt-1 text-xs text-slate-500">{{ $calendarHelp ?? 'Highlighted dates are available for booking. Grey dates are not available.' }}</p>

    <div class="mt-3 rounded-2xl border border-slate-200 bg-slate-50 p-3 sm:p-5" data-date-calendar data-availability-url="{{ $availabilityUrl ?? '' }}">
        <div class="mb-4 flex items-center justify-between gap-3 rounded-xl bg-white p-2 shadow-sm ring-1 ring-slate-200">
            <button class="btn btn-light !min-h-9 !px-3 !py-2 text-sm" type="button" data-calendar-previous aria-label="Previous month">← <span class="hidden sm:inline">Previous</span></button>
            <strong class="text-center text-sm text-slate-800" data-calendar-month-label></strong>
            <button class="btn btn-light !min-h-9 !px-3 !py-2 text-sm" type="button" data-calendar-next aria-label="Next month"><span class="hidden sm:inline">Next</span> →</button>
        </div>
        @php
            $monthIndex = 0;
        @endphp
        @while ($firstMonth && $lastMonth && $firstMonth->lte($lastMonth))
            <section aria-label="{{ $firstMonth->format('F Y') }}" data-calendar-month @if($monthIndex > 0) hidden @endif>
                <div class="mb-2 grid grid-cols-7 gap-1 text-center text-[10px] font-bold uppercase tracking-wide text-slate-400 sm:gap-2 sm:text-[11px]">
                    <span>Sun</span><span>Mon</span><span>Tue</span><span>Wed</span><span>Thu</span><span>Fri</span><span>Sat</span>
                </div>
                <div class="grid grid-cols-7 gap-1 sm:gap-2">
                    @for ($blank = 0; $blank < $firstMonth->dayOfWeek; $blank++)
                        <span aria-hidden="true"></span>
                    @endfor

                    @for ($day = 1; $day <= $firstMonth->daysInMonth; $day++)
                        @php
                            $calendarDate = $firstMonth->copy()->day($day);
                            $slot = $slotsByDate->get($calendarDate->toDateString());
                            $slotsRemaining = $slot
                                ? $slot->remainingSlots() + ($currentBooking && $slot->available_date->isSameDay($currentBooking->booking_date) ? $currentBooking->num_guests : 0)
                                : 0;
                        @endphp

                        @if ($slot && $slotsRemaining > 0)
                            <label class="cursor-pointer" data-date-cell data-date="{{ $calendarDate->toDateString() }}">
                                <input class="peer sr-only" type="radio" name="booking_date" value="{{ $calendarDate->toDateString() }}" @checked($selectedDate === $calendarDate->toDateString()) required>
                                <span class="flex min-h-14 flex-col items-center justify-center rounded-lg border border-sky-200 bg-white px-1 py-1 text-center shadow-sm transition hover:border-emerald-500 hover:bg-emerald-50 peer-checked:border-emerald-600 peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:[&>small]:text-white sm:min-h-16 sm:rounded-xl">
                                    <b class="text-sm leading-none">{{ $day }}</b>
                                    <small class="mt-1 text-[9px] font-semibold text-emerald-700 peer-checked:text-white sm:text-[10px]">{{ $slotsRemaining }} slots</small>
                                </span>
                            </label>
                        @else
                            <span class="flex min-h-14 items-start justify-end rounded-lg border border-transparent bg-slate-100 p-1 text-xs font-medium text-slate-300 sm:min-h-16 sm:rounded-xl sm:p-2">{{ $day }}</span>
                        @endif
                    @endfor
                </div>
            </section>

            @php
                $firstMonth = $firstMonth->copy()->addMonth()->startOfMonth();
                $monthIndex++;
            @endphp
        @endwhile
    </div>
</fieldset>
