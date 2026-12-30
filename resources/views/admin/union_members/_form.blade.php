@php($selectedStatus = old('status', $member?->status ?? 'active'))

<div class="admin-panel-card">
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label" for="union_id">اتحادیه</label>
            <select class="form-control" id="union_id" name="union_id" required>
                <option value="">انتخاب اتحادیه</option>
                @foreach ($unions as $union)
                    <option value="{{ $union->id }}" @selected((string) old('union_id', $member?->union_id) === (string) $union->id)>{{ $union->display_title }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="full_name">نام و نام خانوادگی</label>
            <input class="form-control" id="full_name" name="full_name" value="{{ old('full_name', $member?->full_name) }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="position">سمت عضو</label>
            <input class="form-control" id="position" name="position" value="{{ old('position', $member?->position) }}" placeholder="مثلاً رئیس هیئت‌مدیره">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="image">تصویر عضو هیئت‌مدیره</label>
            <input class="form-control" id="image" name="image" type="file" accept="image/*" data-skip-media-picker>
            <button class="admin-secondary-btn mt-2" type="button" data-media-select-target="image_media_id">انتخاب یا آپلود از کتابخانه</button>
            <select class="d-none" id="image_media_id" name="image_media_id" aria-hidden="true" tabindex="-1">
                <option value="">بدون تغییر / انتخاب تصویر</option>
                @foreach(($mediaItems ?? collect()) as $media)
                    <option value="{{ $media->id }}" data-url="{{ $media->url }}" @selected((string) old('image_media_id', $currentImageMediaId ?? null) === (string) $media->id)>{{ $media->title ?: $media->original_name }}</option>
                @endforeach
            </select>
            <small class="text-muted d-block mt-1">ترجیحاً تصویر پرتره یا مربعی. Upload جدید بر انتخاب کتابخانه اولویت دارد.</small>
            <div class="mt-2" data-union-member-image-preview>
                @if ($member?->image)
                    <img src="{{ $member->image_url }}" alt="تصویر فعلی {{ $member->full_name }}" class="img-fluid rounded" style="width:120px;height:120px;object-fit:cover;object-position:center 20%">
                @endif
            </div>
            @if ($member?->image)
                <label class="d-flex align-items-center gap-2 small mt-2">
                    <input type="hidden" name="remove_image" value="0">
                    <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))>
                    حذف تصویر فعلی
                </label>
            @endif
        </div>
        <div class="col-md-4">
            <label class="form-label" for="sort_order">ترتیب نمایش</label>
            <input class="form-control" id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $member?->sort_order ?? 0) }}">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="national_code">کد ملی</label>
            <input class="form-control" id="national_code" name="national_code" value="{{ old('national_code', $member?->national_code) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="mobile">موبایل</label>
            <input class="form-control" id="mobile" name="mobile" value="{{ old('mobile', $member?->mobile) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="phone">تلفن</label>
            <input class="form-control" id="phone" name="phone" value="{{ old('phone', $member?->phone) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="membership_code">کد عضویت</label>
            <input class="form-control" id="membership_code" name="membership_code" value="{{ old('membership_code', $member?->membership_code) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="business_license_number">شماره پروانه کسب</label>
            <input class="form-control" id="business_license_number" name="business_license_number" value="{{ old('business_license_number', $member?->business_license_number) }}">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="business_name">نام کسب‌وکار</label>
            <input class="form-control" id="business_name" name="business_name" value="{{ old('business_name', $member?->business_name) }}">
        </div>
        <div class="col-md-3">
            <label class="form-label" for="status">وضعیت عضویت</label>
            <select class="form-control" id="status" name="status" required>
                @foreach (\App\Models\UnionMember::STATUSES as $status)
                    <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="is_active">فعال</label>
            <select class="form-control" id="is_active" name="is_active">
                <option value="1" @selected((string) old('is_active', (int) ($member?->is_active ?? true)) === '1')>فعال</option>
                <option value="0" @selected((string) old('is_active', (int) ($member?->is_active ?? true)) === '0')>غیرفعال</option>
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="address">آدرس</label>
            <textarea class="form-control" id="address" name="address" rows="3">{{ old('address', $member?->address) }}</textarea>
        </div>
        <div class="col-12">
            <label class="form-label" for="description">توضیحات</label>
            <textarea class="form-control js-rich-editor" id="description" name="description" rows="4">{{ old('description', $member?->description) }}</textarea>
        </div>
        <div class="col-12">
            <label class="form-label" for="attachments">پیوست‌ها</label>
            <input class="form-control" id="attachments" name="attachments[]" type="file" multiple>
            <small class="text-muted">امکان انتخاب چند فایل وجود دارد. حداکثر حجم هر فایل ۱۰ مگابایت است.</small>
        </div>
        @if ($member?->attachments)
            <div class="col-12">
                <label class="form-label">پیوست‌های فعلی</label>
                <div class="row g-2">
                    @foreach ($member->attachments as $attachment)
                        <div class="col-md-4">
                            <div class="border rounded p-2 h-100">
                                <a href="{{ Storage::url($attachment['path']) }}" target="_blank">{{ $attachment['name'] ?? basename($attachment['path']) }}</a>
                                <label class="d-block small mt-2"><input type="checkbox" name="delete_attachments[]" value="{{ $attachment['path'] }}"> حذف این پیوست</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>

<div class="mt-3 d-flex gap-2">
    <button class="admin-primary-btn" type="submit">{{ auth()->user()->hasRole('super-admin') ? 'ذخیره عضو' : 'ثبت پیشنهاد برای تأیید مدیرکل' }}</button>
    <a class="admin-secondary-btn" href="{{ route('admin.union_members.index') }}">انصراف</a>
</div>

@push('scripts')
<script>
const memberPreview = document.querySelector('[data-union-member-image-preview]');

document.getElementById('image')?.addEventListener('change', (event) => {
    const input = event.currentTarget;
    const file = input.files && input.files[0];
    if (!file || !memberPreview) return;

    const url = URL.createObjectURL(file);
    memberPreview.innerHTML = `<img src="${url}" alt="پیش‌نمایش تصویر عضو" class="img-fluid rounded" style="width:120px;height:120px;object-fit:cover;object-position:center 20%">`;
    memberPreview.querySelector('img')?.addEventListener('load', () => URL.revokeObjectURL(url), { once: true });
});

document.getElementById('image_media_id')?.addEventListener('change', (event) => {
    const option = event.currentTarget.selectedOptions?.[0];
    const url = option?.dataset?.url;
    if (!url || !memberPreview) return;

    memberPreview.innerHTML = `<img src="${url}" alt="پیش‌نمایش تصویر عضو" class="img-fluid rounded" style="width:120px;height:120px;object-fit:cover;object-position:center 20%">`;
});
</script>
@endpush
