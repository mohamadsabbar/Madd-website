<?php

namespace App\Http\Controllers\Web;

use App\Exceptions\RouterFeatureException;
use App\Exceptions\RouterOwnershipException;
use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use App\Services\CustomerPortalService;
use App\Services\CustomerWifiService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * لوحة التحكم بالراوتر المنزلي (ويب) — نفس خدمة GenieACS التي يستخدمها تطبيق الجوال.
 */
class CustomerWifiPortalController extends Controller
{
    public function __construct(
        private CustomerPortalService $portal,
        private CustomerWifiService $wifi,
    ) {}

    public function show(Request $request)
    {
        $subscriber = $this->requireSubscriber();

        try {
            $status = $this->wifi->status($subscriber, $request->boolean('refresh'));
        } catch (\RuntimeException $e) {
            $status = ['ok' => false, 'linked' => false, 'code' => 'error', 'message' => $e->getMessage()];
        }

        return view('customer.wifi', ['wifi' => $status]);
    }

    public function claim(Request $request): RedirectResponse
    {
        $data = $request->validate(
            ['serial' => ['required', 'string', 'max:100']],
            ['serial.required' => 'أدخل الرقم التسلسلي أو عنوان MAC خلف الراوتر.'],
        );

        return $this->run(fn (Subscriber $s) => $this->wifi->claim($s, $data['serial'], $request->ip()), 'تم ربط الراوتر بحسابك.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ssid' => ['nullable', 'string', 'min:1', 'max:32'],
            'password' => ['nullable', 'string', 'min:8', 'max:63'],
        ], [
            'password.min' => 'كلمة المرور 8 أحرف على الأقل.',
            'ssid.max' => 'اسم الشبكة 32 حرفاً كحد أقصى.',
        ]);

        $ssid = filled($data['ssid'] ?? null) ? $data['ssid'] : null;
        $password = filled($data['password'] ?? null) ? $data['password'] : null;
        if ($ssid === null && $password === null) {
            return back()->with('error', 'أدخل اسم الشبكة أو كلمة المرور.');
        }

        return $this->run(
            fn (Subscriber $s) => $this->wifi->updateWifi($s, $ssid, $password),
            'تم إرسال التعديل للراوتر. قد تحتاج الأجهزة لإعادة الاتصال.',
        );
    }

    public function block(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mac' => ['required', 'string', 'regex:/^[0-9A-Fa-f]{2}([:-]?[0-9A-Fa-f]{2}){5}$/'],
            'blocked' => ['required', 'boolean'],
            'name' => ['nullable', 'string', 'max:120'],
        ]);
        $blocked = (bool) $data['blocked'];

        return $this->run(
            fn (Subscriber $s) => $this->wifi->setDeviceBlocked($s, $data['mac'], $blocked, $data['name'] ?? null, Auth::user()),
            $blocked ? 'تم حظر الجهاز. سينقطع عن الإنترنت خلال لحظات.' : 'تم إلغاء الحظر. يمكن للجهاز الاتصال من جديد.',
        );
    }

    public function guest(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'ssid' => ['nullable', 'string', 'min:1', 'max:32'],
            'password' => ['nullable', 'string', 'min:8', 'max:63'],
            'hours' => ['nullable', 'integer', 'in:1,2,4,8,24'],
        ], ['password.min' => 'كلمة مرور الضيوف 8 أحرف على الأقل.']);
        $enabled = (bool) $data['enabled'];

        return $this->run(
            fn (Subscriber $s) => $this->wifi->setGuest(
                $s,
                $enabled,
                filled($data['ssid'] ?? null) ? $data['ssid'] : null,
                filled($data['password'] ?? null) ? $data['password'] : null,
                filled($data['hours'] ?? null) ? (int) $data['hours'] : null,
            ),
            $enabled ? 'شبكة الضيوف تعمل الآن.' : 'تم إطفاء شبكة الضيوف.',
        );
    }

    public function reboot(): RedirectResponse
    {
        return $this->run(
            fn (Subscriber $s) => $this->wifi->reboot($s),
            'تم إرسال أمر إعادة التشغيل. قد ينقطع الإنترنت لدقيقة أو اثنتين.',
        );
    }

    private function run(callable $action, string $success): RedirectResponse
    {
        $subscriber = $this->requireSubscriber();

        try {
            $action($subscriber);
        } catch (RouterOwnershipException|RouterFeatureException|\InvalidArgumentException|\RuntimeException $e) {
            return redirect()->route('web.customer.wifi')->with('error', $e->getMessage());
        }

        return redirect()->route('web.customer.wifi')->with('status', $success);
    }

    private function requireSubscriber(): Subscriber
    {
        $subscriber = $this->portal->subscriberFor(Auth::user());
        if (! $subscriber instanceof Subscriber) {
            abort(403, 'لا يوجد اشتراك مرتبط.');
        }

        return $subscriber;
    }
}
