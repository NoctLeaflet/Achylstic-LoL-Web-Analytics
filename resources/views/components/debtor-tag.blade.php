{{-- "Penghoetang": the member with the biggest debt to the bank. Pass the member as :member; shows nothing for anyone else. --}}
@props(['member' => null])
@if ($member && app(\App\Services\Wallet\Loans::class)->penghoetangId() === $member->id)
    <span {{ $attributes->class(['ml-1 inline-block rounded-full bg-pink-950 px-2 py-px align-middle text-[11px] font-extrabold text-pink-300 ring-1 ring-pink-700']) }} title="Utang terbesar ke Bank Poro">💸 Penghoetang</span>
@endif
