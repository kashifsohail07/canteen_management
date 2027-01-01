@php
    $item = $item ?? null;
    $schools = $schools ?? collect();
    $selectedCategory = old('category', $item?->category?->value ?? 'books');
    $selectedGender = old('gender', $item?->gender?->value);
    $selectedUniformType = old('uniform_type', $item?->uniform_type?->value);
    $selectedQuality = old('quality', $item?->quality?->value);
    $selectedSizeGroup = old('size_group', $item?->size_group?->value);
    $selectedSchoolId = old('bookshop_school_id', $item?->bookshop_school_id ?? ($defaultSchoolId ?? null));
    $selectedSize = old('size', $item?->size);
    $costValue = old('cost_price', $item?->cost_price);
    $costHasAmount = filled($costValue);
    $apparelSelected = in_array($selectedCategory, ['uniform', 'sweater'], true);
    $namedHidden = in_array($selectedCategory, ['uniform', 'sweater', 'shoes'], true);
    $specSelected = in_array($selectedCategory, ['uniform', 'sweater', 'shoes'], true);
    $uniformSelected = $selectedCategory === 'uniform';
    $shoesSelected = $selectedCategory === 'shoes';
    $sweaterSelected = $selectedCategory === 'sweater';
    $numberedSizes = \App\Models\BookshopItem::numberedSizes();
    $kidsShoeSizes = \App\Models\BookshopItem::kidsShoeSizes();
    $adultShoeSizes = \App\Models\BookshopItem::adultShoeSizes();
    if (filled($selectedSize) && ! $shoesSelected && ! in_array((string) $selectedSize, $numberedSizes, true)) {
        $numberedSizes[] = (string) $selectedSize;
    }
    if ($shoesSelected && filled($selectedSize)) {
        $shoeSizesForGroup = \App\Models\BookshopItem::shoeSizes((string) $selectedSizeGroup);
        if ($selectedSizeGroup === 'kids' && ! in_array((string) $selectedSize, $kidsShoeSizes, true)) {
            $kidsShoeSizes[] = (string) $selectedSize;
        }
        if ($selectedSizeGroup === 'adult' && ! in_array((string) $selectedSize, $adultShoeSizes, true)) {
            $adultShoeSizes[] = (string) $selectedSize;
        }
        unset($shoeSizesForGroup);
    }
    $bookClasses = \App\Models\BookshopItem::bookClasses();
    $selectedClass = old('details', $selectedCategory === 'books' ? $item?->details : null);
    if (filled($selectedClass) && ! in_array((string) $selectedClass, $bookClasses, true)) {
        $bookClasses[] = (string) $selectedClass;
    }
    $booksSelected = $selectedCategory === 'books';
    $lookupStock = $item === null;
@endphp

<div x-data="{
        category: @js($selectedCategory),
        gender: @js($selectedGender),
        uniformType: @js($selectedUniformType),
        quality: @js($selectedQuality),
        sizeGroup: @js($selectedSizeGroup),
        size: @js(filled($selectedSize) ? (string) $selectedSize : ''),
        schoolId: @js(filled($selectedSchoolId) ? (string) $selectedSchoolId : ''),
        kidsSizes: @js($kidsShoeSizes),
        adultSizes: @js($adultShoeSizes),
        apparelSizes: @js($numberedSizes),
        lookupEnabled: @js($lookupStock),
        lookupUrl: @js(route('bookshop-inventory.item-stock')),
        preserveFilled: @js(old('quantity') !== null),
        existingItemId: '',
        filledFromLookup: false,
        lookupSeq: 0,
        init() {
            this.rebuildSizeOptions();
            this.$watch('category', () => this.syncSize());
            this.$watch('gender', () => this.lookupStock());
            this.$watch('uniformType', () => this.lookupStock());
            this.$watch('quality', () => this.lookupStock());
            this.$watch('sizeGroup', () => this.syncSize());
            this.lookupStock();
        },
        currentSizes() {
            if (this.category === 'shoes') {
                if (this.sizeGroup === 'kids') return this.kidsSizes;
                if (this.sizeGroup === 'adult') return this.adultSizes;
                return [];
            }
            if (this.category === 'uniform' || this.category === 'sweater') return this.apparelSizes;
            return [];
        },
        rebuildSizeOptions() {
            const select = document.getElementById('size');
            if (!select) return;
            const sizes = this.currentSizes();
            const keep = String(this.size || '');
            select.innerHTML = '';
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = 'Select size';
            select.appendChild(placeholder);
            sizes.forEach((opt) => {
                const option = document.createElement('option');
                option.value = String(opt);
                option.textContent = String(opt);
                select.appendChild(option);
            });
            this.size = sizes.map(String).includes(keep) ? keep : '';
            select.value = this.size;
        },
        syncSize() {
            this.rebuildSizeOptions();
            this.lookupStock();
        },
        canLookup() {
            if (this.category === 'sweater') return this.size && this.gender && this.schoolId;
            if (this.category === 'uniform') return this.size && this.gender && this.schoolId && this.uniformType;
            if (this.category === 'shoes') return this.size && this.gender && this.quality && this.sizeGroup;
            return false;
        },
        fillField(id, value) {
            const el = document.getElementById(id);
            if (!el) return;
            el.value = value ?? '';
            el.dispatchEvent(new Event('input', { bubbles: true }));
        },
        clearLookupFill() {
            if (!this.filledFromLookup) return;
            this.fillField('quantity', '');
            this.fillField('cost_price', '');
            this.fillField('sale_price', '');
            this.filledFromLookup = false;
            this.existingItemId = '';
        },
        async lookupStock() {
            if (!this.lookupEnabled) return;
            if (!this.canLookup()) {
                this.clearLookupFill();
                return;
            }
            const seq = ++this.lookupSeq;
            const params = new URLSearchParams({
                category: this.category,
                size: this.size,
                gender: this.gender,
            });
            if (this.category === 'sweater' || this.category === 'uniform') params.set('bookshop_school_id', this.schoolId);
            if (this.category === 'uniform') params.set('uniform_type', this.uniformType);
            if (this.category === 'shoes') {
                params.set('quality', this.quality);
                params.set('size_group', this.sizeGroup);
            }
            try {
                const res = await fetch(this.lookupUrl + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) return;
                const data = await res.json();
                if (seq !== this.lookupSeq) return;
                if (!data.found) {
                    this.clearLookupFill();
                    return;
                }
                if (!this.preserveFilled) {
                    this.fillField('quantity', data.quantity);
                    this.fillField('cost_price', data.cost_price);
                    this.fillField('sale_price', data.sale_price);
                    this.filledFromLookup = true;
                }
                this.preserveFilled = false;
                this.existingItemId = String(data.id);
            } catch (e) {}
        }
     }">
@if ($lookupStock)
    <input type="hidden" name="existing_item_id" :value="existingItemId">
@endif
<div class="field">
    <span class="field-label">Category</span>
    <div class="pill-group blue">
        @foreach ($categories as $cat)
            <label class="m-0">
                <input type="radio" name="category" value="{{ $cat->value }}" @checked($selectedCategory === $cat->value) required
                       x-model="category">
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
           placeholder="e.g. English Book"
           :required="category !== 'sweater' && category !== 'uniform' && category !== 'shoes'"
           :disabled="category === 'sweater' || category === 'uniform' || category === 'shoes'">
    @error('name')<div class="field-error">{{ $message }}</div>@enderror
</div>

<div class="field" x-show="category === 'books'" @unless ($booksSelected) x-cloak @endunless>
    <label for="book_class">Class</label>
    <select id="book_class" name="details" class="form-select-x @error('details') is-invalid @enderror"
            :required="category === 'books'"
            :disabled="category !== 'books'">
        <option value="">Select class</option>
        @foreach ($bookClasses as $classOption)
            <option value="{{ $classOption }}" @selected((string) $selectedClass === (string) $classOption)>{{ $classOption }}</option>
        @endforeach
    </select>
    @error('details')<div class="field-error">{{ $message }}</div>@enderror
</div>

<div class="field" x-show="category === 'copies' || category === 'stationery'" @if ($booksSelected || $specSelected) x-cloak @endif>
    <label for="details">Details (optional)</label>
    <input type="text" id="details" name="details" class="form-control-x @error('details') is-invalid @enderror"
           value="{{ old('details', ($booksSelected || $specSelected) ? '' : $item?->details) }}" maxlength="120"
           placeholder="e.g. 100 pages"
           :disabled="category !== 'copies' && category !== 'stationery'">
    @error('details')<div class="field-error">{{ $message }}</div>@enderror
</div>

<div x-show="category === 'uniform' || category === 'sweater' || category === 'shoes'" @unless ($specSelected) x-cloak @endunless>
    <div class="field">
        <span class="field-label">Gender</span>
        <div class="pill-group blue">
            @foreach (\App\Enums\BookshopGender::cases() as $gender)
                <label class="m-0">
                    <input type="radio" name="gender" value="{{ $gender->value }}" @checked($selectedGender === $gender->value)
                           x-model="gender"
                           @change="uniformType = ''"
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
        <div class="field-hint mb-2" x-show="!gender">Select Boys or Girls first.</div>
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
        <span class="field-label">Kids / Adult</span>
        <div class="pill-group blue">
            @foreach (\App\Enums\BookshopShoeSizeGroup::cases() as $sizeGroup)
                <label class="m-0">
                    <input type="radio" name="size_group" value="{{ $sizeGroup->value }}" @checked($selectedSizeGroup === $sizeGroup->value)
                           @change="sizeGroup = '{{ $sizeGroup->value }}'"
                           :required="category === 'shoes'"
                           :disabled="category !== 'shoes'">
                    <span class="pill">{{ $sizeGroup->label() }}</span>
                </label>
            @endforeach
        </div>
        @error('size_group')<div class="field-error">{{ $message }}</div>@enderror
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

    <div class="field" x-show="category === 'uniform' || category === 'sweater'" @unless ($apparelSelected) x-cloak @endunless>
        <label for="bookshop_school_id">School</label>
        @if ($schools->isEmpty())
            <div class="field-hint mb-2">Add a school first.</div>
            <a href="{{ route('bookshop-schools.index') }}" class="btn-xl btn-sm-x btn-outline-x">Add School</a>
        @else
            <select id="bookshop_school_id" name="bookshop_school_id" class="form-select-x @error('bookshop_school_id') is-invalid @enderror"
                    x-model="schoolId"
                    @change="lookupStock()"
                    :required="category === 'uniform' || category === 'sweater'"
                    :disabled="category !== 'uniform' && category !== 'sweater'">
                <option value="">Select school</option>
                @foreach ($schools as $school)
                    <option value="{{ $school->id }}" @selected((string) $selectedSchoolId === (string) $school->id)>{{ $school->name }}</option>
                @endforeach
            </select>
            <div class="field-hint"><a href="{{ route('bookshop-schools.index') }}">Add a new school</a></div>
        @endif
        @error('bookshop_school_id')<div class="field-error">{{ $message }}</div>@enderror
    </div>

    <div class="field" x-show="category === 'uniform' || category === 'sweater' || category === 'shoes'" @unless ($specSelected) x-cloak @endunless>
        <label for="size">Size</label>
        <div class="field-hint mb-2" x-show="category === 'shoes' && !sizeGroup">Select Kids or Adult first.</div>
        <select id="size" name="size" class="form-select-x @error('size') is-invalid @enderror"
                x-model="size"
                @change="lookupStock()"
                :required="category === 'uniform' || category === 'sweater' || category === 'shoes'"
                :disabled="(category !== 'uniform' && category !== 'sweater' && category !== 'shoes') || (category === 'shoes' && !sizeGroup)">
            <option value="">Select size</option>
            @php
                $initialSizes = $shoesSelected
                    ? \App\Models\BookshopItem::shoeSizes((string) $selectedSizeGroup)
                    : $numberedSizes;
                if ($shoesSelected && filled($selectedSize) && ! in_array((string) $selectedSize, $initialSizes, true) && $selectedSizeGroup) {
                    $initialSizes[] = (string) $selectedSize;
                }
            @endphp
            @foreach ($initialSizes as $sizeOption)
                <option value="{{ $sizeOption }}" @selected((string) $selectedSize === (string) $sizeOption)>{{ $sizeOption }}</option>
            @endforeach
        </select>
        @error('size')<div class="field-error">{{ $message }}</div>@enderror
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
                        :aria-label="show ? 'Hide cost price' : 'Show cost price'"
                        :title="show ? 'Hide cost price' : 'Show cost price'">
                    <i class="bi" :class="show ? 'bi-eye-slash' : 'bi-eye'"></i>
                </button>
            </div>
            <div class="field-hint">Purchase rate</div>
            @error('cost_price')<div class="field-error">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="col-6">
        <x-money-input name="sale_price" label="Sale price" :required="false" :compact="true"
                       :value="$item?->sale_price" hint="Selling price" />
    </div>
</div>

<div class="field" x-data="imageCapture(@js(['preview' => $item?->hasImage() ? route('bookshop-inventory.image', $item) : null]))">
    <span class="field-label">Item photo (optional)</span>
    <div class="field-hint mb-2">Optional. Helps identify the item.</div>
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
            <span>Remove photo</span>
        </label>
    @endif
</div>

<div class="field">
    <label for="notes">Note (optional)</label>
    <textarea id="notes" name="notes" class="form-control-x" rows="2" maxlength="500">{{ old('notes', $item?->notes) }}</textarea>
</div>
</div>
