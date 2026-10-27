<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Models\Contact;
use App\Services\AuditLogService;
use App\Services\BulkActionService;
use App\Support\PublicFormWorkflow;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContactAdminController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        // PII gate must run before the query so no contact data is loaded for
        // an editor (route middleware also denies this route).
        $this->authorizePiiAccess();

        // B-11: opening the PII inbox is an auditable access event. The log
        // records the scope only, never a name, email, phone or message.
        AuditLogService::log('pii_view', 'contact', null, ['scope' => 'index']);

        $messages = Contact::orderBy('created_at', 'desc')->paginate(15);
        return view('admin.contact.index', compact('messages'));
    }

    /**
     * B-14: review workflow (new → read → replied) with a reviewer note.
     *
     * Route middleware enforces the B-05 `content.update` ability; the PII
     * gate runs before the row is loaded. Audit details record only the
     * transition and whether a note was supplied, never the note text.
     */
    public function updateWorkflow(Request $request, $id)
    {
        $this->authorizePiiAccess();

        $validated = $request->validate([
            'status' => ['required', 'integer', Rule::in(array_keys(PublicFormWorkflow::contactStatuses()))],
            'note'   => 'nullable|string|max:1000',
        ]);

        $contact = Contact::where('contact_id', $id)->firstOrFail();
        $from = (int) $contact->status;
        $to = (int) $validated['status'];

        if (! PublicFormWorkflow::canTransitionContact($from, $to)) {
            return back()->withErrors([
                'status' => 'Không thể chuyển từ "' . $contact->statusLabel() . '" sang "'
                    . PublicFormWorkflow::contactLabel($to) . '".',
            ]);
        }

        $note = trim((string) ($validated['note'] ?? ''));

        $contact->forceFill([
            'status'            => $to,
            'status_note'       => $note !== '' ? $note : null,
            'status_changed_at' => now(),
            'status_changed_by' => auth()->id(),
        ])->save();

        AuditLogService::log('workflow_status', 'contact', (string) $contact->contact_id, [
            'from'          => $from,
            'to'            => $to,
            'note_present'  => $note !== '',
            'note_length'   => mb_strlen($note),
        ]);

        return back()->with('success', 'Đã cập nhật trạng thái thư liên hệ.');
    }

    public function destroy($id)
    {
        $this->authorizePiiAccess();
        $this->authorizeDestructive();

        Contact::where('contact_id', $id)->delete();

        AuditLogService::log('delete', 'contact', (string) $id, ['scope' => 'single']);

        return redirect()->back()->with('success', 'Đã xóa tin nhắn liên hệ.');
    }

    public function bulkDelete(Request $request, BulkActionService $bulkService)
    {
        $this->authorizePiiAccess();
        $this->authorizeDestructive();
        $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ]);

        $result = $bulkService->executeBulkDelete(
            Contact::class,
            $request->input('ids'),
            'contact_id',
            null,
            'tin nhắn liên hệ'
        );

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('admin.contact.index')->with('success', $result['message']);
    }
}
