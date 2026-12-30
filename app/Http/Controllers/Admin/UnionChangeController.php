<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{GuildUnion, UnionChangeRequest, UnionMember};
use App\Services\UnionChangeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Storage};

class UnionChangeController extends Controller
{
    private function authorizeAccess(Request $request, ?UnionChangeRequest $proposal = null): void
    {
        $user=$request->user();
        abort_unless($user && $user->is_active,403);
        if ($user->hasRole('super-admin')) return;
        abort_unless($user->union_id && ($user->hasPermission('unions.view') || $user->hasPermission('union_members.view')),403);
        if ($proposal) abort_unless((int)$proposal->union_id===(int)$user->union_id && (int)$proposal->submitted_by===(int)$user->id,403);
    }

    public function index(Request $request)
    {
        $this->authorizeAccess($request);
        $query=UnionChangeRequest::with(['union','submitter']);
        if (! $request->user()->hasRole('super-admin')) $query->where('union_id',$request->user()->union_id)->where('submitted_by',$request->user()->id);
        return view('admin.union_changes.index',['proposals'=>$query->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")->latest('id')->paginate(20)]);
    }

    public function show(Request $request, UnionChangeRequest $proposal)
    {
        $this->authorizeAccess($request,$proposal);
        $target=$proposal->target_type==='union' ? GuildUnion::find($proposal->target_id) : UnionMember::find($proposal->target_id);
        return view('admin.union_changes.show',compact('proposal','target'));
    }

    public function approve(Request $request, UnionChangeRequest $proposal, UnionChangeService $service)
    {
        $this->authorizeAccess($request,$proposal);
        $service->approve($proposal,$request->user());
        return redirect()->route('admin.union_changes.show',$proposal)->with('success','درخواست تأیید شد و تغییرات در سایت اعمال شد.');
    }

    public function reject(Request $request, UnionChangeRequest $proposal)
    {
        $this->authorizeAccess($request,$proposal);
        abort_unless($request->user()->hasRole('super-admin'),403);
        $data=$request->validate(['reason'=>['required','string','max:1000']]);
        DB::transaction(function () use ($proposal,$request,$data) {
            $proposal=UnionChangeRequest::whereKey($proposal->id)->lockForUpdate()->firstOrFail();
            abort_unless($proposal->status==='pending',409,'این درخواست قبلاً بررسی شده است.');
            $proposal->update(['status'=>'rejected','reason'=>$data['reason'],'reviewed_by'=>$request->user()->id,'reviewed_at'=>now()]);
        });
        return back()->with('success','درخواست با ثبت دلیل رد شد؛ اطلاعات سایت تغییری نکرد.');
    }

    public function file(Request $request, UnionChangeRequest $proposal, int $index)
    {
        $this->authorizeAccess($request,$proposal);
        $file=array_values($proposal->files)[$index] ?? null;
        abort_unless($file && Storage::disk('local')->exists($file['path']),404);
        $path=Storage::disk('local')->path($file['path']);
        $mime=mime_content_type($path);
        $headers=['X-Content-Type-Options'=>'nosniff','Cache-Control'=>'private, no-store'];
        if (in_array($mime,['image/jpeg','image/png','image/webp','image/gif'],true)) {
            return response()->file($path,array_merge($headers,['Content-Type'=>$mime]));
        }
        return response()->download($path,basename($file['name']),$headers);
    }
}
