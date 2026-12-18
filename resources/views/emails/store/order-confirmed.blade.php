@extends('emails.layout')

@section('title', $isCod ? 'Order placed' : 'Order confirmed')
@section('preheader', $preheader)

@section('content')
    <x-email.hero :eyebrow="$isCod ? 'Order placed' : 'Payment received'" tone="success" :title="'Thank you for your order, ' . $name">
        @if ($isCod)
            Your order is placed with Cash on Delivery. We will let you know when it is on its way.
        @else
            Your payment is received and your order is confirmed. We will let you know when it is on its way.
        @endif
    </x-email.hero>

    <x-email.details :rows="$details" />

    {{-- Items --}}
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td class="pg-pad" style="padding:0 36px 22px;">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border:1px solid #efe1c6; border-radius:12px; background-color:#fffaf1;">
                    <tr>
                        <td colspan="2" style="padding:14px 18px 6px; font-family:Georgia, 'Times New Roman', serif; font-size:17px; line-height:22px; color:#6a160e;">Your items</td>
                    </tr>
                    @foreach ($items as $item)
                        <tr>
                            <td style="padding:9px 10px 9px 18px; font-size:14px; line-height:20px; color:#3b2a22; border-top:1px solid #f3e7d0;">
                                {{ $item['name'] }} <span style="color:#8a7566;">&times; {{ $item['quantity'] }}</span>
                            </td>
                            <td align="right" style="padding:9px 18px 9px 10px; font-size:14px; line-height:20px; color:#3b2a22; font-weight:bold; border-top:1px solid #f3e7d0; white-space:nowrap;">{{ $item['total'] }}</td>
                        </tr>
                    @endforeach
                    @foreach ($amounts as $label => $value)
                        <tr>
                            <td style="padding:7px 10px 7px 18px; font-size:13px; line-height:20px; color:#8a7566; {{ $loop->first ? 'border-top:1px solid #e9d9b8;' : '' }}">{{ $label }}</td>
                            <td align="right" style="padding:7px 18px 7px 10px; font-size:13px; line-height:20px; color:#3b2a22; {{ $loop->first ? 'border-top:1px solid #e9d9b8;' : '' }}">{{ $value }}</td>
                        </tr>
                    @endforeach
                    <tr>
                        <td style="padding:12px 10px 14px 18px; font-size:14px; line-height:20px; color:#4a0d08; font-weight:bold; border-top:2px solid #e9c46a;">{{ $isCod ? 'To pay on delivery' : 'Total paid' }}</td>
                        <td align="right" style="padding:12px 18px 14px 10px; font-size:17px; line-height:22px; color:#4a0d08; font-weight:bold; border-top:2px solid #e9c46a;">{{ $total }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($address)
        <x-email.details title="Delivering to" :rows="['Address' => $address]" />
    @endif

    <x-email.button :href="$url" label="View my order" />
@endsection
