@php
    $publicationLocked = \App\Support\ContentUnionAccess::unionId(auth()->user()) !== null && ! auth()->user()->hasPermission('posts.publish');
    $selectedStatus = old('status', in_array($post?->status, $statuses, true) ? $post->status : 'draft');
    // Display the saved date for every status, including a deliberate backdate.
    $defaultPublicationDate = $post?->published_at;
    $selectedType = old('type', $post?->type ?? 'news');
    $selectedHomepagePosition = old('homepage_position', $post?->homepage_position ?? 'normal');
    $isImportantNews = (bool) old('is_important', $post?->is_important ?? false);
    $keywordSource = old('meta_keywords', $post?->meta_keywords ?? '');
    $metaKeywords = collect(is_array($keywordSource) ? $keywordSource : preg_split('/[,\n،]+/u', (string) $keywordSource))
        ->map(fn ($keyword) => trim((string) $keyword))
        ->filter()
        ->values();
@endphp

@php
    $workspaceTabs = [
        ['id' => 'identity', 'title' => 'اطلاعات خبر'],
        ['id' => 'publication', 'title' => 'انتشار و نمایش'],
        ['id' => 'article', 'title' => 'متن خبر'],
        ['id' => 'media', 'title' => 'تصاویر و گالری'],
        ['id' => 'seo', 'title' => 'سئو و توضیحات'],
    ];
    $workspaceEyebrow = 'تحریریه اخبار';
    $workspaceHeading = $post ? 'ویرایش خبر' : 'ایجاد خبر جدید';
    $workspaceDescription = 'محتوا، انتشار و تصاویر را جداگانه تنظیم کنید؛ همه بخش‌ها با یک ذخیره ثبت می‌شوند.';
@endphp

<div class="admin-form-workspace" data-admin-form-workspace data-admin-workspace-kind="post">
    @include('admin.partials.form-workspace-tabs')
<section class="admin-workspace-pane is-active" id="admin-form-pane-identity" role="tabpanel" aria-labelledby="admin-form-tab-identity" tabindex="0" data-admin-workspace-pane="identity">
<div class="admin-panel-card admin-workspace-panel"><div class="row g-3">
        <div class="col-md-8">
            <label class="form-label" for="title">عنوان خبر</label>
            <input class="form-control" id="title" name="title" value="{{ old('title', $post?->title) }}" required>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="slug">اسلاگ</label>
            <input class="form-control" id="slug" name="slug" value="{{ old('slug', $post?->slug) }}" dir="rtl">
            <small class="text-muted d-block mt-1">نشانی نهایی: {{ url('/news') }}/<span id="slugPreview">{{ old('slug', $post?->slug) ?: 'اسلاگ-خبر' }}</span></small>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="category_id">دسته‌بندی</label>
            <select class="form-control" id="category_id" name="category_id">
                <option value="">بدون دسته‌بندی</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) old('category_id', $post?->category_id) === (string) $category->id)>{{ $category->title }}</option>
                @endforeach
            </select>
            <small class="text-muted">انتخاب دسته‌بندی اختیاری است.</small>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="union_id">اتحادیه مرتبط</label>
            <select class="form-control js-union-select" id="union_id" name="union_id" data-placeholder="خبر عمومی / بدون اتحادیه" data-union-options-url="{{ route('admin.posts.union_options') }}">
                @if(\App\Support\ContentUnionAccess::unionId(auth()->user()) === null)
                    <option value="">خبر عمومی / بدون اتحادیه</option>
                @endif
                @foreach ($unions as $union)
                    <option value="{{ $union->id }}" @selected((string) old('union_id', $post?->union_id) === (string) $union->id)>{{ $union->display_title }}{{ $union->is_active ? '' : ' — غیرفعال' }}</option>
                @endforeach
            </select>
            <small class="text-muted d-block" data-union-options-status aria-live="polite"></small>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="type">نوع محتوا</label>
            <select class="form-control" id="type" name="type" required>
                @foreach ($types as $type)
                    <option value="{{ $type }}" @selected($selectedType === $type)>{{ $typeLabels[$type] ?? $type }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>
</section>
<section class="admin-workspace-pane " id="admin-form-pane-publication" role="tabpanel" aria-labelledby="admin-form-tab-publication" tabindex="0" data-admin-workspace-pane="publication">
<div class="admin-panel-card admin-workspace-panel"><div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="status">وضعیت</label>
            <select class="form-control" id="status" name="status" required>
                @foreach ($statuses as $status)
                    <option value="{{ $status }}" @selected($selectedStatus === $status)>{{ $statusLabels[$status] ?? $status }}</option>
                @endforeach
            </select>
            <small class="text-muted">«پیش‌نویس» برای ادامه کار و «در انتظار تأیید» برای ارسال به مدیر است. انتشار توسط مدیر انجام می‌شود.</small>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="published_at">تاریخ انتشار (شمسی)</label>
            <input class="form-control" id="published_at" name="published_at" type="text" data-jalali-datepicker value="{{ jalali_input_datetime(old('published_at', $defaultPublicationDate)) }}" @disabled($publicationLocked)>
            <small class="text-muted d-block mt-1">تاریخ انتخابی شما، حتی در گذشته، هنگام انتشار حفظ می‌شود. برای خبر جدید بدون تاریخ، زمان انتشار ثبت می‌شود؛ برای زمان‌بندی، تاریخ آینده را انتخاب کنید.</small>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="sort_order">ترتیب نمایش</label>
            <input class="form-control" id="sort_order" name="sort_order" type="number" min="0" value="{{ old('sort_order', $post?->sort_order ?? 0) }}" @disabled($publicationLocked)>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="homepage_position">جایگاه نمایش در صفحه اصلی</label>
            <select class="form-control" id="homepage_position" name="homepage_position" @disabled($publicationLocked)>
                @foreach ($homepagePositionLabels as $value => $label)
                    <option value="{{ $value }}" @selected($selectedHomepagePosition === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <small class="text-muted">هر خبر فقط یکی از جایگاه‌های صفحه اصلی را می‌گیرد و در آرشیو عمومی نیز نمایش داده می‌شود.</small>
        </div>
        <div class="col-md-8">
            <div class="border rounded-3 p-3 h-100 bg-light">
                <input type="hidden" name="is_important" value="0">
                <div class="form-check form-switch m-0">
                    <input class="form-check-input" id="is_important" name="is_important" type="checkbox" value="1" @checked($isImportantNews) @disabled($publicationLocked)>
                    <label class="form-check-label fw-bold" for="is_important">نمایش در بخش «اخبار مهم هفته» صفحه اصلی</label>
                </div>
                <small class="text-muted d-block mt-2">
                    جدیدترین خبر انتخاب‌شده به‌صورت خبر اصلی تصویری و شش خبر بعدی به‌صورت فهرست متنی نمایش داده می‌شوند.
                </small>
            </div>
        </div>
    </div>
</div>
</section>
<section class="admin-workspace-pane " id="admin-form-pane-article" role="tabpanel" aria-labelledby="admin-form-tab-article" tabindex="0" data-admin-workspace-pane="article">
<div class="admin-panel-card admin-workspace-panel"><div class="row g-3">
        <div class="col-12">
            <label class="form-label" for="excerpt">خلاصه خبر</label>
            <textarea class="form-control js-rich-editor" id="excerpt" name="excerpt" rows="3">{{ old('excerpt', $post?->excerpt) }}</textarea>
        </div>
        <div class="col-12">
            <label class="form-label" for="body">متن کامل خبر</label>
            <textarea class="form-control js-rich-editor" id="body" name="body" rows="12">{{ old('body', $post?->body) }}</textarea>
        </div>
    </div>
</div>
</section>
<section class="admin-workspace-pane " id="admin-form-pane-media" role="tabpanel" aria-labelledby="admin-form-tab-media" tabindex="0" data-admin-workspace-pane="media">
<div class="admin-panel-card admin-workspace-panel"><div class="row g-3">
        <div class="col-md-6">
            <label class="form-label" for="featured_image">تصویر شاخص</label>
            <input class="form-control" id="featured_image" name="featured_image" type="file" accept="image/*" data-skip-media-picker>
            <button class="admin-secondary-btn mt-2" type="button" data-media-select-target="featured_media_id">انتخاب از کتابخانه با پیش‌نمایش</button>
            <select class="form-control mt-2" name="featured_media_id" id="featured_media_id">
                <option value="">انتخاب از کتابخانه رسانه</option>
                @foreach ($mediaItems as $media)
                    <option value="{{ $media->id }}" data-url="{{ $media->url }}" @selected((string) old('featured_media_id', $post?->featured_media_id) === (string) $media->id)>{{ $media->title ?: $media->original_name }}</option>
                @endforeach
            </select>
            <small><a href="{{ route('admin.media.index') }}" target="_blank">مدیریت و آپلود در کتابخانه رسانه</a></small>
            <div class="mt-2" id="featuredPreview">
                @if ($post?->featured_image_url)
                    <img src="{{ $post->featured_image_url }}" alt="تصویر شاخص" class="img-fluid rounded" style="max-height:160px;object-fit:cover">
                @endif
            </div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="gallery_images">گالری تصاویر</label>
            <input class="form-control" id="gallery_images" name="gallery_images[]" type="file" accept="image/*" multiple data-skip-media-picker>
            <div id="galleryCaptionFields" class="mt-2">
                <input class="form-control mb-2" name="gallery_captions[]" placeholder="کپشن تصویر ۱ (اختیاری)">
            </div>
            <button class="admin-secondary-btn mt-2" type="button" data-media-select-target="gallery_media_ids" data-media-select-multiple="true">انتخاب تصاویر از کتابخانه با پیش‌نمایش</button>
            <input type="hidden" name="gallery_media_selection_present" value="1">
            <select class="form-control mt-2" name="gallery_media_ids[]" id="gallery_media_ids" multiple size="6">
                @php($selectedGalleryMedia = collect(session()->hasOldInput('gallery_media_selection_present') ? old('gallery_media_ids', []) : old('gallery_media_ids', $post?->mediaGallery?->pluck('id')->all() ?? []))->map(fn($id) => (string) $id)->all())
                @foreach ($mediaItems as $media)
                    <option value="{{ $media->id }}" data-url="{{ $media->url }}" @selected(in_array((string) $media->id, $selectedGalleryMedia, true))>{{ $media->title ?: $media->original_name }}</option>
                @endforeach
            </select>
            <small class="text-muted">برای هر تصویر انتخاب‌شده یک فیلد کپشن ساخته می‌شود یا از کتابخانه رسانه چند تصویر انتخاب کنید.</small>
            <div class="row g-2 mt-2" id="galleryMediaPreview"></div>
        </div>
        @if ($post?->galleries?->isNotEmpty())
            <div class="col-12">
                <label class="form-label">تصاویر فعلی گالری</label>
                <div class="row g-3">
                    @foreach ($post->galleries as $gallery)
                        <div class="col-md-3">
                            <div class="border rounded p-2 h-100">
                                <img src="{{ Storage::url($gallery->image) }}" alt="{{ $gallery->caption }}" class="img-fluid rounded mb-2">
                                <p class="small mb-2">{{ $gallery->caption ?: 'بدون کپشن' }}</p>
                                <label class="small"><input type="checkbox" name="delete_gallery[]" value="{{ $gallery->id }}"> حذف این تصویر</label>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
</section>
<section class="admin-workspace-pane " id="admin-form-pane-seo" role="tabpanel" aria-labelledby="admin-form-tab-seo" tabindex="0" data-admin-workspace-pane="seo">
<div class="admin-panel-card admin-workspace-panel"><div class="row g-3">
        <div class="col-12">
            <label class="form-label" for="rejected_reason">دلیل رد خبر</label>
            <textarea class="form-control" id="rejected_reason" name="rejected_reason" rows="3">{{ old('rejected_reason', $post?->rejected_reason) }}</textarea>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="meta_title">عنوان متا</label>
            <input class="form-control" id="meta_title" name="meta_title" value="{{ old('meta_title', $post?->meta_title) }}">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="meta_description">توضیحات متا</label>
            <input class="form-control" id="meta_description" name="meta_description" value="{{ old('meta_description', $post?->meta_description) }}">
        </div>
        <div class="col-md-4">
            <label class="form-label" for="meta_keywords">کلیدواژه‌های متا</label>
            <select class="form-control" id="meta_keywords" name="meta_keywords[]" multiple size="5">
                @foreach ($metaKeywords as $keyword)
                    <option value="{{ $keyword }}" selected>{{ $keyword }}</option>
                @endforeach
            </select>
            <small class="text-muted d-block mt-1">کلیدواژه‌ها را با Enter یا ویرگول اضافه کنید.</small>
        </div>
    </div>
</div>
</section>
<div class="admin-workspace-savebar" role="group" aria-label="ذخیره خبر">
    <div class="admin-workspace-savebar__status" aria-live="polite" data-admin-workspace-status>
        <strong>آماده ذخیره</strong>
        <span>تغییرات همه بخش‌ها با یک بار ذخیره ثبت می‌شوند.</span>
    </div>
    <div class="admin-workspace-savebar__actions">
        <a class="admin-secondary-btn" href="{{ route('admin.posts.index') }}">انصراف</a>
        <button class="admin-primary-btn" type="submit" data-admin-workspace-submit>ذخیره خبر</button>
    </div>
</div>
</div>

@push('scripts')
<link href="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/css/tom-select.bootstrap5.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.3.1/dist/js/tom-select.complete.min.js"></script>
<script>
const titleInput=document.getElementById('title'), slugInput=document.getElementById('slug'), slugPreview=document.getElementById('slugPreview'); let slugTouched=!!slugInput?.value; const cleanSlug=(value)=>value.trim().replace(/[\s_]+/g,'-').replace(/[^\u0600-\u06FF\p{L}\p{N}-]+/gu,'').replace(/-+/g,'-').replace(/^-|-$/g,'').toLowerCase(); const updateSlugPreview=()=>{ if(slugPreview) slugPreview.textContent=slugInput?.value || 'اسلاگ-خبر'; }; slugInput?.addEventListener('input',()=>{slugTouched=true; slugInput.value=cleanSlug(slugInput.value); updateSlugPreview();}); titleInput?.addEventListener('input',()=>{ if(slugTouched) return; slugInput.value=cleanSlug(titleInput.value); updateSlugPreview(); }); updateSlugPreview();
// When the Select UI CDN is unavailable, leave the native controls functional.
if (window.TomSelect) {
    document.querySelectorAll('.js-union-select').forEach(el => new TomSelect(el, {create: false, allowEmptyOption: true, sortField: {field: 'text', direction: 'asc'}, placeholder: el.dataset.placeholder || 'جستجوی اتحادیه'}));
    new TomSelect('#featured_media_id', {create: false, allowEmptyOption: true});
    new TomSelect('#gallery_media_ids', {plugins: ['remove_button'], create: false});
    new TomSelect('#meta_keywords', {plugins: ['remove_button'], persist: false, create: true, createOnBlur: true, delimiter: ',', placeholder: 'مثلا: اصناف, گرگان, خبر'});
}
const galleryInput = document.getElementById('gallery_images');
const galleryCaptionFields = document.getElementById('galleryCaptionFields');
galleryInput?.addEventListener('change', () => {
    galleryCaptionFields.innerHTML = '';
    Array.from(galleryInput.files).forEach((file, index) => {
        const input = document.createElement('input');
        input.className = 'form-control mb-2';
        input.name = 'gallery_captions[]';
        input.placeholder = `کپشن تصویر ${index + 1}: ${file.name}`;
        galleryCaptionFields.appendChild(input);
    });
});
const featuredSelect = document.getElementById('featured_media_id');
const featuredPreview = document.getElementById('featuredPreview');
featuredSelect?.addEventListener('change', () => {
    const url = featuredSelect.selectedOptions[0]?.dataset.url;
    if (!featuredPreview) return;
    featuredPreview.replaceChildren();
    if (url) {
        const image = document.createElement('img');
        image.src = url;
        image.alt = 'تصویر شاخص';
        image.className = 'img-fluid rounded';
        image.style.cssText = 'max-height:160px;object-fit:cover';
        featuredPreview.appendChild(image);
    }
});
const gallerySelect = document.getElementById('gallery_media_ids');
const galleryPreview = document.getElementById('galleryMediaPreview');
const renderGalleryPreview = () => {
    if (!galleryPreview) return;
    galleryPreview.replaceChildren();
    Array.from(gallerySelect?.selectedOptions || []).forEach(option => {
        if (!option.dataset.url) return;
        const container = document.createElement('div');
        container.className = 'col-3';
        const image = document.createElement('img');
        image.src = option.dataset.url;
        image.alt = option.text;
        image.className = 'img-fluid rounded';
        image.style.cssText = 'height:90px;width:100%;object-fit:cover';
        container.appendChild(image);
        galleryPreview.appendChild(container);
    });
};
gallerySelect?.addEventListener('change', renderGalleryPreview);
renderGalleryPreview();
</script>
@include('admin.posts.partials.union-options-sync')
@endpush
