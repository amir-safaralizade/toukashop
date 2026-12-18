<style>
    #price-review { width:min(92vw,480px); max-height:85vh; overflow:auto; border:0; border-radius:18px; padding:24px; color:#26323c; }
    #price-review::backdrop { background:rgba(15,24,29,.55); }
    #price-review li { padding:10px 0; border-bottom:1px solid #e6eaed; line-height:1.9; }
</style>
<dialog id="price-review" dir="rtl" aria-labelledby="price-review-title">
    <h2 id="price-review-title" class="h5 fw-bold">قیمت سفارش تغییر کرده است</h2>
    @foreach([1 => 'محصولات زیر افزایش قیمت داشته‌اند', -1 => 'محصولات زیر کاهش قیمت داشته‌اند'] as $direction => $heading)
        @php($items = collect($review['changes'])->filter(fn ($line) => ($line['new'] <=> $line['old']) === $direction))
        @if($items->isNotEmpty())
            <p class="mt-3 mb-0">{{ $heading }}</p>
            <ul class="list-unstyled">
                @foreach($items as $line)
                    <li>
                        <strong>{{ $line['name'] }}</strong> {{ $line['attributes'] }}
                        <div>قیمت هر واحد از <del>{{ number_format($line['old']) }}</del> به
                            <strong class="{{ $direction === 1 ? 'text-danger' : 'text-success' }}">{{ number_format($line['new']) }}</strong> تومان</div>
                    </li>
                @endforeach
            </ul>
        @endif
    @endforeach
    <p class="mt-3">مبلغ نهایی با احتساب هزینه ارسال <strong>{{ number_format($review['final']) }} تومان</strong></p>
    <p>آیا می‌خواهید با مبلغ جدید پرداخت را ادامه دهید؟</p>
    <form method="POST" action="{{ route('payment.redirect', [$order, config('payment.active_provider')]) }}" class="d-flex gap-2">
        @csrf
        <input type="hidden" name="price_token" value="{{ $review['token'] }}">
        <button class="btn btn-primary flex-grow-1" type="submit">تأیید و پرداخت</button>
        <button class="btn btn-outline-secondary" type="button" onclick="this.closest('dialog').close()">فعلاً نه</button>
    </form>
</dialog>
<script>document.getElementById('price-review').showModal();</script>
