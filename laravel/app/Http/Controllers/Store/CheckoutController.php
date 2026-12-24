<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\DeliveryZone;
use App\Models\IncompleteOrder;
use App\Models\NewsletterSubscriber;
use App\Models\Order;
use App\Models\Product;
use App\Services\CartService;
use App\Services\CheckoutService;
use App\Services\OtpService;
use App\Services\Settings;
use App\Services\SslCommerzService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public const DISTRICTS = ['Bagerhat', 'Bandarban', 'Barguna', 'Barishal', 'Bhola', 'Bogura', 'Brahmanbaria', 'Chandpur', 'Chapai Nawabganj', 'Chattogram', 'Chuadanga', "Cox's Bazar", 'Cumilla', 'Dhaka', 'Dinajpur', 'Faridpur', 'Feni', 'Gaibandha', 'Gazipur', 'Gopalganj', 'Habiganj', 'Jamalpur', 'Jashore', 'Jhalokati', 'Jhenaidah', 'Joypurhat', 'Khagrachhari', 'Khulna', 'Kishoreganj', 'Kurigram', 'Kushtia', 'Lakshmipur', 'Lalmonirhat', 'Madaripur', 'Magura', 'Manikganj', 'Meherpur', 'Moulvibazar', 'Munshiganj', 'Mymensingh', 'Naogaon', 'Narail', 'Narayanganj', 'Narsingdi', 'Natore', 'Netrokona', 'Nilphamari', 'Noakhali', 'Pabna', 'Panchagarh', 'Patuakhali', 'Pirojpur', 'Rajbari', 'Rajshahi', 'Rangamati', 'Rangpur', 'Satkhira', 'Shariatpur', 'Sherpur', 'Sirajganj', 'Sunamganj', 'Sylhet', 'Tangail', 'Thakurgaon'];

    public function __construct(private CartService $cart, private OtpService $otp, private Settings $settings) {}

    private function otpRequired(): bool
    {
        return $this->otp->available() && ($this->settings->bool('otp_required_for_cod', true) || $this->settings->bool('otp_required_for_guest', true));
    }

    public function cart() { return view('store.cart'); }
    public function wishlist() { return view('store.wishlist'); }

    public function checkout()
    {
        $customer = Auth::guard('customer')->user();
        $verifiedPhone = session('otp_verified.checkout') ?: ($customer?->phone_verified_at ? $customer->phone : '');
        return view('store.checkout', [
            'zones' => DeliveryZone::where('is_active', 1)->orderBy('sort_order')->get(),
            'cod' => $this->settings->bool('cod_enabled', true) || ! app(SslCommerzService::class)->enabled(),
            'ssl' => app(SslCommerzService::class)->enabled(),
            'otpRequired' => $this->otpRequired(), 'verifiedPhone' => $verifiedPhone,
            'customer' => $customer, 'districts' => self::DISTRICTS,
        ]);
    }

    /** POST /api/v1/cart/validate: price the browser cart from the database. */
    public function validateCart(Request $request)
    {
        $items = collect((array) $request->input('items'))->take(50)->all();
        $priced = $this->cart->price($items);
        $box = $this->cart->boxDiscount($priced['lines'], (array) $request->input('boxes'));
        $suggest = '';
        if ($request->boolean('suggest') && $priced['lines']) {
            $pids = collect($priced['lines'])->pluck('product_id');
            $prods = Product::active()->with('variants')->whereHas('related', fn ($q) => $q)->whereIn('id', $pids)->get()
                ->flatMap(fn ($p) => $p->related()->active()->with('variants')->get())->unique('id')->whereNotIn('id', $pids)->take(4);
            foreach ($prods as $p) $suggest .= view('store.partials.card', ['p' => $p])->render();
        }
        return response()->json($priced + ['box_discount' => $box, 'suggest' => $suggest]);
    }

    /** GET /api/v1/cards?ids=1,2: product cards HTML (wishlist). */
    public function cards(Request $request)
    {
        $ids = array_slice(array_filter(array_map('intval', explode(',', (string) $request->query('ids')))), 0, 60);
        $html = '';
        foreach (Product::active()->with('variants')->whereIn('id', $ids)->get() as $p) $html .= view('store.partials.card', ['p' => $p])->render();
        return response()->json(['html' => $html]);
    }

    public function coupon(Request $request)
    {
        $priced = $this->cart->price((array) $request->input('items'));
        $r = $this->cart->coupon($request->input('code'), $priced['subtotal'], bd_phone($request->input('phone')), $priced['lines']);
        unset($r['coupon']);
        return response()->json($r);
    }

    public function sendOtp(Request $request)
    {
        $phone = bd_phone($request->input('phone'));
        if (! $phone) return response()->json(['ok' => false, 'message' => 'Please enter a valid 11-digit mobile number (01XXXXXXXXX).'], 422);
        $purpose = in_array($request->input('purpose'), ['checkout', 'login'], true) ? $request->input('purpose') : 'checkout';
        $r = $this->otp->send($phone, $purpose, $request->ip());
        return response()->json($r, $r['ok'] ? 200 : 429);
    }

    public function verifyOtp(Request $request)
    {
        $phone = bd_phone($request->input('phone'));
        $purpose = in_array($request->input('purpose'), ['checkout', 'login'], true) ? $request->input('purpose') : 'checkout';
        if (! $phone || ! $this->otp->verify($phone, $purpose, (string) $request->input('code'))) {
            return response()->json(['ok' => false, 'message' => 'Wrong or expired code. Please try again.'], 422);
        }
        session(["otp_verified.$purpose" => $phone]);
        if ($purpose === 'login') {
            $c = Customer::firstOrCreate(['phone' => $phone]);
            $c->phone_verified_at ??= now();
            $c->save();
            Auth::guard('customer')->login($c, true);
            $request->session()->regenerate();
        }
        return response()->json(['ok' => true]);
    }

    /** POST /api/v1/checkout */
    public function place(Request $request, CheckoutService $checkout, SslCommerzService $ssl)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'phone' => ['required', function ($a, $v, $fail) { if (! bd_phone($v)) $fail('Please enter a valid 11-digit mobile number (01XXXXXXXXX).'); }],
            'address' => 'required|string|min:8|max:500',
            'district' => 'nullable|string|max:60', 'area' => 'nullable|string|max:100',
            'delivery_zone_id' => 'required|integer', 'payment_method' => 'required|in:cod,sslcommerz',
            'note' => 'nullable|string|max:500', 'coupon' => 'nullable|string|max:40',
            'items' => 'required|array|min:1|max:50', 'items.*.variant_id' => 'required|integer', 'items.*.qty' => 'required|integer|min:1|max:50',
            'boxes' => 'nullable|array|max:20',
        ], ['address.min' => 'Please write your full address (house, road, area).']);

        $phone = bd_phone($data['phone']);
        $customer = Auth::guard('customer')->user();
        $verified = session('otp_verified.checkout') === $phone || ($customer && $customer->phone === $phone && $customer->phone_verified_at);
        if ($this->otpRequired() && ! $verified) {
            return response()->json(['otp_required' => true, 'message' => 'Please verify your phone number.'], 409);
        }
        if ($data['payment_method'] === 'sslcommerz' && ! $ssl->enabled()) $data['payment_method'] = 'cod';

        $order = $checkout->place($data, ['ip' => $request->ip(), 'ua' => $request->userAgent(), 'verified' => $verified, 'source' => 'web']);
        session()->forget('otp_verified.checkout');

        $redirect = URL::signedRoute('order.success', ['number' => $order->order_number]);
        if ($order->payment_method === 'sslcommerz') {
            $order->load('items');
            $redirect = $ssl->init($order) ?? $redirect;
        }
        return response()->json(['order_number' => $order->order_number, 'redirect' => $redirect]);
    }

    public function success(Request $request, string $number)
    {
        $order = Order::where('order_number', $number)->with('items')->firstOrFail();
        return view('store.success', ['order' => $order, 'clear' => true]);
    }

    /** Save phone + cart when the customer stops at checkout (follow-up calls). */
    public function incomplete(Request $request)
    {
        $phone = bd_phone($request->input('phone'));
        if (! $phone) return response()->noContent();
        $priced = $this->cart->price((array) $request->input('items'));
        IncompleteOrder::updateOrCreate(['phone' => $phone, 'status' => 'open'], [
            'name' => mb_substr((string) $request->input('name'), 0, 100), 'address' => mb_substr((string) $request->input('address'), 0, 500),
            'cart' => $priced['lines'], 'subtotal' => $priced['subtotal'],
        ]);
        return response()->noContent();
    }

    public function newsletter(Request $request)
    {
        $email = filter_var($request->input('email'), FILTER_VALIDATE_EMAIL);
        if ($email) NewsletterSubscriber::firstOrCreate(['email' => strtolower($email)]);
        return response()->json(['ok' => (bool) $email]);
    }

    public function account()
    {
        return view('store.account', ['customer' => Auth::guard('customer')->user()]);
    }

    public function logout(Request $request)
    {
        Auth::guard('customer')->logout();
        $request->session()->regenerateToken();
        return redirect()->route('account');
    }
}
