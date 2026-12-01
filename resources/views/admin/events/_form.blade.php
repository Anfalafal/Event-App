@php($event = $event ?? null)

<div class="space-y-6">
    <div>
        <x-input-label for="name" value="Nama event" />
        <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                      :value="old('name', $event?->name)" required autofocus />
        <x-input-error :messages="$errors->get('name')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="event_date" value="Tanggal event" />
        <x-text-input id="event_date" name="event_date" type="date" class="mt-1 block w-full"
                      :value="old('event_date', $event?->event_date?->format('Y-m-d'))" required />
        <x-input-error :messages="$errors->get('event_date')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="location" value="Lokasi (opsional)" />
        <x-text-input id="location" name="location" type="text" class="mt-1 block w-full"
                      :value="old('location', $event?->location)" />
        <x-input-error :messages="$errors->get('location')" class="mt-2" />
    </div>
</div>
