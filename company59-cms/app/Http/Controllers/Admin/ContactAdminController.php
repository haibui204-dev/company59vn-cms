<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Traits\AuthorizesDestructiveActions;
use App\Models\Contact;
use App\Services\BulkActionService;
use Illuminate\Http\Request;

class ContactAdminController extends Controller
{
    use AuthorizesDestructiveActions;
    public function index()
    {
        $messages = Contact::orderBy('created_at', 'desc')->paginate(15);
        return view('admin.contact.index', compact('messages'));
    }

    public function destroy($id)
    {
        Contact::where('contact_id', $id)->delete();
        return redirect()->back()->with('success', 'Đã xóa tin nhắn liên hệ.');
    }

    public function bulkDelete(Request $request, BulkActionService $bulkService)
    {
        $this->authorizeDestructive();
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
