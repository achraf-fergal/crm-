@props([
    'url',
    'color' => 'primary',
    'align' => 'center',
])

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:30px 0;">
    <tr>
        <td align="{{ $align }}">
            <a href="{{ $url }}"
               target="_blank"
               rel="noopener"
               style="
                    display:inline-block;
                    background:#1F4739;
                    color:#ffffff;
                    text-decoration:none;
                    padding:15px 35px;
                    border-radius:10px;
                    font-weight:bold;
                    border:2px solid #C9A227;
                    font-family:Arial,Helvetica,sans-serif;">
                {!! $slot !!}
            </a>
        </td>
    </tr>
</table>