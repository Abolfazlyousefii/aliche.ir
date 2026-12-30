@extends('admin.layouts.app')
@section('title','بررسی درخواست تغییر اطلاعات')
@section('content')
<div class="admin-page-toolbar"><h2>درخواست تغییر {{ $proposal->union?->display_title }}</h2><a class="admin-secondary-btn" href="{{ route('admin.union_changes.index') }}">همه درخواست‌ها</a></div>
<div class="admin-panel-card">
<p>ثبت‌کننده: {{ $proposal->submitter?->name }} · وضعیت: {{ ['pending'=>'در انتظار بررسی','approved'=>'تأیید و اعمال شد','rejected'=>'رد شده'][$proposal->status] ?? $proposal->status }}</p>
@if($proposal->reason)<div class="alert alert-warning">دلیل رد: {{ $proposal->reason }}</div>@endif
<p>مقادیر پیشنهادی زیر را با اطلاعات فعلی مقایسه کنید. تأیید، تغییرات را در سایت اعمال می‌کند؛ رد کردن، اطلاعات فعلی را حفظ می‌کند.</p>
@php
    $labels=['title'=>'عنوان','slug'=>'نشانی','meta_keywords'=>'کلیدواژه‌ها','meta_title'=>'عنوان متا','meta_description'=>'توضیحات متا','executive_name'=>'نام مدیر اجرایی','executive_position'=>'سمت مدیر اجرایی','manager_name'=>'نام رئیس','manager_position'=>'سمت رئیس','full_name'=>'نام کامل عضو','first_name'=>'نام','last_name'=>'نام خانوادگی','position'=>'سمت','description'=>'توضیحات','short_description'=>'معرفی کوتاه','phone'=>'تلفن','mobile'=>'موبایل','address'=>'نشانی','email'=>'ایمیل','website'=>'وب‌سایت','is_active'=>'فعال','sort_order'=>'ترتیب نمایش','related'=>'بخش‌های صفحه','settings'=>'تنظیمات نمایش','social_links'=>'شبکه‌های اجتماعی','president_buttons'=>'دکمه‌های رئیس','selected_posts'=>'خبرهای انتخابی','status'=>'وضعیت عضو','attachments'=>'پیوست‌ها','national_code'=>'کد ملی','membership_code'=>'کد عضویت'];
    $display=fn($value)=>is_array($value) ? json_encode($value,JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT) : (is_bool($value) ? ($value?'بله':'خیر') : (string)$value);
@endphp
@foreach($proposal->payload as $field=>$value)
    @continue(in_array($field,['board_editor','union_id'],true))
    <section class="border-bottom py-2">
        <h3 class="h6">{{ $labels[$field] ?? $field }}</h3>
        <div class="row"><div class="col-md-6"><strong>فعلی:</strong><pre class="text-wrap">{{ $display($target?->getAttribute($field)) }}</pre></div><div class="col-md-6"><strong>پیشنهادی:</strong><pre class="text-wrap">{{ $display($value) }}</pre></div></div>
    </section>
@endforeach
@foreach(array_values($proposal->files) as $index=>$file)
    <p><a href="{{ route('admin.union_changes.file',[$proposal,$index]) }}" target="_blank" rel="noopener">بررسی فایل پیشنهادی: {{ $file['name'] }}</a></p>
@endforeach
@if(auth()->user()->hasRole('super-admin') && $proposal->status==='pending')
    <form method="post" action="{{ route('admin.union_changes.approve',$proposal) }}" class="my-3">@csrf @method('PATCH')<button class="admin-primary-btn" type="submit">تأیید و اعمال تغییرات در سایت</button></form>
    <form method="post" action="{{ route('admin.union_changes.reject',$proposal) }}">@csrf @method('PATCH')<label class="form-label" for="reason">دلیل رد درخواست</label><textarea class="form-control" name="reason" id="reason" required maxlength="1000">{{ old('reason') }}</textarea><button class="admin-secondary-btn mt-2" type="submit">رد درخواست</button></form>
@endif
</div>
@endsection
