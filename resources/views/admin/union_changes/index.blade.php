@extends('admin.layouts.app')
@section('title','درخواست‌های تغییر اطلاعات اتحادیه')
@section('content')
<div class="admin-page-toolbar"><h2>درخواست‌های تغییر اطلاعات اتحادیه</h2><a class="admin-secondary-btn" href="{{ route('admin.unions.index') }}">اتحادیه‌ها</a></div>
<div class="admin-panel-card">
@forelse($proposals as $proposal)
<article class="border-bottom py-3">
    <h3 class="h5"><a href="{{ route('admin.union_changes.show',$proposal) }}">درخواست {{ fa_number($proposal->id) }} — {{ $proposal->union?->display_title ?: 'اتحادیه حذف‌شده' }}</a></h3>
    <p>{{ $proposal->target_type === 'union' ? 'مشخصات اتحادیه' : 'عضو اتحادیه' }} · {{ $proposal->submitter?->name }} · {{ ['pending'=>'در انتظار بررسی','approved'=>'تأیید و اعمال شد','rejected'=>'رد شده'][$proposal->status] ?? $proposal->status }}</p>
</article>
@empty<p>درخواستی ثبت نشده است.</p>@endforelse
{{ $proposals->links() }}
</div>
@endsection
