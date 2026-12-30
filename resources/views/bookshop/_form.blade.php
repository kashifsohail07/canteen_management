@php
    $item = $item ?? null;
    $schools = $schools ?? collect();
    $selectedCategory = old('category', $item?->category?->value ?? 'books');
    $selectedGender = old('gender', $item?->gender?->value);
    $selectedUniformType = old('uniform_type', $item?->uniform_type?->value);
    $selectedQuality = old('quality', $item?->quality?->value);
    $selectedSchoolId = old('bookshop_school_id', $item?->bookshop_school_id);
    $costValue = old('cost_price', $item?->cost_price);
    $costHasAmount = filled($costValue);
    $apparelSelected = in_array($selectedCategory, ['uniform', 'sweater'], true);
    $namedHidden = in_array($selectedCategory, ['uniform', 'sweater', 'shoes'], true);
    $specSelected = in_array($selectedCategory, ['uniform', 'sweater', 'shoes'], true);
    $uniformSelected = $selectedCategory === 'uniform';
    $shoesSelected = $selectedCategory === 'shoes';
@endphp

<div x-data="{ category: @js($selectedCategory), gender: @js($selectedGender), uniformType: @js($selectedUniformType), quality: @js($selectedQuality) }">
<div class="field">
    <span class="field-label">Category</span>
    <div class="pill-group blue">
        @foreach ($categories as $cat)
            <label class="m-0">
                <input type="radio" name="category" value="{{ $cat->value }}" @checked($selectedCategory === $cat->value) required
                       @change="category = '{{ $cat->value }}'">
                <span class="pill"><i class="bi {{ $cat->icon() }}"></i> {{ $cat->label() }}</span>
            </label>
        @endforeach
    </div>
    @error('category')<div class="field-error">{{ $message }}</div>@enderror
</div>

<div class="field" x-show="category !== 'sweater' && category !== 'uniform' && category !== 'shoes'" @if ($namedHidden) x-cloak @endif>
    <label for="name">Item name</label>
    <input type="text" id="name" name="name" class="form-control-x @error('name') is-invalid @enderror"
           value="{{ old('name', $namedHidden ? '' : $item?->name) }}" maxlength="120" autofocus autocapitalize="words"
           placeholder="e.g. English Book Class 5"
           :required="category !== 'sweater' && category !== 'uniform' && category !== 'shoes'"
           :disabled="category === 'sweater' || category === 'uniform' || category === 'shoes'">
    @error('name')<div class="field-error">{{ $message }}</div>@enderror
</div>

<div class="field" x-show="category !== 'uniform' && category !== 'sweater' && category !== 'shoes'" @if ($specSelected) x-cloak @endif>
    <label for="details">Class / details (optional)</label>
    <input type="text" id="details" name="details" class="form-control-x @error('details') is-invalid @enderror"
           value="{{ old('details', $specSelected ? '' : $item?->details) }}" maxlength="120"
           placeholder="e.g. Class 4, 100 pages"
           :disabled="category === 'uniform' || category === 'sweater' || category === 'shoes'">
    @error('details')<div class="field-error">{{ $message }}</div>@enderror
</div>

<div x-show="category === 'uniform' || category === 'sweater' || category === 'shoes'" @unless ($specSelected) x-cloak @endunless>
    <div class="field">
        <span class="field-label">Gender</span>
        <div class="pill-group blue">
            @foreach (\App\Enums\BookshopGender::cases() as $gender)
                <label class="m-0">
                    <input type="radio" name="gender" value="{{ $gender->value }}" @checked($selectedGender === $gender->value)
                           @change="gender = '{{ $gender->value }}'; uniformType = ''"
                           :required="category === 'uniform' || category === 'sweater' || category === 'shoes'"
                           :disabled="category !== 'uniform' && category !== 'sweater' && category !== 'shoes'">
                    <span class="pill">{{ $gender->label() }}</span>
                </label>
            @endforeach
        </div>
        @error('gender')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <div class="field" x-show="category === 'uniform'" @unless ($uniformSelected) x-cloak @endunless>
        <span class="field-label">Type</span>
        <div class="field-hint mb-2" x-show="!gender">Pehle Boys ya Girls chunein.</div>
        <div class="pill-group blue" x-show="gender === 'boys'" x-cloak>
            @foreach (\App\Enums\BookshopUniformType::forGender(\App\Enums\BookshopGender::Boys) as $type)
                <label class="m-0">
                    <input type="radio" name="uniform_type" value="{{ $type->value }}" @checked($selectedUniformType === $type->value)
                           @change="uniformType = '{{ $type->value }}'"
                           :required="category === 'uniform' && gender === 'boys'"
                           :disabled="category !== 'uniform' || gender !== 'boys'">
                    <span class="pill">{{ $type->label() }}</span>
                </label>
            @endforeach
        </div>
        <div class="pill-group blue" x-show="gender === 'girls'" x-cloak>
            @foreach (\App\Enums\BookshopUniformType::forGender(\App\Enums\BookshopGender::Girls) as $type)
                <label class="m-0">
                    <input type="radio" name="uniform_type" value="{{ $type->value }}" @checked($selectedUniformType === $type->value)
                           @change="uniformType = '{{ $type->value }}'"
                           :required="category === 'uniform' && gender === 'girls'"
                           :disabled="category !== 'uniform' || gender !== 'girls'">
                    <span class="pill">{{ $type->label() }}</span>
                </label>
            @endforeach
        </div>
        @error('uniform_type')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <div class="field" x-show="category === 'shoes'" @unless ($shoesSelected) x-cloak @endunless>
        <span class="field-label">Quality</span>
        <div class="pill-group blue">
            @foreach (\App\Enums\BookshopShoeQuality::cases() as $quality)
                <label class="m-0">
                    <input type="radio" name="quality" value="{{ $quality->value }}" @checked($selectedQuality === $quality->value)
                           @change="quality = '{{ $quality->value }}'"
                           :required="category === 'shoes'"
                           :disabled="category !== 'shoes'">
                    <span class="pill">{{ $quality->label() }}</span>
                </label>
            @endforeach
        </div>
        @error('quality')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <div class="field">
        <label for="size">Size</label>
        <input type="text" id="size" name="size" class="form-control-x @error('size') is-invalid @enderror"
               value="{{ old('size', $item?->size) }}" maxlength="40" list="bookshop-size-options"
               placeholder="e.g. 32, M, XL" autocomplete="off"
               :required="category === 'uniform' || category === 'sweater' || category === 'shoes'"
               :disabled="category !== 'uniform' && category !== 'sweater' && category !== 'shoes'">
        <datalist id="bookshop-size-options">
            @foreach (\App\Models\BookshopItem::SIZE_OPTIONS as $sizeOption)
                <option value="{{ $sizeOption }}"></option>
            @endforeach
        </datalist>
        <div class="field-hint">Uniform, sweater aur shoes ki class nahi hoti — size likhein.</div>
        @error('size')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <div class="field" x-show="category === 'uniform' || category === 'sweater'" @unless ($apparelSelected) x-cloak @endunless>
        <label for="bookshop_school_id">School</label>
        @if ($schools->isEmpty())
            <div class="field-hint mb-2">Pehle school add karein.</div>
            <a href="{{ route('bookshop-schools.index') }}" class="btn-xl btn-sm-x btn-outline-x">Add School</a>
        @else
            <select id="bookshop_school_id" name="bookshop_school_id" class="form-select-x @error('bookshop_school_id') is-invalid @enderror"
                    :required="category === 'uniform' || category === 'sweater'"
                    :disabled="category !== 'uniform' && category !== 'sweater'">
                <option value="">Select school</option>
                @foreach ($schools as $school)
                    <option value="{{ $school->id }}" @selected((string) $selectedSchoolId === (string) $school->id)>{{ $school->name }}</option>
                @endforeach
            </select>
            <div class="field-hint"><a href="{{ route('bookshop-schools.index') }}">Naya school add karein</a></div>
        @endif
        @error('bookshop_school_id')<div class="field-error">{{ $message }}</div>@enderror
    </div>
</div>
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
