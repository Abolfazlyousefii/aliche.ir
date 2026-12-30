<?php

namespace App\Services;

use App\Http\Controllers\Admin\{UnionController, UnionMemberController};
use App\Http\Requests\Admin\{UpdateUnionRequest, StoreUnionMemberRequest, UpdateUnionMemberRequest};
use App\Models\{GuildUnion, UnionMember, UnionChangeRequest, User};
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;

class UnionChangeService
{
    public function fingerprint(Model $model): string
    {
        $data = $model->fresh()->getRawOriginal();
        if ($model instanceof GuildUnion) {
            foreach (['commissions', 'rules', 'minutes', 'educations', 'prices', 'selectedPosts'] as $relation) {
                $rows = $model->$relation()->orderBy($model->$relation()->getRelated()->getTable().'.id')->get();
                $data[$relation] = $rows->map(function ($row) use ($relation) {
                    if ($relation === 'selectedPosts') return [$row->id, $row->pivot?->getRawOriginal()];
                    $attributes = $row->getRawOriginal();
                    if ($relation === 'commissions') $attributes['tasks'] = $row->tasks()->orderBy('id')->get()->map->getRawOriginal()->all();
                    return $attributes;
                })->all();
            }
        }
        return hash_hmac('sha256', json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), (string) config('app.key'));
    }

    public function submit(FormRequest $request, GuildUnion $union, ?Model $target): UnionChangeRequest
    {
        abort_unless($request->user()->is_active && (int)$request->user()->union_id === (int)$union->id, 403);
        $baseline = $target ? $this->fingerprint($target) : null;
        if ($target) abort_unless(hash_equals($baseline, (string)$request->input('revision_baseline')), 409, 'اطلاعات تغییر کرده است؛ صفحه را تازه کنید و دوباره درخواست بدهید.');
        foreach (Arr::dot($request->validated('related', [])) as $key => $value) {
            if (str_ends_with($key, '.delete') && $value) {
                throw \Illuminate\Validation\ValidationException::withMessages(['related'=>'حذف اطلاعات قبلی فقط توسط مدیرکل انجام می‌شود.']);
            }
        }
        abort_if($request->boolean('remove_image') || $request->filled('delete_attachments'), 422, 'حذف تصویر یا پیوست قبلی فقط توسط مدیرکل انجام می‌شود.');
        $files = [];
        $payload = $request->validated();
        foreach (Arr::dot($request->allFiles()) as $key => $file) {
            if (! $file instanceof UploadedFile || ! Arr::has($payload, $key)) continue;
            $path = $file->storeAs('union-change-requests/'.Str::uuid(), Str::uuid().'.bin', 'local');
            abort_unless(is_string($path) && $path !== '', 500, 'ذخیره فایل پیشنهادی انجام نشد.');
            $files[$key] = ['path'=>$path,'name'=>$file->getClientOriginalName()];
            Arr::forget($payload, $key);
        }
        $payload = array_replace($payload, $request->only(['board_editor', 'remove_image', 'delete_attachments']));
        return UnionChangeRequest::create([
            'union_id'=>$union->id,'submitted_by'=>$request->user()->id,
            'target_type'=>$target instanceof GuildUnion ? 'union' : 'member',
            'target_id'=>$target?->id,'status'=>'pending','payload'=>$payload,'files'=>$files,
            'baseline'=>$baseline,
        ]);
    }

    public function approve(UnionChangeRequest $proposal, User $reviewer): void
    {
        abort_unless($reviewer->hasRole('super-admin') && $reviewer->is_active, 403);
        DB::transaction(function () use ($proposal, $reviewer): void {
            $proposal = UnionChangeRequest::whereKey($proposal->id)->lockForUpdate()->firstOrFail();
            abort_unless($proposal->status === 'pending', 409, 'این درخواست قبلاً بررسی شده است.');
            $union = GuildUnion::whereKey($proposal->union_id)->lockForUpdate()->firstOrFail();
            $target = $proposal->target_type === 'union' ? $union : ($proposal->target_id ? UnionMember::whereKey($proposal->target_id)->lockForUpdate()->firstOrFail() : null);
            abort_if($target instanceof UnionMember && (int)$target->union_id !== (int)$union->id, 409);
            abort_if($target && ! hash_equals($this->fingerprint($target), (string)$proposal->baseline), 409, 'اطلاعات فعلی با زمان ثبت درخواست متفاوت است؛ درخواست باید بازبینی و دوباره ثبت شود.');
            $files=[];
            foreach ($proposal->files as $key=>$file) {
                abort_unless(Storage::disk('local')->exists($file['path']), 409, 'فایل پیشنهادی در دسترس نیست.');
                Arr::set($files,$key,new UploadedFile(Storage::disk('local')->path($file['path']),$file['name'],null,null,true));
            }
            $class = $proposal->target_type === 'union' ? UpdateUnionRequest::class : ($target ? UpdateUnionMemberRequest::class : StoreUnionMemberRequest::class);
            $request = $class::create('/', 'PUT', $proposal->payload, [], $files);
            $request->setContainer(app())->setRedirector(app('redirect'));
            $request->setUserResolver(fn ()=>$reviewer);
            $route=request()->route();
            $route->setParameter('union',$union);
            if ($target instanceof UnionMember) $route->setParameter('union_member',$target);
            $request->setRouteResolver(fn ()=>$route);
            $request->validateResolved();
            if ($proposal->target_type === 'union') app(UnionController::class)->update($request,$union);
            elseif ($target) app(UnionMemberController::class)->update($request,$target);
            else app(UnionMemberController::class)->store($request);
            $proposal->update(['status'=>'approved','reviewed_by'=>$reviewer->id,'reviewed_at'=>now()]);
        });
    }
}
