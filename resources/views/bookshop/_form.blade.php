@php
    $item = $item ?? null;
    $selectedCategory = old('category', $item?->category?->value ?? 'books');
    $costValue = old('cost_price', $item?->cost_price);
    $costHasAmount = filled($costValue);
@endphp

<div class="field">
    <span class="field-label">Category</span>
    <div class="pill-group blue">
        @foreach ($categories as $cat)
            <label class="m-0">
                <input type="radio" name="category" value="{{ $cat->value }}" @checked($selectedCategory === $cat->value) required>
                <span class="pill"><i class="bi {{ $cat->icon() }}"></i> {{ $cat->label() }}</span>
            </label>
        @endforeach
    </div>
    @error('category')<div class="field-error">{{ $message }}</div>@enderror
</div>

<div class="field">
    <label for="name">Item name</label>
    <input type="text" id="name" name="name" class="form-control-x @error('name') is-invalid @enderror"
           value="{{ old('name', $item?->name) }}" maxlength="120" required autofocus autocapitalize="words"
           placeholder="e.g. English Book Class 5 / White shirt / School shoes">
    @error('name')<div class="field-error">{{ $message }}</div>@enderror
</div>

<div class="field">
    <label for="details">Size / class / details (optional)</label>
    <input type="text" id="details" name="details" class="form-control-x @error('details') is-invalid @enderror"
           value="{{ old('details', $item?->details) }}" maxlength="120"
           placeholder="e.g. Class 4, Size M, 100 pages">
    @error('details')<div class="field-error">{{ $message }}</div>@enderror
</div>

<div class="field">
    <label for="quantity">Quantity</label>
    <input type="text" id="quantity" name="quantity" class="form-control-x qty-lg @error('quantity') is-invalid @enderror"
           value="{{ old('quantity', $item?->quantity ?? '') }}" inputmode="numeric" data-money data-qty-input
           placeholder="0" autocomplete="off" required>
    @error('quantity')<div class="field-error">{{ $message }}</div>@enderror
</div>

<div class="row g-2">
    <div class="col-6">
        <div class="field" x-data="{ show: {{ $costHasAmount ? 'false' : 'true' }} }">
            <label for="cost_price">Cost price</label>
            <div class="money-field compact cost-secret">
                <span class="prefix">Rs.</span>
                <input
                    type="text"
                    id="cost_price"
                    name="cost_price"
                    x-ref="cost"
                    value="{{ $costValue }}"
                    inputmode="decimal"
                    data-money="positive"
                    autocomplete="off"
                    placeholder="0"
                    enterkeyhint="done"
                    class="form-control-x {{ $errors->has('cost_price') ? 'is-invalid' : '' }} {{ $costHasAmount ? 'is-masked' : '' }}"
                    :class="{ 'is-masked': !show }"
                    @blur="if (($refs.cost.value || '').trim() !== '') show = false"
                >
                <button type="button" class="cost-eye" @click="show = !show"
                        :aria-label="show ? 'Cost price chhupayein' : 'Cost price dikhayein'"
                        :title="show ? 'Hide cost price' : 'Show cost price'">
                    <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                </button>
            </div>
            <div class="field-hint">Khareed rate</div>
            @error('cost_price')<div class="field-error">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="col-6">
        <x-money-input name="sale_price" label="Sale price" :required="false" :compact="true"
                       :value="$item?->sale_price" hint="Bechne ka rate" />
    </div>
</div>

<div class="field" x-data="imageCapture(@js(['preview' => $item?->hasImage() ? route('bookshop-inventory.image', $item) : null]))">
    <span class="field-label">Item photo (optional)</span>
    <div class="field-hint mb-2">Photo se pata chalega ke kaunsa item hai.</div>
    <div class="photo-preview" x-show="preview" x-cloak>
        <img :src="preview" alt="Item preview">
        <button type="button" class="remove" @click="clear(); if ($refs.removeFlag) $refs.removeFlag.checked = true" aria-label="Remove photo"><i class="bi bi-x-lg"></i></button>
    </div>
    <div x-show="!preview" class="photo-actions">
        <label class="photo-drop mb-0" for="image" @click="$refs.file.setAttribute('capture', 'environment')">
            <i class="bi bi-camera-fill"></i>
            <span x-show="!busy">Take photo</span>
            <span x-show="busy" x-cloak>Compressing…</span>
        </label>
        <button type="button" class="btn-xl btn-sm-x btn-outline-x" @click="$refs.file.removeAttribute('capture'); $refs.file.click()">
            <i class="bi bi-images"></i> Gallery
        </button>
    </div>
    <input type="file" id="image" name="image" accept="image/*" capture="environment" class="d-none" x-ref="file" @change="pick($event); if ($refs.removeFlag) $refs.removeFlag.checked = false">
    <div class="field-hint" x-show="info" x-text="info" x-cloak></div>
    @error('image')<div class="field-error">{{ $message }}</div>@enderror
    @if ($item?->hasImage())
        <label class="check-x mt-2">
            <input type="checkbox" name="remove_image" value="1" x-ref="removeFlag" @checked(old('remove_image'))>
            <span>Photo hata dein</span>
        </label>
    @endif
</div>

<div class="field">
    <label for="notes">Note (optional)</label>
    <textarea id="notes" name="notes" class="form-control-x" rows="2" maxlength="500">{{ old('notes', $item?->notes) }}</textarea>
</div>
