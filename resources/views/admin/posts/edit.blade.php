@extends('admin.layouts.app')

@section('title', 'ویرایش خبر')

@section('content')
@if($post->status === 'published' && ! auth()->user()->hasPermission('posts.publish'))
    <div class="alert alert-info">تغییرات شما به‌صورت اصلاحیه جدا ذخیره می‌شود. برای بررسی مدیر، وضعیت «در انتظار تأیید» را انتخاب کنید؛ نسخه فعلی سایت تا تأیید مدیر باقی می‌ماند.</div>
@endif
<div class="admin-page-toolbar">
    <div><p class="admin-eyebrow">مدیریت اخبار</p><h2>ویرایش خبر: {{ $post->title }}</h2></div>
    <a class="admin-secondary-btn" href="{{ route('admin.posts.show', $post) }}">مشاهده خبر</a>
</div>

<form action="{{ route('admin.posts.update', $post) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('admin.posts._form')
</form>
@endsection
