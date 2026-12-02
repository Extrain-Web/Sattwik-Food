<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\WholesaleStatusMail;
use App\Models\User;
use App\Models\WholesaleRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WholesaleRequestController extends Controller
{
    public function index(Request $request)
    {
        // Only plain string values; ?search[]=... and the like are ignored.
        $search = is_string($s = $request->query('search')) ? trim($s) : '';
        $status = is_string($s = $request->query('status')) ? $s : null;

        $requests = WholesaleRequest::query()
            ->status($status)
            ->searchIn($search, ['name', 'company_name', 'phone', 'whatsapp', 'email', 'city', 'website'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $counts = WholesaleRequest::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.wholesale.index', [
            'requests' => $requests,
            'counts' => $counts,
            'total' => $counts->sum(),
            'status' => in_array($status, WholesaleRequest::STATUSES, true) ? $status : null,
            'search' => $search,
        ]);
    }

    public function show(WholesaleRequest $wholesale)
    {
        return view('admin.wholesale.show', ['item' => $wholesale]);
    }

    /** Stream the uploaded trade licence (inline to view, or ?download=1). */
    public function license(Request $request, WholesaleRequest $wholesale)
    {
        $disk = Storage::disk(WholesaleRequest::LICENSE_DISK);
        abort_unless($wholesale->trade_license_path && $disk->exists($wholesale->trade_license_path), 404);

        $ext = pathinfo($wholesale->trade_license_path, PATHINFO_EXTENSION);
        $name = $wholesale->trade_license_name ?: 'trade-licence-'.$wholesale->id.'.'.$ext;

        return $request->boolean('download')
            ? $disk->download($wholesale->trade_license_path, $name)
            : $disk->response($wholesale->trade_license_path, $name);
    }

    public function updateStatus(Request $request, WholesaleRequest $wholesale)
    {
        // Text fields sent as arrays (name[]=…) count as empty, so the form can be shown again.
        $request->merge(array_map(fn ($v) => is_array($v) ? null : $v, $request->only(['status', 'admin_note'])));
        $data = $request->validate([
            'status' => ['required', Rule::in(WholesaleRequest::STATUSES)],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        $note = '';

        if ($data['status'] === 'approved') {
            // Approving turns the applicant into a verified wholesaler who can sign in and see prices.
            $user = $wholesale->user;

            if (! $user) {
                if (blank($wholesale->password)) {
                    return back()->with('error', 'This request was sent before passwords were added to the form, so no login can be created. Ask the customer to apply again.');
                }
                // Never a second account for the same mailbox (emails compare case-insensitively).
                if (User::whereRaw('lower(email) = ?', [Str::lower(trim($wholesale->email))])->exists()) {
                    return back()->with('error', "The email {$wholesale->email} already belongs to another account, so a wholesale login could not be created.");
                }

                $user = new User([
                    'name' => $wholesale->name,
                    'email' => Str::lower(trim($wholesale->email)),
                    'phone' => $wholesale->phone,
                    'city' => $wholesale->city,
                ]);
                // Already hashed when the customer applied; the "hashed" cast leaves it as is.
                $user->password = $wholesale->getRawOriginal('password');
                $user->role = 'wholesaler';
                $user->email_verified_at = now();
                $user->save();
                $note = ' A wholesale login was created; the customer can now sign in with their email and password.';
            } else {
                $user->forceFill(['role' => 'wholesaler'])->save();
                $note = ' Wholesale access is active again.';
            }

            $wholesale->user_id = $user->id;
        } elseif ($wholesale->user && $wholesale->user->isWholesaler()) {
            // Rejected or back to pending: block price access and ordering.
            $wholesale->user->forceFill(['role' => 'wholesaler_suspended'])->save();
            $note = ' Their wholesale login is now suspended.';
        }

        $previous = $wholesale->status;
        $wholesale->fill([
            'status' => $data['status'],
            // An emptied note box clears the note.
            'admin_note' => $request->has('admin_note') ? $data['admin_note'] : $wholesale->admin_note,
            'reviewed_at' => $data['status'] === 'pending' ? null : now(),
        ])->save();

        // Tell the applicant when the decision changes.
        if ($previous !== $data['status'] && in_array($data['status'], ['approved', 'rejected'], true)) {
            WholesaleStatusMail::notify($wholesale, $data['status']);
            $note .= ' An email was sent to the customer.';
        }

        $label = ['approved' => 'approved', 'rejected' => 'rejected', 'pending' => 'moved back to pending'][$data['status']];

        return redirect()->route('admin.wholesale.show', $wholesale)->with('status', "Request {$label}.".$note);
    }

    public function destroy(WholesaleRequest $wholesale)
    {
        // Deleting the request also removes the customer's wholesale access.
        if ($wholesale->user && $wholesale->user->isWholesaler()) {
            $wholesale->user->forceFill(['role' => 'wholesaler_suspended'])->save();
        }

        $wholesale->delete();

        return redirect()->route('admin.wholesale.index')->with('status', 'Wholesale request deleted.');
    }
}
