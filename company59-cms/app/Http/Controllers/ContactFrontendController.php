<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Setting;
use App\Services\ContactService;
use App\Services\LanguageService;
use App\Services\PublicFormGuard;
use App\Services\SeoPresenter;

class ContactFrontendController extends Controller
{
    public function __construct(
        protected ContactService $contactService,
        protected SeoPresenter $seoPresenter
    ) {}

    public function index()
    {
        $langId = LanguageService::getLanguageId();
        $currLang = LanguageService::getLanguageCode();

        $hotline = Setting::getByKey('config_hotline', '(024) 3845 5959');
        $fax = Setting::getByKey('config_fax', '(024) 3845 5960');
        $email = Setting::getByKey('config_email', 'info@company59.vn');
        $address = Setting::getByKey($currLang === 'en' ? 'config_address_en' : 'config_address', 'Số 59, Đường Lý Nam Đế, P. Cửa Đông, Q. Hoàn Kiếm, Hà Nội');
        $defaultMap = 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3723.86385588142!2d105.843152!3d21.038133!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3135aba64931a74d%3A0x6b97666d92582bf4!2zNTkgTMO9IE5hbSDEkOG6vywgQ-G7rWEgxJDDtG5nLCBIb8OgbiBLaeG6v20sIEjDoCBO4buZaQ!5e0!3m2!1svi!2svn!4v1700000000000!5m2!1svi!2svn';
        $rawMap = Setting::getByKey('config_map_iframe', $defaultMap);
        $mapEmbedUrl = \App\Services\HtmlSanitizerService::mapEmbedUrl($rawMap)
            ?? \App\Services\HtmlSanitizerService::mapEmbedUrl($defaultMap);

        $seo = $this->seoPresenter->forPage('contact.index', $langId);

        return view('frontend.contact', compact('seo', 'hotline', 'fax', 'email', 'address', 'mapEmbedUrl', 'langId'));
    }

    public function submit(ContactRequest $request)
    {
        // Honeypot + time trap: bots are silently dropped with a success-shaped response.
        if (PublicFormGuard::looksAutomated($request)) {
            \Illuminate\Support\Facades\Log::info('Honeypot/time-trap triggered (contact)', ['ip' => $request->ip()]);
            if ($request->wantsJson()) {
                return ApiResponse::success(['contact_id' => null], ['message' => 'Cảm ơn bạn đã gửi thông tin liên hệ!'], 201);
            }
            return redirect(locale_prefix().'/lien-he')->with('success', 'Cảm ơn bạn đã gửi thông tin liên hệ! Chúng tôi sẽ phản hồi trong thời gian sớm nhất.');
        }

        if (!PublicFormGuard::allowSubmission(
            'contact',
            $request->ip(),
            (int) config('cms.public_forms.contact_daily_limit', 20)
        )) {
            abort(429, 'Bạn đã gửi quá nhiều yêu cầu. Vui lòng thử lại sau.');
        }

        $contact = $this->contactService->submitContact(
            $request->validated(),
            $request->ip()
        );

        if ($request->wantsJson()) {
            return ApiResponse::success(
                ['contact_id' => $contact->id ?? $contact->contact_id],
                ['message' => 'Cảm ơn bạn đã gửi thông tin liên hệ! Chúng tôi sẽ phản hồi trong thời gian sớm nhất.'],
                201
            );
        }

        return redirect(locale_prefix().'/lien-he')->with('success', 'Cảm ơn bạn đã gửi thông tin liên hệ! Chúng tôi sẽ phản hồi trong thời gian sớm nhất.');
    }
}
