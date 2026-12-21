@extends('layouts.app')

@section('title', $customer->name)

@section('content')
    <div class="detail-top">
        <a class="btn btn--ghost btn--sm" href="{{ route('customers.index') }}">
            <x-icon name="back" :size="18" />
            بازگشت
        </a>

        <div class="detail-top__actions">
            @can('update', $customer)
                <a class="btn btn--secondary btn--sm" href="{{ route('customers.edit', $customer) }}">
                    <x-icon name="pencil" :size="16" />
                    ویرایش
                </a>

                <a class="btn btn--ghost btn--sm" href="{{ route('customers.merge.create', $customer) }}">
                    <x-icon name="matching" :size="16" />
                    ادغام با مشتری دیگر
                </a>
            @endcan

            @can('delete', $customer)
                <form method="POST" action="{{ route('customers.destroy', $customer) }}" data-confirm="این مشتری به آرشیو منتقل شود؟ بعداً از فیلتر «نمایش مشتریان آرشیوشده» در فهرست مشتریان قابل بازگردانی است.">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn--danger btn--sm" type="submit">
                        <x-icon name="trash" :size="16" />
                        حذف
                    </button>
                </form>
            @endcan
        </div>
    </div>

    @if (session('status'))
        <p class="flash flash--success" role="status">
            <x-icon name="check" :size="18" />
            {{ session('status') }}
        </p>
    @endif

    <section class="detail-head" aria-labelledby="customer-title">
        <div class="detail-head__main">
            <div class="detail-head__badges">
                <span class="badge {{ $customer->type === 'buyer' ? 'badge--muted' : 'badge--success' }}">
                    <span class="badge__dot"></span>
                    {{ $customer->typeLabel() }}
                </span>
            </div>

            <h1 class="detail-title" id="customer-title">{{ $customer->name }}</h1>

            <p class="detail-sub">
                <span dir="ltr">{{ \App\Support\Digits::toPersian($customer->phone) }}</span>
                <span aria-hidden="true">·</span>
                ثبت در {{ \App\Support\Jalali::date($customer->created_at) }}
            </p>
        </div>
    </section>

    <div class="detail-layout">
        <div class="detail-main">
            <section class="detail-panel" aria-label="اطلاعات مشتری">
                <div class="tabs" role="tablist" aria-label="اطلاعات مشتری">
                    <button class="tabs__tab" id="tab-info" type="button" role="tab" aria-selected="true" aria-controls="panel-info" tabindex="0">اطلاعات</button>
                    <button class="tabs__tab" id="tab-properties" type="button" role="tab" aria-selected="false" aria-controls="panel-properties" tabindex="-1">ملک‌ها</button>
                    <button class="tabs__tab" id="tab-demands" type="button" role="tab" aria-selected="false" aria-controls="panel-demands" tabindex="-1">تقاضاها</button>
                    <button class="tabs__tab" id="tab-followups" type="button" role="tab" aria-selected="false" aria-controls="panel-followups" tabindex="-1">پیگیری‌ها</button>
                    <button class="tabs__tab" id="tab-notes" type="button" role="tab" aria-selected="false" aria-controls="panel-notes" tabindex="-1">یادداشت‌ها</button>
                </div>

                <div class="tab-panel" id="panel-info" role="tabpanel" aria-labelledby="tab-info">
                    <div class="info-columns">
                        <section class="info-column" aria-labelledby="contact-title">
                            <h2 class="info-column__title" id="contact-title">اطلاعات تماس</h2>

                            <dl class="spec-list">
                                <div class="spec"><dt>نام</dt><dd>{{ $customer->name }}</dd></div>
                                <div class="spec">
                                    <dt>نوع مشتری</dt>
                                    <dd>
                                        <span class="badge {{ $customer->type === 'buyer' ? 'badge--muted' : 'badge--success' }}">
                                            <span class="badge__dot"></span>
                                            {{ $customer->typeLabel() }}
                                        </span>
                                    </dd>
                                </div>
                                <div class="spec">
                                    <dt>شماره تماس</dt>
                                    <dd><a class="ltr owner-phone" href="tel:{{ $customer->phone }}">{{ \App\Support\Digits::toPersian($customer->phone) }}</a></dd>
                                </div>
                                <div class="spec"><dt>مشاور مسئول</dt><dd>{{ $customer->assignedUser?->name ?? '—' }}</dd></div>
                            </dl>
                        </section>

                        <section class="info-column" aria-labelledby="meta-title">
                            <h2 class="info-column__title" id="meta-title">جزئیات پرونده</h2>

                            <dl class="spec-list">
                                <div class="spec"><dt>تاریخ ثبت</dt><dd><x-jalali-date :value="$customer->created_at" /></dd></div>
                                <div class="spec"><dt>آخرین به‌روزرسانی</dt><dd><x-jalali-date :value="$customer->updated_at" with-time /></dd></div>
                            </dl>

                            <div class="info-column__note">
                                <x-icon name="info" :size="16" />
                                <span>تقاضاهای این مشتری در تب «تقاضاها» و نقشهٔ تطبیق هر تقاضا دیده می‌شود.</span>
                            </div>
                        </section>
                    </div>

                    @if ($customer->notes)
                        <div class="spec-block">
                            <h3 class="spec-block__title">یادداشت</h3>
                            <p class="description-text">{{ $customer->notes }}</p>
                        </div>
                    @endif

                    @if ($customer->amenities->isNotEmpty())
                        <div class="spec-block">
                            <h3 class="spec-block__title">امکانات موردنظر</h3>
                            <ul class="badge-list">
                                @foreach ($customer->amenities as $amenity)
                                    <li><span class="badge badge--outline">{{ $amenity->name }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($customer->tags->isNotEmpty())
                        <div class="spec-block">
                            <h3 class="spec-block__title">برچسب‌ها</h3>
                            <ul class="badge-list">
                                @foreach ($customer->tags as $tag)
                                    <li><span class="badge badge--tag">{{ $tag->name }}</span></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <div class="tab-panel" id="panel-properties" role="tabpanel" aria-labelledby="tab-properties" hidden>
                    <div class="empty-panel">
                        <span class="empty-panel__icon" aria-hidden="true"><x-icon name="home" :size="28" /></span>
                        <p class="empty-panel__title">ملک‌های این مشتری</p>
                        <p class="empty-panel__text">این بخش در نسخهٔ آینده فعال می‌شود؛ تا آن زمان از ماژول فایل‌ها مشتری را به ملک متصل کنید.</p>
                    </div>
                </div>

                <div class="tab-panel" id="panel-demands" role="tabpanel" aria-labelledby="tab-demands" hidden>
                    @if ($demands->isEmpty())
                        <div class="empty-panel">
                            <span class="empty-panel__icon" aria-hidden="true"><x-icon name="matching" :size="28" /></span>
                            <p class="empty-panel__title">تقاضایی برای این مشتری ثبت نشده است.</p>
                            <p class="empty-panel__text">درخواست خرید یا رهن و اجارهٔ این مشتری را ثبت کنید تا در تطبیق دیده شود.</p>
                            @can('create', \App\Models\Demand::class)
                                <a class="btn btn--primary" href="{{ route('demands.create', ['customer_id' => $customer->id]) }}">
                                    <x-icon name="plus" />
                                    افزودن تقاضا
                                </a>
                            @endcan
                        </div>
                    @else
                        <div class="tab-panel__head">
                            <p class="results-count">{{ \App\Support\Digits::formatted($demands->count()) }} تقاضا برای این مشتری.</p>
                            @can('create', \App\Models\Demand::class)
                                <a class="btn btn--secondary btn--sm" href="{{ route('demands.create', ['customer_id' => $customer->id]) }}">
                                    <x-icon name="plus" :size="16" />
                                    افزودن تقاضا
                                </a>
                            @endcan
                        </div>

                        <div class="demand-grid">
                            @foreach ($demands as $demand)
                                @include('demands.partials._card', ['demand' => $demand])
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="tab-panel" id="panel-followups" role="tabpanel" aria-labelledby="tab-followups" hidden>
                    @if ($followUps->isEmpty())
                        <div class="empty-panel">
                            <span class="empty-panel__icon" aria-hidden="true"><x-icon name="calendar" :size="28" /></span>
                            <p class="empty-panel__title">پیگیری‌ای برای این مشتری ثبت نشده است.</p>
                            <p class="empty-panel__text">تماس یا جلسهٔ بعدی را ثبت کنید تا در تقویم دیده شود.</p>
                            @can('create', \App\Models\FollowUp::class)
                                <a class="btn btn--primary" href="{{ route('follow-ups.create', ['customer_id' => $customer->id]) }}">
                                    <x-icon name="plus" />
                                    افزودن پیگیری
                                </a>
                            @endcan
                        </div>
                    @else
                        <div class="tab-panel__head">
                            <p class="results-count">{{ \App\Support\Digits::toPersian($followUps->count()) }} پیگیری برای این مشتری.</p>
                            @can('create', \App\Models\FollowUp::class)
                                <a class="btn btn--secondary btn--sm" href="{{ route('follow-ups.create', ['customer_id' => $customer->id]) }}">
                                    <x-icon name="plus" :size="16" />
                                    افزودن پیگیری
                                </a>
                            @endcan
                        </div>

                        <ul class="follow-list">
                            @foreach ($followUps as $followUp)
                                <li class="follow-list__item">
                                    <a class="follow-item" href="{{ route('follow-ups.edit', $followUp) }}">
                                        <span class="follow-item__icon" aria-hidden="true">
                                            <x-icon :name="\App\Support\FollowUpOptions::typeIcon($followUp->type)" :size="18" />
                                        </span>

                                        <span class="follow-item__main">
                                            <span class="follow-item__title">{{ $followUp->typeLabel() }}</span>
                                            <span class="follow-item__meta">
                                                {{ \App\Support\Jalali::dateTime($followUp->due_at) }}
                                                @if ($followUp->result)
                                                    <span aria-hidden="true">·</span>
                                                    {{ \Illuminate\Support\Str::limit($followUp->result, 60) }}
                                                @endif
                                            </span>
                                        </span>

                                        <span class="badge {{ $followUp->isCompleted() ? 'badge--muted' : 'badge--success' }}">
                                            <span class="badge__dot"></span>
                                            {{ $followUp->isCompleted() ? 'انجام‌شده' : 'فعال' }}
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="tab-panel" id="panel-notes" role="tabpanel" aria-labelledby="tab-notes" hidden>
                    @if ($customer->notes)
                        <p class="description-text">{{ $customer->notes }}</p>
                    @else
                        <p class="empty-state">یادداشتی برای این مشتری ثبت نشده است.</p>
                    @endif
                </div>
            </section>
        </div>

        <aside class="detail-side" aria-label="کارهای مرتبط">
            <section class="side-card" aria-labelledby="actions-title">
                <div class="side-card__head">
                    <h2 class="side-card__title" id="actions-title">اقدام‌ها</h2>
                    <span class="side-card__icon" aria-hidden="true"><x-icon name="pencil" :size="18" /></span>
                </div>

                @can('update', $customer)
                    <a class="btn btn--secondary btn--block" href="{{ route('customers.edit', $customer) }}">ویرایش اطلاعات مشتری</a>

                    <a class="btn btn--ghost btn--block" href="{{ route('customers.merge.create', $customer) }}">ادغام با مشتری دیگر</a>
                @endcan

                <a class="btn btn--ghost btn--block" href="{{ route('customers.index') }}">بازگشت به فهرست مشتریان</a>
            </section>
        </aside>
    </div>

    <dialog class="confirm-dialog" data-confirm-dialog aria-labelledby="confirm-title">
        <h2 class="confirm-dialog__title" id="confirm-title">تأیید عملیات</h2>
        <p class="confirm-dialog__text" data-confirm-text></p>
        <div class="confirm-dialog__actions">
            <button class="btn btn--secondary" type="button" data-confirm-cancel>انصراف</button>
            <button class="btn btn--danger" type="button" data-confirm-accept>تأیید</button>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script src="{{ \App\Support\Assets::url('js/properties.js') }}" defer></script>
@endpush
