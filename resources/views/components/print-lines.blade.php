@props(['document'])

<table>
    <thead><tr><th>Uraian</th><th class="num">Jumlah</th><th class="num">Harga</th><th class="num">Subtotal</th></tr></thead>
    <tbody>
        @foreach ($document->lines() as $line)
            <tr>
                <td>{{ $line['description'] }}</td>
                <td class="num">{{ rtrim(rtrim(number_format($line['quantity'], 2, ',', '.'), '0'), ',') }}</td>
                <td class="num">{{ \App\Support\Rupiah::format($line['price']) }}</td>
                <td class="num">{{ \App\Support\Rupiah::format($line['subtotal']) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
