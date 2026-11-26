@php
    $steps = App\Enums\OrderStatus::steps();
    $reached = array_search($order->status, $steps, true);
@endphp
@if ($reached === false)
    <p class="border-l-4 border-sale bg-red-50 px-4 py-3 text-sm text-red-800">This order was {{ strtolower($order->status->label()) }}.</p>
@else
    <ol class="grid grid-cols-5 text-center text-xs sm:text-sm">
        @foreach ($steps as $index => $step)
            <li class="relative" @if ($index === $reached) aria-current="step" @endif>
                @if ($index > 0)<span @class(['absolute top-4 right-[calc(50%+1rem)] h-0.5 w-[calc(100%-2rem)]', 'bg-brand-600' => $index <= $reached, 'bg-line' => $index > $reached])></span>@endif
                <span @class(['relative mx-auto grid size-8 place-items-center rounded-full border-2', 'border-brand-600 bg-brand-600 text-white' => $index <= $reached, 'border-line bg-white text-muted' => $index > $reached])>@if ($index <= $reached)<x-icon name="check" class="size-4" />@endif</span>
                <span @class(['mt-2 block', 'font-semibold' => $index === $reached, 'text-muted' => $index !== $reached])>{{ $step->label() }}</span>
            </li>
        @endforeach
    </ol>
@endif
