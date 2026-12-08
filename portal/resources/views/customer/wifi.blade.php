@extends('layouts.customer')

@section('title', 'راوتر البيت')

@php
    $linked = $wifi['linked'] ?? false;
    $online = $wifi['online'] ?? false;
    $devices = $wifi['devices'] ?? [];
    $guest = $wifi['guest'] ?? ['supported' => false, 'enabled' => false];
    $icons = ['phone' => 'bi-phone', 'tablet' => 'bi-tablet', 'tv' => 'bi-tv', 'console' => 'bi-controller', 'laptop' => 'bi-laptop', 'generic' => 'bi-hdd-network'];
    $lastInform = !empty($wifi['last_inform']) ? \Illuminate\Support\Carbon::parse($wifi['last_inform'])->locale('ar')->diffForHumans() : null;
@endphp

@section('content')
<section class="cp-hero wf-hero">
    <div class="wf-hero__row">
        <div>
            <h1><i class="bi bi-router"></i> راوتر البيت</h1>
            <p>
                @if($linked)
                    {{ trim(($wifi['manufacturer'] ?? '').' '.($wifi['model'] ?? '')) ?: 'راوترك' }}
                    @if(!empty($wifi['serial'])) · <span dir="ltr">{{ $wifi['serial'] }}</span>@endif
                @else
                    تحكم بشبكة الواي فاي في بيتك من أي مكان
                @endif
            </p>
        </div>
        @if($linked)
            <a href="{{ route('web.customer.wifi', ['refresh' => 1]) }}" class="wf-refresh" title="تحديث البيانات من الراوتر"><i class="bi bi-arrow-clockwise"></i></a>
        @endif
    </div>
    @if($linked)
        <div class="wf-stats">
            <div class="wf-stat">
                <span class="wf-dot {{ $online ? 'is-on' : 'is-off' }}"></span>
                <div><strong>{{ $online ? 'متصل' : 'غير متصل' }}</strong><small>{{ $lastInform ? 'آخر تواصل '.$lastInform : 'حالة الراوتر' }}</small></div>
            </div>
            <div class="wf-stat"><i class="bi bi-wifi"></i><div><strong>{{ $wifi['active_count'] ?? 0 }}</strong><small>أجهزة متصلة الآن</small></div></div>
            <div class="wf-stat"><i class="bi bi-slash-circle"></i><div><strong>{{ $wifi['blocked_count'] ?? 0 }}</strong><small>أجهزة محظورة</small></div></div>
        </div>
    @endif
</section>

@if($errors->any())
    <div class="cp-alert cp-alert--err" role="alert">{{ $errors->first() }}</div>
@endif

@if(!empty($wifi['message']) && !session('status') && !session('error'))
    <div class="cp-alert cp-alert--info">{{ $wifi['message'] }}</div>
@endif

@if(!($wifi['ok'] ?? false))
    {{-- GenieACS غير مفعّل أو خطأ — الرسالة أعلاه تكفي --}}
@elseif(!$linked)
    <article class="cp-card wf-claim">
        <div class="wf-claim__icon"><i class="bi bi-link-45deg"></i></div>
        <h2>اربط راوترك</h2>
        <p class="wf-muted">تجد الرقم التسلسلي (S/N) أو عنوان MAC على الملصق خلف الراوتر. للحماية، يجب أن تكون متصلاً بواي فاي البيت أثناء الربط.</p>
        <form method="post" action="{{ route('web.customer.wifi.claim') }}" class="wf-form">
            @csrf
            <input class="wf-input" name="serial" dir="ltr" placeholder="مثال: DS3WR12C2024XXXX" value="{{ old('serial') }}" required maxlength="100" autocomplete="off">
            <button class="cp-btn cp-btn--primary" type="submit"><i class="bi bi-link"></i> ربط الراوتر</button>
        </form>
    </article>
@else
    <div class="cp-grid cp-grid--2">
        {{-- الشبكة الرئيسية --}}
        <article class="cp-card">
            <h2><i class="bi bi-wifi"></i> شبكة الواي فاي</h2>
            <div class="wf-network">
                <div class="wf-network__ssid">{{ $wifi['ssid'] ?? '—' }}</div>
                <div class="wf-bands">
                    @foreach(collect($wifi['bands'] ?? [])->where('guest', false)->pluck('band')->unique() as $band)
                        <span class="cp-pill cp-pill--current">{{ $band }}</span>
                    @endforeach
                </div>
                @if(!empty($wifi['password']))
                    <div class="wf-secret">
                        <span class="wf-muted">كلمة المرور</span>
                        <code data-secret="{{ $wifi['password'] }}" dir="ltr">••••••••</code>
                        <button type="button" class="wf-icon-btn" data-toggle-secret title="إظهار"><i class="bi bi-eye"></i></button>
                        <button type="button" class="wf-icon-btn" data-copy="{{ $wifi['password'] }}" title="نسخ"><i class="bi bi-copy"></i></button>
                    </div>
                @endif
            </div>
            <details class="wf-edit">
                <summary><i class="bi bi-pencil"></i> تعديل اسم الشبكة أو كلمة المرور</summary>
                <form method="post" action="{{ route('web.customer.wifi.update') }}" class="wf-form wf-form--stack" data-confirm="ستنقطع جميع الأجهزة وتحتاج لإعادة الاتصال بالبيانات الجديدة. متابعة؟">
                    @csrf @method('PUT')
                    <label>اسم الشبكة الجديد <input class="wf-input" name="ssid" maxlength="32" placeholder="{{ $wifi['ssid'] }}" value="{{ old('ssid') }}"></label>
                    <label>كلمة المرور الجديدة
                        <span class="wf-pass"><input class="wf-input" name="password" type="password" minlength="8" maxlength="63" placeholder="8 أحرف على الأقل" dir="ltr" autocomplete="new-password"><button type="button" class="wf-icon-btn" data-toggle-input title="إظهار"><i class="bi bi-eye"></i></button></span>
                    </label>
                    <small class="wf-muted">اترك الحقل فارغاً إن لم ترد تغييره.</small>
                    <button class="cp-btn cp-btn--primary" type="submit">حفظ التعديل</button>
                </form>
            </details>
        </article>

        {{-- شبكة الضيوف --}}
        <article class="cp-card">
            <h2><i class="bi bi-people"></i> شبكة الضيوف</h2>
            @if(!($guest['supported'] ?? false))
                <p class="wf-muted">شبكة الضيوف غير متاحة على هذا الراوتر عبر الإدارة السحابية بعد.</p>
            @else
                <div class="wf-guest-state">
                    <span class="cp-pill {{ $guest['enabled'] ? 'cp-pill--paid' : 'cp-pill--unpaid' }}">{{ $guest['enabled'] ? 'تعمل' : 'مطفأة' }}</span>
                    @if($guest['enabled'] && !empty($guest['ssid']))<strong>{{ $guest['ssid'] }}</strong>@endif
                    @if(!empty($guest['expires_at']))
                        <small class="wf-muted">تنطفئ تلقائياً {{ \Illuminate\Support\Carbon::parse($guest['expires_at'])->locale('ar')->diffForHumans() }}</small>
                    @endif
                </div>
                <p class="wf-muted">شبكة منفصلة لزوارك، لا يرون أجهزتك ولا يحتاجون كلمة مرورك الأساسية.</p>
                @if($guest['enabled'])
                    <form method="post" action="{{ route('web.customer.wifi.guest') }}">
                        @csrf @method('PUT')
                        <input type="hidden" name="enabled" value="0">
                        <button class="cp-btn cp-btn--ghost cp-btn--block" type="submit"><i class="bi bi-power"></i> إطفاء شبكة الضيوف</button>
                    </form>
                @else
                    <form method="post" action="{{ route('web.customer.wifi.guest') }}" class="wf-form wf-form--stack">
                        @csrf @method('PUT')
                        <input type="hidden" name="enabled" value="1">
                        <label>اسم الشبكة <input class="wf-input" name="ssid" maxlength="32" value="{{ old('ssid', $guest['ssid'] ?? '') }}" placeholder="Guest"></label>
                        <label>كلمة المرور <input class="wf-input" name="password" minlength="8" maxlength="63" dir="ltr" placeholder="{{ !empty($guest['password']) ? 'اتركها فارغة للإبقاء على الحالية' : '8 أحرف على الأقل' }}"></label>
                        <label>المدة
                            <select class="wf-input" name="hours">
                                <option value="">دائمة</option>
                                @foreach([1, 2, 4, 8, 24] as $h)
                                    <option value="{{ $h }}" @selected($h === 4)>{{ $h === 24 ? 'يوم كامل' : $h.' ساعة' }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button class="cp-btn cp-btn--primary" type="submit"><i class="bi bi-play-fill"></i> تشغيل شبكة الضيوف</button>
                    </form>
                @endif
            @endif
        </article>
    </div>

    {{-- الأجهزة --}}
    <article class="cp-card wf-devices">
        <div class="wf-devices__head">
            <h2><i class="bi bi-laptop"></i> الأجهزة <span class="wf-muted">({{ count($devices) }})</span></h2>
            @if(count($devices) > 4)
                <input class="wf-input wf-search" type="search" placeholder="بحث بالاسم أو IP…" data-device-search>
            @endif
        </div>
        @if($devices === [])
            <p class="wf-muted">لا توجد أجهزة ظاهرة بعد. اضغط زر التحديث أعلاه بعد اتصال الأجهزة بالواي فاي.</p>
        @else
            <ul class="wf-list">
                @foreach($devices as $d)
                    @php $state = $d['blocked'] ? 'blocked' : ($d['active'] ? 'active' : 'idle'); @endphp
                    <li class="wf-device is-{{ $state }}" data-device="{{ mb_strtolower($d['name'].' '.($d['ip'] ?? '').' '.($d['mac'] ?? '')) }}">
                        <span class="wf-device__icon"><i class="bi {{ $icons[$d['kind']] ?? $icons['generic'] }}"></i></span>
                        <div class="wf-device__info">
                            <strong>{{ $d['name'] }}</strong>
                            <small dir="ltr">{{ $d['ip'] ?? '' }}{{ $d['ip'] && $d['mac'] ? ' · ' : '' }}{{ $d['mac'] ?? '' }}</small>
                        </div>
                        <span class="wf-device__state">{{ ['blocked' => 'محظور', 'active' => 'متصل', 'idle' => 'غير متصل'][$state] }}</span>
                        @if($d['mac'] && ($wifi['block_supported'] ?? false))
                            <form method="post" action="{{ route('web.customer.wifi.block') }}" @unless($d['blocked']) data-confirm="حظر «{{ $d['name'] }}» من الإنترنت والواي فاي؟" @endunless>
                                @csrf
                                <input type="hidden" name="mac" value="{{ $d['mac'] }}">
                                <input type="hidden" name="name" value="{{ $d['name'] }}">
                                <input type="hidden" name="blocked" value="{{ $d['blocked'] ? 0 : 1 }}">
                                <button class="wf-chip {{ $d['blocked'] ? 'is-unblock' : 'is-block' }}" type="submit">{{ $d['blocked'] ? 'إلغاء الحظر' : 'حظر' }}</button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </article>

    {{-- إعادة التشغيل --}}
    <article class="cp-card wf-danger">
        <div>
            <h2><i class="bi bi-arrow-repeat"></i> إعادة تشغيل الراوتر</h2>
            <p class="wf-muted">حل سريع لمعظم مشاكل البطء. سينقطع الإنترنت لدقيقة أو اثنتين.</p>
        </div>
        <form method="post" action="{{ route('web.customer.wifi.reboot') }}" data-confirm="إعادة تشغيل الراوتر الآن؟ سينقطع الإنترنت مؤقتاً.">
            @csrf
            <button class="cp-btn wf-btn-warn" type="submit"><i class="bi bi-power"></i> إعادة التشغيل</button>
        </form>
    </article>
@endif

<script>
document.querySelectorAll('form[data-confirm]').forEach(f => f.addEventListener('submit', e => {
    if (!confirm(f.dataset.confirm)) e.preventDefault();
}));
document.querySelectorAll('form').forEach(f => f.addEventListener('submit', e => {
    if (e.defaultPrevented) return;
    const b = f.querySelector('button[type=submit]');
    if (b) { b.disabled = true; b.insertAdjacentHTML('afterbegin', '<span class="wf-spin"></span>'); }
}));
document.querySelectorAll('[data-toggle-secret]').forEach(btn => btn.addEventListener('click', () => {
    const c = btn.parentElement.querySelector('[data-secret]');
    const shown = c.textContent !== '••••••••';
    c.textContent = shown ? '••••••••' : c.dataset.secret;
    btn.innerHTML = shown ? '<i class="bi bi-eye"></i>' : '<i class="bi bi-eye-slash"></i>';
}));
document.querySelectorAll('[data-toggle-input]').forEach(btn => btn.addEventListener('click', () => {
    const i = btn.parentElement.querySelector('input');
    i.type = i.type === 'password' ? 'text' : 'password';
}));
document.querySelectorAll('[data-copy]').forEach(btn => btn.addEventListener('click', async () => {
    try { await navigator.clipboard.writeText(btn.dataset.copy); btn.innerHTML = '<i class="bi bi-check2"></i>'; setTimeout(() => btn.innerHTML = '<i class="bi bi-copy"></i>', 1500); } catch {}
}));
const search = document.querySelector('[data-device-search]');
if (search) search.addEventListener('input', () => {
    const q = search.value.trim().toLowerCase();
    document.querySelectorAll('[data-device]').forEach(li => li.hidden = q && !li.dataset.device.includes(q));
});
</script>
@endsection
